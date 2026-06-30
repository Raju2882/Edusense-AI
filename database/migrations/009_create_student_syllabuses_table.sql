-- database/migrations/009_create_student_syllabuses_table.sql

CREATE TABLE `student_syllabuses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `extracted_text` LONGTEXT, -- To store potentially large text content
  `extracted_subjects_json` JSON, -- To store structured subject info (e.g., from an improved detect_subjects)
  `upload_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);
