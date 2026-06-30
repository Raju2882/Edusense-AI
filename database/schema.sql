-- EduSense AI - Database Schema
--
-- This script creates the database and all necessary tables
-- for the EduSense AI application.
--
-- Database: edusense_ai

-- CREATE DATABASE IF NOT EXISTS edusense_ai;
-- USE edusense_ai;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--
CREATE TABLE `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --------------------------------------------------------

--
-- Table structure for table `parents`
--
CREATE TABLE `parents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `is_approved` BOOLEAN DEFAULT FALSE, -- New column for parent account approval
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --------------------------------------------------------

--
-- Table structure for table `learning_styles_map`
--
CREATE TABLE `learning_styles_map` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT
);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `learning_style_id` INT DEFAULT NULL,
  `points` INT DEFAULT 0, -- New column for gamification
  `linked_parent_id` INT DEFAULT NULL, -- New column for linking primary parent
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `is_active` BOOLEAN DEFAULT TRUE,
  FOREIGN KEY (`linked_parent_id`) REFERENCES `parents`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`learning_style_id`) REFERENCES `learning_styles_map`(`id`) ON DELETE SET NULL
);

-- --------------------------------------------------------

--
-- Table structure for table `student_syllabuses`
--
CREATE TABLE `student_syllabuses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `extracted_text` LONGTEXT,
  `extracted_subjects_json` JSON,
  `upload_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `study_plans`
--
CREATE TABLE `study_plans` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `status` ENUM('Pending', 'Completed', 'Missed') DEFAULT 'Pending',
  `completion_date` DATE DEFAULT NULL,
  `planned_hours` INT DEFAULT 0,
  `completed_hours` INT DEFAULT 0,
  `focus_score` DECIMAL(5, 2) DEFAULT 0.00,
  `generated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `syllabus_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`syllabus_id`) REFERENCES `student_syllabuses`(`id`) ON DELETE SET NULL
);

-- --------------------------------------------------------

--
-- Table structure for table `study_streaks`
--
CREATE TABLE `study_streaks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL UNIQUE,
  `current_streak` INT DEFAULT 0,
  `max_streak` INT DEFAULT 0,
  `last_completed_date` DATE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `focus_sessions`
--
CREATE TABLE `focus_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NOT NULL,
  `duration_minutes` INT,
  `productivity_score` DECIMAL(5, 2) DEFAULT 0.00,
  `distractions_logged` INT,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `daily_insights`
--
CREATE TABLE `daily_insights` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `insight_date` DATE NOT NULL,
  `total_study_minutes` INT DEFAULT 0,
  `tasks_completed` INT DEFAULT 0,
  `tasks_missed` INT DEFAULT 0,
  `focus_score` DECIMAL(5, 2) DEFAULT 0.00,
  `distraction_score` DECIMAL(5, 2) DEFAULT 0.00,
  UNIQUE (`student_id`, `insight_date`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `distractions`
--
CREATE TABLE `distractions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `distraction_date` DATE NOT NULL,
  `duration_minutes` INT NOT NULL,
  `activity_type` VARCHAR(255) NOT NULL,
  `notes` TEXT,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `government_exams`
--
CREATE TABLE `government_exams` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `registration_deadline` DATE,
  `exam_date` DATE,
  `url` VARCHAR(2083)
);

-- --------------------------------------------------------

--
-- Table structure for table `ai_tools`
--
CREATE TABLE `ai_tools` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL UNIQUE,
  `description` TEXT,
  `url` VARCHAR(2083) NOT NULL,
  `category` VARCHAR(100), -- e.g., 'Study Planner', 'Content Generator', 'Summarizer'
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- --------------------------------------------------------

--
-- Table structure for table `government_exam_ai_tools`
--
CREATE TABLE `government_exam_ai_tools` (
  `exam_id` INT NOT NULL,
  `ai_tool_id` INT NOT NULL,
  PRIMARY KEY (`exam_id`, `ai_tool_id`),
  FOREIGN KEY (`exam_id`) REFERENCES `government_exams`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`ai_tool_id`) REFERENCES `ai_tools`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--
CREATE TABLE `resources` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `url` VARCHAR(2083),
  `file_path` VARCHAR(255),
  `exam_id` INT DEFAULT NULL, -- New column to link to government_exams
  `type` ENUM('PDF', 'Video', 'Link', 'Article', 'interactive', 'simulation') NOT NULL,
  `subject` VARCHAR(255),
  `uploaded_by` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`uploaded_by`) REFERENCES `admins`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`exam_id`) REFERENCES `government_exams`(`id`) ON DELETE SET NULL
);

-- --------------------------------------------------------

--
-- Table structure for table `news`
--
CREATE TABLE `news` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `category` ENUM('education', 'exam', 'scholarship', 'job', 'general', 'AI in Education', 'Exam Preparation', 'General Education') DEFAULT 'general',
  `schedule_date` DATETIME DEFAULT NULL,
  `published_by` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`published_by`) REFERENCES `admins`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `motivation_quotes`
--
CREATE TABLE `motivation_quotes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `quote` TEXT NOT NULL,
    `author` VARCHAR(255)
);

-- --------------------------------------------------------

--
-- Table structure for table `badges`
--
CREATE TABLE `badges` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL UNIQUE,
    `description` TEXT NOT NULL,
    `image_url` VARCHAR(255), -- Path to badge image/icon
    `points_required` INT DEFAULT 0
);

-- --------------------------------------------------------

