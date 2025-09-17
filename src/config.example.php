<?php
// Copy this file to config.php and adjust credentials for your local XAMPP/MySQL.
// For XAMPP default, user is 'root' with empty password.

return [
    'db' => [
        'host' => '127.0.0.1', // or 'localhost'
        'port' => 3306,
        'name' => 'rab_hotel',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        // Used as From/Reply-To when sending emails
        'from' => 'no-reply@localhost',
        // Where booking notifications are sent (staff inbox)
        'staff_to' => 'staff@localhost',
    ],
];
