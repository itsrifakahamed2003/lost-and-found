-- Found Items App — Complete Database Schema
-- Single-file setup: CREATE DATABASE, all tables, indexes, foreign keys, seed data.
-- Safe to re-import (ON DUPLICATE KEY / INSERT IGNORE).
-- Default admin: Username = Admin  |  Password = Admin@1234

CREATE DATABASE IF NOT EXISTS `found_items_db`
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE `found_items_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `users` (
    `id`         int(11)      NOT NULL AUTO_INCREMENT,
    `name`       varchar(100) NOT NULL,
    `email`      varchar(255) NOT NULL UNIQUE,
    `password`   varchar(255) NOT NULL,
    `is_banned`  tinyint(1)   NOT NULL DEFAULT 0,
    `created_at` timestamp    NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin` (
    `id`       int(11)      NOT NULL AUTO_INCREMENT,
    `username` varchar(100) NOT NULL UNIQUE,
    `email`    varchar(255) DEFAULT NULL,
    `password` varchar(255) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `items` (
    `id`          int(11)                              NOT NULL AUTO_INCREMENT,
    `user_id`     int(11)                              NOT NULL,
    `item_name`   varchar(255)                         NOT NULL,
    `description` text                                 NOT NULL,
    `image`       varchar(300)                         NOT NULL,
    `image2`      varchar(300)                         DEFAULT NULL,
    `image3`      varchar(300)                         DEFAULT NULL,
    `location`    varchar(500)                         NOT NULL,
    `found_date`  date                                 DEFAULT NULL,
    `contact`     varchar(20)                          NOT NULL,
    `category`    varchar(100)                         DEFAULT 'General',
    `status`      enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `created_at`  timestamp                            NOT NULL DEFAULT current_timestamp(),
    `updated_at`  timestamp                            NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_status`  (`status`),
    KEY `idx_created` (`created_at`),
    CONSTRAINT `fk_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
    `id`            int(11)              NOT NULL AUTO_INCREMENT,
    `user_id`       int(11)              NOT NULL,
    `type`          varchar(50)          NOT NULL,
    `message`       text                 NOT NULL,
    `related_id`    int(11)              DEFAULT NULL,
    `user_visible`  tinyint(1)           NOT NULL DEFAULT 1,
    `admin_visible` tinyint(1)           NOT NULL DEFAULT 0,
    `user_viewed`   tinyint(1)           NOT NULL DEFAULT 0,
    `admin_viewed`  tinyint(1)           NOT NULL DEFAULT 0,
    `role`          enum('user','admin') NOT NULL DEFAULT 'user',
    `is_read`       tinyint(1)           NOT NULL DEFAULT 0,
    `created_at`    datetime             NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_notif_user_visible` (`user_id`, `user_visible`, `user_viewed`),
    KEY `idx_notif_admin`        (`admin_visible`, `admin_viewed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_log` (
    `id`         int(11)              NOT NULL AUTO_INCREMENT,
    `actor_type` enum('user','admin') NOT NULL,
    `actor_id`   int(11)              NOT NULL,
    `actor_name` varchar(100)         NOT NULL,
    `action`     varchar(100)         NOT NULL,
    `target`     varchar(255)         DEFAULT NULL,
    `details`    text                 DEFAULT NULL,
    `ip_address` varchar(45)          DEFAULT NULL,
    `created_at` timestamp            NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_log_actor`   (`actor_type`, `actor_id`),
    KEY `idx_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_edit_requests` (
    `id`               int(11)                              NOT NULL AUTO_INCREMENT,
    `item_id`          int(11)                              NOT NULL,
    `user_id`          int(11)                              NOT NULL,
    `new_item_name`    varchar(255)                         NOT NULL,
    `new_description`  text                                 NOT NULL,
    `new_category`     varchar(100)                         DEFAULT 'General',
    `new_location`     varchar(500)                         NOT NULL,
    `new_found_date`   date                                 NOT NULL,
    `new_contact`      varchar(20)                          NOT NULL,
    `new_image`        varchar(300)                         DEFAULT NULL,
    `new_image2`       varchar(300)                         DEFAULT NULL,
    `new_image3`       varchar(300)                         DEFAULT NULL,
    `status`           enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `reviewed_at`      datetime                             DEFAULT NULL,
    `created_at`       timestamp                            NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_edit_item`   (`item_id`),
    KEY `idx_edit_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_delete_requests` (
    `id`          int(11)                              NOT NULL AUTO_INCREMENT,
    `item_id`     int(11)                              NOT NULL,
    `user_id`     int(11)                              NOT NULL,
    `reason`      text                                 DEFAULT NULL,
    `status`      enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `reviewed_at` datetime                             DEFAULT NULL,
    `created_at`  timestamp                            NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_delreq_item`   (`item_id`),
    KEY `idx_delreq_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin seed: Username = Admin, Password = Admin@1234
INSERT INTO `admin` (`username`, `email`, `password`)
VALUES ('Admin', 'admin@found-items.local', '$2y$10$ht/lh07vYxT2UPnubimn/ejqKcDnnnloa8/SFzT7mpwUbRsk6Y.u.')
ON DUPLICATE KEY UPDATE
    `username` = VALUES(`username`),
    `password` = VALUES(`password`);

-- Sample users (password = "password123")
INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_banned`)
VALUES
    (1, 'Test User', 'test@example.com', '$2y$10$Rtox4T.s0dalRHb0UL8RFeJdfHMq8Wv66.wrGPjtHGQQWzQrBZ/ay', 0),
    (2, 'Demo User', 'demo@example.com', '$2y$10$Rtox4T.s0dalRHb0UL8RFeJdfHMq8Wv66.wrGPjtHGQQWzQrBZ/ay', 0)
ON DUPLICATE KEY UPDATE
    `name`     = VALUES(`name`),
    `email`    = VALUES(`email`),
    `password` = VALUES(`password`);

-- Demo items
INSERT IGNORE INTO `items`
    (`id`, `user_id`, `item_name`, `description`, `image`, `image2`, `image3`, `location`, `found_date`, `contact`, `category`, `status`, `created_at`, `updated_at`)
VALUES
    (1, 1, 'Black Wallet',      'Black leather wallet found near bus stop', 'uploads/1776705008_46565966045_df10119ea1_h.jpg', NULL, NULL, 'Bus stop, Colombo',                                    NULL,         '0771234567', 'General',     'approved', '2026-06-03 03:51:51', '2026-06-03 03:51:51'),
    (2, 1, 'Blue Backpack',     'Blue backpack with books inside',           'uploads/1776709553_7706.png',                      NULL, NULL, 'Train station, Kandy',                                 NULL,         '0771234567', 'General',     'approved', '2026-06-03 03:51:51', '2026-06-03 03:51:51'),
    (5, 1, 'Zane Valenzuela',   'Consectetur error at',                      'uploads/1777004637_5285.png',                      NULL, NULL, '7.413247382472246,81.82695402358803|Custom location',  '2026-04-24', '0771234567', 'General',     'approved', '2026-06-03 03:51:51', '2026-06-03 03:51:51'),
    (6, 2, 'PURSE',             'NEW',                                       'uploads/beefb528cb9f5e63_1780458897.png',           '',   '',   '23.053083547717627,90.797062173225|Custom location',   '2026-06-03', '0787657465', 'Accessories', 'pending',  '2026-06-03 03:54:57', '2026-06-03 03:54:57'),
    (7, 2, 'CAR',               'asdasd',                                    'uploads/e97ee6a1afb88ca6_1780459928.png',           '',   '',   '24.165891748414182,82.74958601308445|Custom location', '2026-06-03', '0787657657', 'Jewellery',   'pending',  '2026-06-03 04:12:08', '2026-06-03 04:12:08');

ALTER TABLE `items` AUTO_INCREMENT = 8;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
