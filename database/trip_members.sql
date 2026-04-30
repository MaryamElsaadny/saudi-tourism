-- ============================================================
-- Table: trip_members
-- Tracks invited friends for private trips.
-- Run this once in your MySQL database (e.g. via phpMyAdmin).
-- ============================================================

CREATE TABLE IF NOT EXISTS `trip_members` (
  `id`         INT            NOT NULL AUTO_INCREMENT,
  `trip_id`    INT            NOT NULL,
  `user_email` VARCHAR(255)   NOT NULL,
  `status`     ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_trip_id` (`trip_id`),
  INDEX `idx_email`   (`user_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
