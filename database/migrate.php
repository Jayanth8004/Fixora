<?php
// Run from the terminal: php database/migrate.php
// Existing payments and their IDs are preserved. No records are deleted.
function migratePayments(PDO $db): string
{
    $indexes = $db->query('SHOW INDEX FROM payments')->fetchAll(PDO::FETCH_ASSOC);
    $uniqueBookingIndex = false;
    $paymentIndex = false;
    foreach ($indexes as $index) {
        if ($index['Key_name'] === 'booking' && (int)$index['Non_unique'] === 0) {
            $uniqueBookingIndex = true;
        }
        if ($index['Key_name'] === 'payment_booking_idx') {
            $paymentIndex = true;
        }
    }
    $changes = ['MODIFY amount DECIMAL(10,2) NOT NULL'];
    if (!$paymentIndex) {
        $changes[] = 'ADD INDEX payment_booking_idx (booking)';
    }
    if ($uniqueBookingIndex) {
        $changes[] = 'DROP INDEX booking';
    }
    // Keep a normal booking index for the foreign key when removing uniqueness.
    $db->exec('ALTER TABLE payments '.implode(', ', $changes));
    return 'Payment amounts support paise and multiple payments per booking.';
}
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    [$host, $name, $user, $pass] = require dirname(__DIR__).'/config.php';
    $db = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo migratePayments($db).PHP_EOL;
} elseif (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
}
