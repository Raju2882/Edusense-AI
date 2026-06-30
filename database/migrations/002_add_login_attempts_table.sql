-- Migration: Add login_attempts table
--
-- This migration adds the `login_attempts` table to the database,
-- which is used to track failed login attempts and implement account lockout.

CREATE TABLE `login_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `email_index` (`email`)
);
