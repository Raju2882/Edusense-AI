-- Migration: 031_create_student_activity_log_table.sql
-- Create student_activity_log table for detailed student activity logging.
CREATE TABLE `student_activity_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `activity_type` VARCHAR(100) NOT NULL,
  `activity_details` JSON, -- Store JSON encoded details of the activity
  `log_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);
