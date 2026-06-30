-- database/migrations/028_add_description_to_admin_activity_log.sql

ALTER TABLE `admin_activity_log`
ADD COLUMN `description` TEXT,
ADD COLUMN `ip_address` VARCHAR(45);