-- Migration to create student_activity_log table

CREATE TABLE `student_activity_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `activity_type` VARCHAR(50) NOT NULL, -- e.g., 'task_completed', 'focus_session_start', 'mood_logged', 'plan_viewed'
  `activity_details` JSON, -- Store additional relevant data in JSON format
  `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- Add index for faster queries by student and time
CREATE INDEX `idx_student_activity_timestamp` ON `student_activity_log` (`student_id`, `timestamp`);