--
-- Table structure for table `student_badges`
--
CREATE TABLE `student_badges` (
    `student_id` INT NOT NULL,
    `badge_id` INT NOT NULL,
    `achieved_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`student_id`, `badge_id`),
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`badge_id`) REFERENCES `badges`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `morning_habits`
--
CREATE TABLE `morning_habits` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `icon_class` VARCHAR(255), -- e.g., 'fas fa-sun', 'fas fa-tint'
  `default_order` INT UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- --------------------------------------------------------

--
-- Table structure for table `student_daily_habits`
--
CREATE TABLE `student_daily_habits` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `habit_id` INT NOT NULL,
  `completion_date` DATE NOT NULL,
  `is_completed` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (`student_id`, `habit_id`, `completion_date`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`habit_id`) REFERENCES `morning_habits`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `student_mood_logs`
--
CREATE TABLE `student_mood_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `mood` VARCHAR(50) NOT NULL, -- e.g., 'happy', 'tired', 'stressed', 'low_energy', 'normal'
  `log_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (`student_id`, `log_date`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `type` ENUM('missed_study', 'streak_break', 'low_focus', 'mood_alert', 'weekly_summary', 'general') NOT NULL,
  `message` TEXT NOT NULL,
  `date_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('sent', 'read', 'unread') DEFAULT 'unread',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`parent_id`) REFERENCES `parents`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);


-- --------------------------------------------------------

--
-- Table structure for table `admin_notifications`
--
CREATE TABLE `admin_notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT,
  `recipient_type` ENUM('student', 'parent', 'all_students', 'all_parents', 'admin') NOT NULL,
  `student_recipient_id` INT,
  `parent_recipient_id` INT,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT,
  `is_read` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `notification_type` VARCHAR(50)
);

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity_log`
--
CREATE TABLE `admin_activity_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT NOT NULL,
  `action_type` VARCHAR(100) NOT NULL,
  `target_entity` VARCHAR(100),
  `target_id` INT,
  `description` TEXT,
  `ip_address` VARCHAR(45),
  `action_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `student_activity`
--
-- This table aggregates daily student activity for cron job processing.
CREATE TABLE `student_activity` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `activity_date` DATE NOT NULL,
  `completed_study_minutes` INT DEFAULT 0, -- Total study minutes completed for the day
  `planned_study_minutes` INT DEFAULT 0, -- Derived from study_plans, need a way to define 'planned'
  `focus_minutes` INT DEFAULT 0, -- Focus minutes for the day
  `mood` VARCHAR(50), -- Last logged mood for the day
  `current_streak_days` INT DEFAULT 0, -- Current streak for the day (from study_streaks)
  `tasks_completed_count` INT DEFAULT 0, -- Count of tasks completed on this day
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (`student_id`, `activity_date`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `parent_student_link`
--
-- Connects a parent to one or more students
CREATE TABLE `parent_student_link` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  `request_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `approval_date` DATETIME DEFAULT NULL,
  `link_code` VARCHAR(255) UNIQUE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`parent_id`) REFERENCES `parents`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `parent_approvals`
--
CREATE TABLE `parent_approvals` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT NOT NULL,
  `approved` TINYINT(1) DEFAULT 0, -- 0 = Not Approved, 1 = Approved
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`parent_id`) REFERENCES `parents`(`id`) ON DELETE CASCADE
);

--
-- Indexes for performance
--
ALTER TABLE `parent_approvals` ADD INDEX `idx_parent_id` (`parent_id`);
ALTER TABLE `parent_approvals` ADD INDEX `idx_approved` (`approved`);

-- --------------------------------------------------------

--
-- Table structure for table `parent_notifications`
--
CREATE TABLE `parent_notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `notification_type` VARCHAR(50),
  `related_student_id` INT,
  FOREIGN KEY (`parent_id`) REFERENCES `parents`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `student_bookmarks`
--
-- Allows students to bookmark resources
CREATE TABLE `student_bookmarks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `resource_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--
CREATE TABLE `login_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_type` VARCHAR(50) NOT NULL,
  `user_id` INT,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempt_time` TIMESTAMP NOT NULL,
  `success` BOOLEAN NOT NULL
);

-- --------------------------------------------------------

--
-- Table structure for table `persistent_logins`
--
CREATE TABLE `persistent_logins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `user_type` VARCHAR(50) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `token` (`token`),
  FOREIGN KEY (`user_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `student_exam_recommendations`
--
CREATE TABLE `student_exam_recommendations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `exam_id` INT NOT NULL,
  `recommendation_score` DECIMAL(5, 2),
  `is_bookmarked` BOOLEAN DEFAULT FALSE,
  `recommended_on` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`exam_id`) REFERENCES `government_exams`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `student_habits`
--
CREATE TABLE `student_habits` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `habit_name` VARCHAR(255) NOT NULL,
  `is_completed` BOOLEAN DEFAULT FALSE,
  `completion_date` DATE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `study_plan_tasks`
--
CREATE TABLE `study_plan_tasks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `plan_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `due_date` DATE,
  `status` ENUM('pending', 'completed', 'in_progress') DEFAULT 'pending',
  FOREIGN KEY (`plan_id`) REFERENCES `study_plans`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--
CREATE TABLE `system_settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(255) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `description` TEXT,
  `last_updated` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- --------------------------------------------------------

--
-- Table structure for table `websites`
--
CREATE TABLE `websites` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL UNIQUE,
  `category` VARCHAR(100),
  `description` TEXT,
  `url` VARCHAR(2083) NOT NULL,
  `icon` VARCHAR(255)
);

-- --------------------------------------------------------

--
-- Table structure for table `questionnaire_responses`
--
CREATE TABLE `questionnaire_responses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `question` TEXT,
  `answer` TEXT,
  `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--
CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(255) NOT NULL UNIQUE,
  `date_of_manufacture` DATE NOT NULL,
  `quantity` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
