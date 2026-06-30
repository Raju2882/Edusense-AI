CREATE TABLE IF NOT EXISTS `scholarships` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `scholarship_name` VARCHAR(255) NOT NULL,
    `provider` VARCHAR(255) NULL,
    `amount` VARCHAR(100) NULL,
    `deadline` DATE NULL,
    `description` TEXT NULL,
    `eligibility_criteria` TEXT NULL,
    `official_website_url` VARCHAR(255) NULL,
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);