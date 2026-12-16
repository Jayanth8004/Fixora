-- FIXORA fresh-install schema. Contains no customer records or passwords.
-- For an existing installation use upgrade-payments.sql instead.
CREATE DATABASE IF NOT EXISTS fixora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fixora;

CREATE TABLE IF NOT EXISTS `customers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `mobile` char(10) NOT NULL,
  `email` varchar(150) NOT NULL,
  `address` varchar(300) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bookings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `customer` int unsigned NOT NULL,
  `service` varchar(60) NOT NULL,
  `rate` int NOT NULL,
  `units` int NOT NULL,
  `visit` date NOT NULL,
  `slot` varchar(30) NOT NULL,
  `note` varchar(300) NOT NULL,
  `status` enum('Requested','Confirmed','Cancelled') NOT NULL DEFAULT 'Requested',
  `created` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `customer` (`customer`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`customer`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `booking` int unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(20) NOT NULL,
  `paid_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `payment_booking_idx` (`booking`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
