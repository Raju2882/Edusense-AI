-- database/migrations/010_create_admin_activity_log_table.sql

CREATE TABLE `admin_activity_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT NOT NULL,
  `action_type` VARCHAR(100) NOT NULL, -- e.g., 'create_student', 'edit_exam', 'publish_news'
  `target_entity` VARCHAR(100),       -- e.g., 'student', 'government_exam', 'news'
  `target_id` INT,                    -- ID of the entity acted upon (if applicable)
  `description` TEXT,                 -- Detailed description of the action
  `ip_address` VARCHAR(45),
  `action_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE
);
