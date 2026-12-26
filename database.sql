-- ============================================================
--  Prisha Agro & Goat Farm — Database Schema
--  Import this file into phpMyAdmin or run via MySQL CLI:
--    mysql -u root -p prisha_agro < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `prisha_agro`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `prisha_agro`;

-- -------------------------------------------------------
--  1. Users  (registration & login)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`         VARCHAR(120)  NOT NULL,
    `email`        VARCHAR(180)  NOT NULL UNIQUE,
    `phone`        VARCHAR(20)   DEFAULT NULL,
    `password`     VARCHAR(255)  NOT NULL,           -- bcrypt hash
    `role`         ENUM('user','admin') DEFAULT 'user',
    `is_active`    TINYINT(1)    DEFAULT 1,
    `created_at`   DATETIME      DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
--  2. Goat Listings  (sell form submissions)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `goat_listings` (
    `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`      INT UNSIGNED  DEFAULT NULL,        -- NULL if submitted without login
    `owner_name`   VARCHAR(120)  NOT NULL,
    `phone`        VARCHAR(20)   NOT NULL,
    `location`     VARCHAR(200)  NOT NULL,
    `breed`        VARCHAR(100)  NOT NULL,
    `age_months`   SMALLINT      NOT NULL,
    `weight_kg`    DECIMAL(5,2)  NOT NULL,
    `price`        DECIMAL(10,2) NOT NULL,
    `use_category` ENUM('Breeding','Dairy','Meat') DEFAULT 'Breeding',
    `health_notes` TEXT          DEFAULT NULL,
    `image_url`    VARCHAR(500)  DEFAULT NULL,        -- stored file path
    `status`       ENUM('pending','approved','sold','rejected') DEFAULT 'pending',
    `region`       VARCHAR(100)  DEFAULT NULL,
    `description`  TEXT          DEFAULT NULL,
    `created_at`   DATETIME      DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
--  3. Contact / Inquiry Messages
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(120)  NOT NULL,
    `phone`      VARCHAR(20)   NOT NULL,
    `message`    TEXT          NOT NULL,
    `is_read`    TINYINT(1)    DEFAULT 0,
    `created_at` DATETIME      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
--  4. Orders / Checkout Inquiries
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
    `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`      INT UNSIGNED  DEFAULT NULL,
    `buyer_name`   VARCHAR(120)  NOT NULL,
    `phone`        VARCHAR(20)   NOT NULL,
    `email`        VARCHAR(180)  DEFAULT NULL,
    `city`         VARCHAR(100)  NOT NULL,
    `state`        VARCHAR(100)  NOT NULL,
    `cart_json`    JSON          NOT NULL,            -- full cart snapshot
    `total_amount` DECIMAL(12,2) NOT NULL,
    `payment_id`   VARCHAR(200)  DEFAULT NULL,        -- Razorpay payment ID
    `status`       ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
    `created_at`   DATETIME      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
--  5. Password Reset Tokens
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `email`      VARCHAR(180) NOT NULL,
    `token`      VARCHAR(100) NOT NULL,
    `expires_at` DATETIME     NOT NULL,
    `used`       TINYINT(1)   DEFAULT 0,
    `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
--  Sample approved listing (optional demo data)
-- -------------------------------------------------------
INSERT INTO `goat_listings`
    (`owner_name`, `phone`, `location`, `breed`, `age_months`, `weight_kg`, `price`, `use_category`, `health_notes`, `image_url`, `status`, `region`, `description`)
VALUES
    ('Prisha Farm', '8452905005', 'Satara, Maharashtra', 'Jamunapari', 18, 55.0, 35000, 'Dairy', 'Vaccinated against FMD & PPR. Dewormed quarterly.', 'images/jam.jpg', 'approved', 'Uttar Pradesh', 'Large dual-purpose Jamunapari. High milk yield, excellent breeding stock.'),
    ('Prisha Farm', '8452905005', 'Satara, Maharashtra', 'Beetal',      14, 42.0, 22000, 'Breeding', 'All vaccinations up to date.', 'images/beetal.jpg', 'approved', 'Punjab', 'Pure Punjab Beetal with great mothering instinct.'),
    ('Prisha Farm', '8452905005', 'Satara, Maharashtra', 'Sirohi',      12, 30.0, 14000, 'Meat',     'Healthy. Good FCR.', 'images/sirohi.jpg', 'approved', 'Rajasthan', 'Heat-tolerant Sirohi, excellent for arid regions.');
