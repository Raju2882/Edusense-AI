CREATE TABLE `actionable_insights` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `insight_text` TEXT NOT NULL,
  `insight_date` DATE NOT NULL,
  `type` ENUM('suggestion', 'praise', 'observation') NOT NULL,
  `is_read` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `student_date_type` (`student_id`, `insight_date`, `type`)
);
