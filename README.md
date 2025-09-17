# Rabaul Hotel PHP API

This folder contains the PHP API for Rabaul Hotel. It handles bookings (DB insert), staff notifications, and customer receipts.

# Deploying to cPanel (Apache)
You have two common options:

## Option A: Subdomain (Recommended)
- Create a subdomain in cPanel, e.g. `api.yourdomain.com`.
- Set the subdomain's document root to the `public` directory of this API.
  - Example final structure on the server (document root points to `public`):
    - `/home/<cpanel_user>/api/public/` → web root
    - `/home/<cpanel_user>/api/src/` → sibling to `public`
- Upload the repository's `api/public/` contents into the subdomain's document root.
- Upload the repository's `api/src/` as a sibling folder to `public`.
- Ensure `.htaccess` is present in `public/` (provided in this repo) to route all requests to `index.php`.
- Your API base URL will then be: `https://api.yourdomain.com`

## Option B: Subfolder under main site
- Use `public_html/api/` as the API path.
- Upload `api/public/` contents to `public_html/api/`.
- Upload `api/src/` to `public_html/api/src/`.
- Ensure `public_html/api/.htaccess` exists (copy of `api/public/.htaccess`).
- Your API base URL will then be: `https://yourdomain.com/api`

> Tip: After uploading, verify by visiting `/health`, e.g. `https://api.yourdomain.com/health` or `https://yourdomain.com/api/health`.

---

## Configure Database (src/config.php)
This file stores the database connection settings used by `PDO` in `src/Database.php`.

1. Copy `src/config.example.php` to `src/config.php` (if it doesn't already exist).
2. Edit `src/config.php` with your actual cPanel MySQL credentials:

```php
<?php
return [
    'db' => [
        'host'    => 'localhost',         // Often 'localhost' on cPanel
        'port'    => 3306,
        'name'    => 'cpanel_db_name',    // e.g., yourcpaneluser_rab_hotel
        'user'    => 'cpanel_db_user',    // e.g., yourcpaneluser_dbuser
        'pass'    => 'your_db_password',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'from'     => 'no-reply@yourdomain.com', // sender for outbound emails
        'staff_to' => 'reservations@yourdomain.com', // staff inbox for notifications
    ],
];
```

- The API will auto-create the `bookings` table if it doesn't exist when receiving a booking.
- If using cPanel’s MySQL Wizard, ensure the DB user has appropriate privileges on the DB.

---

## Email (Staff Notification + Customer Receipt)
- The API sends two emails when a booking is created:
  - Staff notification to `mail.staff_to`.
  - Customer receipt to the provided booking `email`.
- By default, the `Mailer` tries PHP's native `mail()` function.
  - On development, if `mail()` is unavailable, emails are logged to `api/storage/mail.log`.
  - On cPanel, ensure mail sending is allowed or configure your hosting email settings.

---

## Endpoints (Initial)
- `GET /health` — health check
- `GET /db/ping` — verifies DB connectivity
- `POST /bookings` — create a booking, emails staff + customer

`POST /bookings` expects JSON like:
```json
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "phone": "+123456789",
  "room_type": "Deluxe",
  "guests": 2,
  "check_in": "2025-10-01",
  "check_out": "2025-10-03",
  "notes": "Late check-in",
  "transport_required": true,
  "transport_type": "airport_pickup",       
  "transport_option": "both",
  "pickup_location": "Rabaul Airport",
  "pickup_time": "2025-10-01 14:30",
  "dropoff_location": "Rabaul Hotel",
  "dropoff_time": "2025-10-03 11:00",
  "arrival_time": "2025-10-01 14:10"
}
```

On success, it responds with HTTP 201 and the created booking payload.

---

### Transport Services Fields

If your booking form includes transport/shuttle options, include the fields below:

- `transport_required` (boolean)
- `transport_option` (string, optional) — one of `pickup_only`, `dropoff_only`, `both`
- `transport_type` (string, optional)
- `pickup_location` (string, optional)
- `pickup_time` (string, optional, `YYYY-MM-DD HH:MM[:SS]`)
- `dropoff_location` (string, optional)
- `dropoff_time` (string, optional, `YYYY-MM-DD HH:MM[:SS]`)
- `arrival_time` (string, optional, `YYYY-MM-DD HH:MM[:SS]`)

Notes:
- When `transport_required` is `true`, provide `transport_option` to indicate pickup/dropoff/both. If omitted, the API will infer the option from which fields are provided (pickup vs dropoff).
- For `pickup_only` or `both`, provide at least `pickup_location` or `pickup_time`.
- For `dropoff_only` or `both`, provide at least `dropoff_location` or `dropoff_time`.
- Times accept either a space or `T` between date and time. The API normalizes these for storage.

## Server Requirements
- PHP 8.0+ recommended (8.1+ preferred)
- Apache with `mod_rewrite` enabled
- MySQL 5.7+/MariaDB 10.3+ (or compatible)

---

## Troubleshooting
- 404 errors on all routes: Ensure `.htaccess` is present in the `public/` directory and `mod_rewrite` is enabled.
- DB connection errors: Verify credentials in `src/config.php` and that the DB user has access to the database.
- Emails not sending: Confirm PHP `mail()` availability on your host. If disabled, consult your host's recommended mail setup or use SMTP via a library (can be added later). For local dev, check `api/storage/mail.log`.

---

## Notes for the Next.js Frontend
- Development: Next.js proxies `/php/*` to `http://localhost/api/*`.
- Production: Set `NEXT_PUBLIC_API_BASE_URL` in the Next.js environment to the deployed API base URL, e.g., `https://api.yourdomain.com` or `https://yourdomain.com/api`.
