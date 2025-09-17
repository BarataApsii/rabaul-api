<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../Mailer.php';

class BookingsController
{
    private static function ensureTable(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS bookings (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                customer_name VARCHAR(255) NOT NULL,
                customer_email VARCHAR(255) NOT NULL,
                customer_phone VARCHAR(100) DEFAULT NULL,
                room_type VARCHAR(100) DEFAULT NULL,
                guests INT UNSIGNED DEFAULT 1,
                check_in DATE NOT NULL,
                check_out DATE NOT NULL,
                -- Transport fields
                transport_required TINYINT(1) DEFAULT 0,
                transport_type VARCHAR(100) DEFAULT NULL,
                pickup_location VARCHAR(255) DEFAULT NULL,
                pickup_time DATETIME DEFAULT NULL,
                dropoff_location VARCHAR(255) DEFAULT NULL,
                dropoff_time DATETIME DEFAULT NULL,
                transport_option VARCHAR(20) DEFAULT NULL,
                arrival_time DATETIME DEFAULT NULL,
                notes TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // Try to ensure columns exist if table was created previously without them
        $alterStatements = [
            "ALTER TABLE bookings ADD COLUMN transport_required TINYINT(1) DEFAULT 0",
            "ALTER TABLE bookings ADD COLUMN transport_type VARCHAR(100) DEFAULT NULL",
            "ALTER TABLE bookings ADD COLUMN pickup_location VARCHAR(255) DEFAULT NULL",
            "ALTER TABLE bookings ADD COLUMN pickup_time DATETIME DEFAULT NULL",
            "ALTER TABLE bookings ADD COLUMN dropoff_location VARCHAR(255) DEFAULT NULL",
            "ALTER TABLE bookings ADD COLUMN dropoff_time DATETIME DEFAULT NULL",
            "ALTER TABLE bookings ADD COLUMN transport_option VARCHAR(20) DEFAULT NULL",
            "ALTER TABLE bookings ADD COLUMN arrival_time DATETIME DEFAULT NULL",
        ];
        foreach ($alterStatements as $sql) {
            try { $pdo->exec($sql); } catch (Throwable $e) { /* ignore if exists */ }
        }
    }

    private static function cfg(string $section, string $key, $default = null)
    {
        $cfg = Database::config();
        return $cfg[$section][$key] ?? $default;
    }

    public static function create(): void
    {
        // Parse and validate input
        $input = json_decode(file_get_contents('php://input') ?: '{}', true);
        if (!is_array($input)) {
            json_response(['error' => 'Invalid JSON body'], 400);
            return;
        }

        $name = trim((string)($input['name'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $phone = trim((string)($input['phone'] ?? ''));
        $roomType = trim((string)($input['room_type'] ?? ''));
        $guests = (int)($input['guests'] ?? 1);
        $checkIn = trim((string)($input['check_in'] ?? ''));
        $checkOut = trim((string)($input['check_out'] ?? ''));
        $notes = trim((string)($input['notes'] ?? ''));

        // Transport services
        $transportRequired = filter_var($input['transport_required'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $transportType = trim((string)($input['transport_type'] ?? ''));
        $pickupLocation = trim((string)($input['pickup_location'] ?? ''));
        $pickupTime = trim((string)($input['pickup_time'] ?? ''));
        $dropoffLocation = trim((string)($input['dropoff_location'] ?? ''));
        $dropoffTime = trim((string)($input['dropoff_time'] ?? ''));
        $transportOption = strtolower(trim((string)($input['transport_option'] ?? '')));
        $arrivalTime = trim((string)($input['arrival_time'] ?? ''));

        $errors = [];
        if ($name === '') $errors['name'] = 'Name is required';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email is required';
        if ($checkIn === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn)) $errors['check_in'] = 'check_in (YYYY-MM-DD) is required';
        if ($checkOut === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut)) $errors['check_out'] = 'check_out (YYYY-MM-DD) is required';
        if ($pickupTime !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}([ T])\d{2}:\d{2}(:\d{2})?$/', $pickupTime)) {
            $errors['pickup_time'] = 'pickup_time must be YYYY-MM-DD HH:MM[:SS]';
        }
        if ($dropoffTime !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}([ T])\d{2}:\d{2}(:\d{2})?$/', $dropoffTime)) {
            $errors['dropoff_time'] = 'dropoff_time must be YYYY-MM-DD HH:MM[:SS]';
        }
        if ($arrivalTime !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}([ T])\d{2}:\d{2}(:\d{2})?$/', $arrivalTime)) {
            $errors['arrival_time'] = 'arrival_time must be YYYY-MM-DD HH:MM[:SS]';
        }

        // Validate/infer transport option when transport is required
        if ($transportRequired) {
            $hasPickup = ($pickupLocation !== '') || ($pickupTime !== '');
            $hasDropoff = ($dropoffLocation !== '') || ($dropoffTime !== '');
            $allowedOptions = ['pickup_only', 'dropoff_only', 'both'];

            if ($transportOption === '') {
                // Infer based on presence of fields
                if ($hasPickup && $hasDropoff) $transportOption = 'both';
                elseif ($hasPickup) $transportOption = 'pickup_only';
                elseif ($hasDropoff) $transportOption = 'dropoff_only';
            } elseif (!in_array($transportOption, $allowedOptions, true)) {
                $errors['transport_option'] = 'transport_option must be one of: pickup_only, dropoff_only, both';
            }

            // Requirement checks per option
            if ($transportOption === 'pickup_only' || $transportOption === 'both') {
                if ($pickupLocation === '' && $pickupTime === '') {
                    $errors['pickup_location'] = 'Provide pickup_location or pickup_time when pickup is selected';
                }
            }
            if ($transportOption === 'dropoff_only' || $transportOption === 'both') {
                if ($dropoffLocation === '' && $dropoffTime === '') {
                    $errors['dropoff_location'] = 'Provide dropoff_location or dropoff_time when dropoff is selected';
                }
            }
        } else {
            // Not required: clear option to maintain consistency
            $transportOption = '';
        }
        if (!empty($errors)) {
            json_response(['error' => 'Validation failed', 'fields' => $errors], 422);
            return;
        }

        try {
            $pdo = Database::getPdo();
            self::ensureTable($pdo);
            $stmt = $pdo->prepare('INSERT INTO bookings 
                (customer_name, customer_email, customer_phone, room_type, guests, check_in, check_out, 
                 transport_required, transport_type, pickup_location, pickup_time, dropoff_location, dropoff_time, transport_option, arrival_time, notes) 
                VALUES (:name, :email, :phone, :room_type, :guests, :check_in, :check_out,
                        :transport_required, :transport_type, :pickup_location, :pickup_time, :dropoff_location, :dropoff_time, :transport_option, :arrival_time, :notes)');
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone ?: null,
                ':room_type' => $roomType ?: null,
                ':guests' => max(1, $guests),
                ':check_in' => $checkIn,
                ':check_out' => $checkOut,
                ':transport_required' => $transportRequired ? 1 : 0,
                ':transport_type' => $transportType !== '' ? $transportType : null,
                ':pickup_location' => $pickupLocation !== '' ? $pickupLocation : null,
                ':pickup_time' => $pickupTime !== '' ? str_replace('T', ' ', $pickupTime) : null,
                ':dropoff_location' => $dropoffLocation !== '' ? $dropoffLocation : null,
                ':dropoff_time' => $dropoffTime !== '' ? str_replace('T', ' ', $dropoffTime) : null,
                ':transport_option' => $transportOption !== '' ? $transportOption : null,
                ':arrival_time' => $arrivalTime !== '' ? str_replace('T', ' ', $arrivalTime) : null,
                ':notes' => $notes ?: null,
            ]);
            $id = (int)$pdo->lastInsertId();

            // Prepare emails
            $from = self::cfg('mail', 'from', 'no-reply@localhost');
            $staffTo = self::cfg('mail', 'staff_to', 'staff@localhost');

            $subjectStaff = 'New Booking #' . $id;
            $bodyStaff = '<h2>New Booking Received</h2>'
                . '<p><strong>Name:</strong> ' . htmlspecialchars($name) . '</p>'
                . '<p><strong>Email:</strong> ' . htmlspecialchars($email) . '</p>'
                . '<p><strong>Phone:</strong> ' . htmlspecialchars($phone) . '</p>'
                . '<p><strong>Room Type:</strong> ' . htmlspecialchars($roomType) . '</p>'
                . '<p><strong>Guests:</strong> ' . (int)$guests . '</p>'
                . '<p><strong>Check-in:</strong> ' . htmlspecialchars($checkIn) . '</p>'
                . '<p><strong>Check-out:</strong> ' . htmlspecialchars($checkOut) . '</p>'
                . '<h3>Transport</h3>'
                . '<p><strong>Required:</strong> ' . ($transportRequired ? 'Yes' : 'No') . '</p>'
                . ($transportOption !== '' ? '<p><strong>Option:</strong> ' . htmlspecialchars($transportOption) . '</p>' : '')
                . ($transportType !== '' ? '<p><strong>Type:</strong> ' . htmlspecialchars($transportType) . '</p>' : '')
                . ($pickupLocation !== '' ? '<p><strong>Pickup Location:</strong> ' . htmlspecialchars($pickupLocation) . '</p>' : '')
                . ($pickupTime !== '' ? '<p><strong>Pickup Time:</strong> ' . htmlspecialchars($pickupTime) . '</p>' : '')
                . ($dropoffLocation !== '' ? '<p><strong>Dropoff Location:</strong> ' . htmlspecialchars($dropoffLocation) . '</p>' : '')
                . ($dropoffTime !== '' ? '<p><strong>Dropoff Time:</strong> ' . htmlspecialchars($dropoffTime) . '</p>' : '')
                . ($arrivalTime !== '' ? '<p><strong>Arrival Time:</strong> ' . htmlspecialchars($arrivalTime) . '</p>' : '')
                . ($notes !== '' ? ('<p><strong>Notes:</strong> ' . nl2br(htmlspecialchars($notes)) . '</p>') : '');

            $subjectCustomer = 'Your Booking Has Been Received';
            $bodyCustomer = '<p>Dear ' . htmlspecialchars($name) . ',</p>'
                . '<p>Thank you for your booking at Rabaul Hotel. We have received your request and will confirm it shortly.</p>'
                . '<p><strong>Summary</strong></p>'
                . '<ul>'
                . '<li>Room Type: ' . htmlspecialchars($roomType) . '</li>'
                . '<li>Guests: ' . (int)$guests . '</li>'
                . '<li>Check-in: ' . htmlspecialchars($checkIn) . '</li>'
                . '<li>Check-out: ' . htmlspecialchars($checkOut) . '</li>'
                . '<li>Transport Required: ' . ($transportRequired ? 'Yes' : 'No') . '</li>'
                . ($transportOption !== '' ? '<li>Transport Option: ' . htmlspecialchars($transportOption) . '</li>' : '')
                . '</ul>'
                . ($transportRequired ? (
                    '<p><strong>Transport Details</strong></p>'
                    . '<ul>'
                    . ($transportType !== '' ? '<li>Type: ' . htmlspecialchars($transportType) . '</li>' : '')
                    . ($pickupLocation !== '' ? '<li>Pickup Location: ' . htmlspecialchars($pickupLocation) . '</li>' : '')
                    . ($pickupTime !== '' ? '<li>Pickup Time: ' . htmlspecialchars($pickupTime) . '</li>' : '')
                    . ($dropoffLocation !== '' ? '<li>Dropoff Location: ' . htmlspecialchars($dropoffLocation) . '</li>' : '')
                    . ($dropoffTime !== '' ? '<li>Dropoff Time: ' . htmlspecialchars($dropoffTime) . '</li>' : '')
                    . ($arrivalTime !== '' ? '<li>Arrival Time: ' . htmlspecialchars($arrivalTime) . '</li>' : '')
                    . '</ul>'
                ) : '')
                . '<p>Sincerely,<br/>Rabaul Hotel</p>';

            // Send emails (or log them in development)
            Mailer::send($staffTo, $subjectStaff, $bodyStaff, $from);
            Mailer::send($email, $subjectCustomer, $bodyCustomer, $from);

            json_response([
                'success' => true,
                'booking' => [
                    'id' => $id,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'room_type' => $roomType,
                    'guests' => max(1, $guests),
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'transport_required' => $transportRequired,
                    'transport_type' => $transportType,
                    'pickup_location' => $pickupLocation,
                    'pickup_time' => $pickupTime,
                    'dropoff_location' => $dropoffLocation,
                    'dropoff_time' => $dropoffTime,
                    'transport_option' => $transportOption,
                    'arrival_time' => $arrivalTime,
                    'notes' => $notes,
                ],
                'message' => 'Booking received',
            ], 201);
        } catch (Throwable $e) {
            json_response([
                'error' => 'Failed to create booking',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
