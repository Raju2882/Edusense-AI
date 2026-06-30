CREATE TABLE IF NOT EXISTS `government_exams` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `exam_name` VARCHAR(255) NOT NULL,
    `exam_date` DATE NOT NULL,
    `application_start_date` DATE NULL,
    `application_end_date` DATE NULL,
    `description` TEXT NULL,
    `eligibility_criteria` TEXT NULL,
    `official_website_url` VARCHAR(255) NULL,
    `status` ENUM('upcoming', 'active', 'completed') DEFAULT 'upcoming',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);