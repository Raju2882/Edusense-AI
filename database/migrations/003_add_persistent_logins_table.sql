-- Migration: Add persistent_logins table
--
-- This migration adds the `persistent_logins` table to the database,
-- which is used to store tokens for the "Remember Me" functionality.

CREATE TABLE `persistent_logins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `user_type` VARCHAR(50) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `token` (`token`)
);
