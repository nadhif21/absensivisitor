CREATE DATABASE IF NOT EXISTS `absensi_visitor` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `absensi_visitor`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(60) NOT NULL UNIQUE,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `buildings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL UNIQUE,
    `latitude` DECIMAL(10, 7) NOT NULL,
    `longitude` DECIMAL(10, 7) NOT NULL,
    `radius_in_meters` DECIMAL(10, 2) NOT NULL DEFAULT 1000,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rooms` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `building_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rooms_building` FOREIGN KEY (`building_id`) REFERENCES `buildings`(`id`) ON DELETE CASCADE,
    INDEX `idx_rooms_building_id` (`building_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
    `key` VARCHAR(100) NOT NULL PRIMARY KEY,
    `value` TEXT NOT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `visits` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `building_id` INT UNSIGNED NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `npk` VARCHAR(60) NOT NULL,
    `unit` VARCHAR(120) NOT NULL,
    `purpose` VARCHAR(255) NOT NULL,
    `rooms_json` JSON NOT NULL,
    `status` ENUM('checked_in', 'checked_out') NOT NULL DEFAULT 'checked_in',
    `check_in_latitude` DECIMAL(10, 7) DEFAULT NULL,
    `check_in_longitude` DECIMAL(10, 7) DEFAULT NULL,
    `check_in_distance_m` DECIMAL(10, 2) DEFAULT NULL,
    `check_in_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `check_in_date` DATE GENERATED ALWAYS AS (DATE(`check_in_at`)) STORED,
    `check_out_latitude` DECIMAL(10, 7) DEFAULT NULL,
    `check_out_longitude` DECIMAL(10, 7) DEFAULT NULL,
    `check_out_distance_m` DECIMAL(10, 2) DEFAULT NULL,
    `check_out_at` DATETIME DEFAULT NULL,
    `device_id` VARCHAR(120) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_visits_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_visits_building` FOREIGN KEY (`building_id`) REFERENCES `buildings`(`id`) ON DELETE RESTRICT,
    INDEX `idx_visits_check_in_at` (`check_in_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal
INSERT INTO `users` (`full_name`, `username`, `email`, `password_hash`, `is_admin`)
VALUES (
    'Administrator',
    'admin',
    'admin@example.com',
    '$2y$10$1WpwLHDA3815srPYnOqFL.3cukJeKqeXubJC0yxlVqETDAFancV5y',
    1
)
ON DUPLICATE KEY UPDATE
    `username` = VALUES(`username`),
    `email` = VALUES(`email`);

INSERT INTO `users` (`full_name`, `username`, `email`, `password_hash`, `is_admin`)
VALUES (
    'Visitor',
    'user',
    'user@example.com',
    '$2y$10$wpekDhZCl/1555iMhujCfeKW.zLedtRO5VBSkHfLzJy5FHNnWiS/i',
    0
)
ON DUPLICATE KEY UPDATE
    `username` = VALUES(`username`),
    `email` = VALUES(`email`);

INSERT INTO `settings` (`key`, `value`) VALUES
    ('reference_latitude', '-6.200000'),
    ('reference_longitude', '106.816666'),
    ('allowed_radius_in_meters', '1000')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

INSERT INTO `buildings` (`name`, `latitude`, `longitude`, `radius_in_meters`)
VALUES
    ('Gedung Arsip Teknik', -5.400166, 105.270477, 1000),
    ('Gedung Arsip Non Teknik', -6.2100000, 106.8266660, 1000)
ON DUPLICATE KEY UPDATE
    `latitude` = VALUES(`latitude`),
    `longitude` = VALUES(`longitude`),
    `radius_in_meters` = VALUES(`radius_in_meters`);

INSERT INTO `rooms` (`building_id`, `name`, `description`, `is_active`)
VALUES
    ((SELECT `id` FROM `buildings` WHERE `name` = 'Gedung Arsip Teknik' LIMIT 1), 'Ruang Arsip Teknik 1', 'Dokumen proyek teknik', 1),
    ((SELECT `id` FROM `buildings` WHERE `name` = 'Gedung Arsip Teknik' LIMIT 1), 'Ruang Arsip Teknik 2', 'Dokumen maintenance', 1),
    ((SELECT `id` FROM `buildings` WHERE `name` = 'Gedung Arsip Non Teknik' LIMIT 1), 'Ruang Arsip Umum', 'Surat-surat administrasi', 1),
    ((SELECT `id` FROM `buildings` WHERE `name` = 'Gedung Arsip Non Teknik' LIMIT 1), 'Ruang Rapat', 'Digunakan untuk rapat tamu', 1)
ON DUPLICATE KEY UPDATE
    `building_id` = VALUES(`building_id`),
    `description` = VALUES(`description`),
    `is_active` = VALUES(`is_active`);



