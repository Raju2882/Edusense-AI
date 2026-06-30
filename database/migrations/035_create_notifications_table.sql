DROP TABLE IF EXISTS `notifications`;

CREATE TABLE `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `user_type` ENUM('student', 'parent') NOT NULL,
    `notification_type` VARCHAR(50) DEFAULT 'general',
    `subject` VARCHAR(255) DEFAULT NULL,
    `message` TEXT NOT NULL,
    `related_student_id` INT DEFAULT NULL, -- Link notification to a specific student, especially for parents
    `is_read` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user_notif` (`user_id`, `user_type`),
    INDEX `idx_is_read` (`is_read`),
    FOREIGN KEY (`related_student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);