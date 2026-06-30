-- 021_create_focus_sessions_table.sql
-- This table will store individual focus timer sessions for each student.

CREATE TABLE `focus_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NULL,
  `duration_minutes` INT DEFAULT 0 COMMENT 'Actual focused duration in minutes',
  `status` ENUM('running', 'paused', 'completed', 'stopped') NOT NULL DEFAULT 'running',
  `session_goal_minutes` INT NOT NULL COMMENT 'The initial goal for the session (e.g., 25, 50)',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;