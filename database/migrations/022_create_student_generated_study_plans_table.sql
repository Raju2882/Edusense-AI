-- Migration 022: Create student_generated_study_plans table

CREATE TABLE `student_generated_study_plans` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `exam_name` VARCHAR(255) NOT NULL,
  `exam_date` DATE NOT NULL,
  `generated_plan_json` JSON NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);
