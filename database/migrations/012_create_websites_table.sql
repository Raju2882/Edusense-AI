-- database/migrations/012_create_websites_table.sql

CREATE TABLE `websites` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL UNIQUE,
  `description` TEXT,
  `url` VARCHAR(2083) NOT NULL,
  `category` VARCHAR(100), -- e.g., 'Educational Portal', 'Practice Questions', 'News'
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Join table for many-to-many relationship between government_exams and websites
CREATE TABLE `government_exam_websites` (
  `exam_id` INT NOT NULL,
  `website_id` INT NOT NULL,
  PRIMARY KEY (`exam_id`, `website_id`),
  FOREIGN KEY (`exam_id`) REFERENCES `government_exams`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`website_id`) REFERENCES `websites`(`id`) ON DELETE CASCADE
);
