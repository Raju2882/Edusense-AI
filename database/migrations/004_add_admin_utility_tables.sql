-- Migration: Add admin utility tables
-- Adds system_logs and system_settings tables

--
-- Table structure for table `system_logs`
--
CREATE TABLE `system_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT NULL,
  `action` VARCHAR(255) NOT NULL,
  `target_type` VARCHAR(100),
  `target_id` INT,
  `details` TEXT,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) COMMENT='Records actions performed by admins for audit and security.';

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--
CREATE TABLE `system_settings` (
  `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `description` TEXT,
  `last_updated_by` INT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`last_updated_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) COMMENT='Stores application-wide settings manageable by admins.';

-- --------------------------------------------------------

-- Seed some initial settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('site_name', 'EduSynch', 'The public name of the website.'),
('maintenance_mode', '0', 'Set to 1 to enable a site-wide maintenance notice.'),
('points_per_task', '10', 'Number of points awarded for completing a study task.');
