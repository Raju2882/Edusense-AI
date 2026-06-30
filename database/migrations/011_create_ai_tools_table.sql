-- database/migrations/011_create_ai_tools_table.sql

CREATE TABLE `ai_tools` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL UNIQUE,
  `description` TEXT,
  `url` VARCHAR(2083) NOT NULL,
  `category` VARCHAR(100), -- e.g., 'Study Planner', 'Content Generator', 'Summarizer'
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Join table for many-to-many relationship between government_exams and ai_tools
CREATE TABLE `government_exam_ai_tools` (
  `exam_id` INT NOT NULL,
  `ai_tool_id` INT NOT NULL,
  PRIMARY KEY (`exam_id`, `ai_tool_id`),
  FOREIGN KEY (`exam_id`) REFERENCES `government_exams`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`ai_tool_id`) REFERENCES `ai_tools`(`id`) ON DELETE CASCADE
);
