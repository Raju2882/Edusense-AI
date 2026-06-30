-- Migration: 015_create_parent_approval_table.sql
--
-- This migration creates the `parent_approvals` table to manage parent account approvals by admins.
--

CREATE TABLE `parent_approvals` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT NOT NULL,
  `approved` TINYINT(1) DEFAULT 0, -- 0 = Not Approved, 1 = Approved
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`parent_id`) REFERENCES `parents`(`id`) ON DELETE CASCADE
);

--
-- Indexes for performance
--
ALTER TABLE `parent_approvals` ADD INDEX `idx_parent_id` (`parent_id`);
ALTER TABLE `parent_approvals` ADD INDEX `idx_approved` (`approved`);
