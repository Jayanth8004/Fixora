-- Run once against the existing fixora database. Existing records are preserved.
-- Re-running this file is unnecessary; migrate.php is the repeatable alternative.
USE fixora;
ALTER TABLE payments
    MODIFY amount DECIMAL(10,2) NOT NULL,
    ADD INDEX payment_booking_idx (booking),
    DROP INDEX booking;
