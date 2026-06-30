SET FOREIGN_KEY_CHECKS=0;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 26, 2024 at 02:00 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

--
-- Database: `edusense_ai`
--

-- --------------------------------------------------------
--
-- Truncate table before insert `admins`
--
TRUNCATE TABLE `admins`;
--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `email`, `password`, `created_at`) VALUES
(1, 'admin', 'admin@gmail.com', 'Admin@123', '2024-06-26 11:59:04');

-- --------------------------------------------------------

--
-- Truncate table before insert `admin_activity_log`
--
TRUNCATE TABLE `admin_activity_log`;
--
-- Dumping data for table `admin_activity_log`
--

INSERT INTO `admin_activity_log` (`id`, `admin_id`, `action_type`, `target_entity`, `target_id`, `action_time`) VALUES
(1, 1, 'login', 'admin', 1, '2024-06-26 10:09:59'),
(2, 1, 'view_page', 'dashboard', 0, '2024-06-26 10:10:05'),
(3, 1, 'create', 'news', 101, '2024-06-26 10:15:30'),
(4, 1, 'update', 'student', 201, '2024-06-26 10:20:00');

-- --------------------------------------------------------

--
-- Truncate table before insert `admin_notifications`
--
TRUNCATE TABLE `admin_notifications`;
--
-- Dumping data for table `admin_notifications`
--

INSERT INTO `admin_notifications` (`id`, `admin_id`, `recipient_type`, `student_recipient_id`, `parent_recipient_id`, `subject`, `message`, `created_at`, `notification_type`) VALUES
(1, 1, 'parent', NULL, 1, 'Link Request', 'Parent-student link request from parent #1 for student #101', '2024-06-26 10:25:00', NULL),
(2, 1, 'student', 1, NULL, 'Security Alert', 'Suspicious activity detected on student account #1', '2024-06-26 10:30:15', NULL),
(3, 1, 'all_parents', NULL, NULL, 'System Maintenance', 'System update scheduled for tomorrow at 2 AM.', '2024-06-26 10:35:00', NULL);


--
-- Dumping data for table `ai_tools`
--

INSERT INTO `ai_tools` (`id`, `name`, `category`, `description`, `url`) VALUES
(1, 'Grammarly', 'Writing', 'AI-powered writing assistant to help with grammar, spelling, and style.', 'https://www.grammarly.com/'),
(2, 'Khan Academy', 'Learning', 'Offers practice exercises, instructional videos, and a personalized learning dashboard.', 'https://www.khanacademy.org/'),
(3, 'Quizlet', 'Study Aids', 'Create and use flashcards, games, and other study tools.', 'https://quizlet.com/');

-- --------------------------------------------------------

--
-- Truncate table before insert `distractions`
--
TRUNCATE TABLE `distractions`;
-- --------------------------------------------------------

--
-- Truncate table before insert `focus_sessions`
--
TRUNCATE TABLE `focus_sessions`;
--
-- Dumping data for table `focus_sessions`
--

INSERT INTO `focus_sessions` (`id`, `student_id`, `start_time`, `end_time`, `duration_minutes`) VALUES
(1, 1, '2024-06-26 10:45:00', '2024-06-26 11:10:00', 25),
(2, 1, '2024-06-26 11:15:30', '2024-06-26 11:45:30', 30),
(3, 2, '2024-06-26 10:50:00', '2024-06-26 11:20:00', 30);

-- --------------------------------------------------------

--
-- Truncate table before insert `government_exams`
--
TRUNCATE TABLE `government_exams`;
--
-- Dumping data for table `government_exams`
--


INSERT INTO `government_exams` (`id`, `name`, `description`, `exam_date`, `url`) VALUES
 (1, 'Civil Services Exam', 'National competitive examination for recruitment to various Civil Services of the Government of India.', '2025-06-01', 'https://upsc.gov.in/'),
 (2, 'SSC Combined Graduate Level Exam', 'Exam for recruitment to various Group B and Group C posts in different ministries/departments/organizations of the Government of India.', '2025-07-15', 'https://ssc.nic.in/');
 
-- --------------------------------------------------------



--
-- Truncate table before insert `learning_styles_map`
--
TRUNCATE TABLE `learning_styles_map`;
--
-- Dumping data for table `learning_styles_map`
--

INSERT INTO `learning_styles_map` (`id`, `name`, `description`) VALUES
(1, 'Visual', 'Prefers using images, graphics, and other visual aids to understand and remember information.'),
(2, 'Auditory', 'Learns best through listening to lectures, discussions, and recordings.'),
(3, 'Kinesthetic', 'Learns by doing, through hands-on activities, experiments, and physical movement.'),
(4, 'Reading/Writing', 'Prefers learning through written text, taking notes, and reading books and articles.');

-- --------------------------------------------------------

--
-- Truncate table before insert `login_attempts`
--
TRUNCATE TABLE `login_attempts`;
--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `user_type`, `user_id`, `ip_address`, `attempt_time`, `success`) VALUES
(1, 'student', 1, '127.0.0.1', '2024-06-26 10:00:00', 1),
(2, 'student', 99, '192.168.1.10', '2024-06-26 10:02:30', 0),
(3, 'parent', 1, '127.0.0.1', '2024-06-26 10:05:00', 1);

-- --------------------------------------------------------

--
-- Truncate table before insert `news`
--
TRUNCATE TABLE `news`;
--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `title`, `content`, `schedule_date`, `published_by`, `category`) VALUES
 (1, 'New AI in Education', 'AI is transforming the way students learn, offering personalized experiences and intelligent tutoring.', '2024-06-26', 1, 'AI in Education'),
 (2, 'Exam Prep Strategies', 'Experts share tips on how to effectively prepare for major exams, from time management to study techniques.', '2024-06-25', 1, 'Exam Preparation'),
 (3, 'The Future of Remote Learning', 'Exploring the trends and technologies that will shape remote education in the coming years.', '2024-06-24', 1, 'General Education');
-- --------------------------------------------------------

--
-- Truncate table before insert `notifications`
--
TRUNCATE TABLE `notifications`;
--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `parent_id`, `student_id`, `type`, `message`, `date_time`, `status`) VALUES
(1, 1, 1, 'plan', 'Your study plan for today is ready!', '2024-06-26 08:00:00', 'unread'),
(2, 1, 1, 'reminder', 'Reminder: Math test tomorrow.', '2024-06-25 18:30:00', 'read'),
(3, 1, 2, 'resource', 'New article added to your recommended reading list.', '2024-06-26 09:15:00', 'unread');

-- --------------------------------------------------------

--
-- Truncate table before insert `parents`
--
TRUNCATE TABLE `parents`;
--
-- Dumping data for table `parents`
--

INSERT INTO `parents` (`id`, `name`, `email`, `password`, `created_at`) VALUES
(1, 'Jane Doe', 'parent@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', '2024-06-26 11:59:04');

-- --------------------------------------------------------

--
-- Truncate table before insert `parent_approvals`
--
TRUNCATE TABLE `parent_approvals`;
-- --------------------------------------------------------

--
-- Truncate table before insert `parent_notifications`
--
TRUNCATE TABLE `parent_notifications`;
--
-- Dumping data for table `parent_notifications`
--

INSERT INTO `parent_notifications` (`id`, `parent_id`, `message`, `is_read`, `created_at`, `notification_type`, `related_student_id`) VALUES
(1, 1, 'Alice has completed 80% of her study plan for today.', 0, '2024-06-26 11:00:00', 'progress_update', 1),
(2, 1, 'A new weekly report for Alice is available.', 1, '2024-06-24 09:00:00', 'report', 1),
(3, 1, 'Bob seems to be struggling with Physics. Consider a review session.', 0, '2024-06-26 11:30:00', 'concern', 2);

-- --------------------------------------------------------

--
-- Truncate table before insert `parent_student_link`
--
TRUNCATE TABLE `parent_student_link`;
--
-- Dumping data for table `parent_student_link`
--

INSERT INTO `parent_student_link` (`id`, `parent_id`, `student_id`, `status`, `request_date`, `approval_date`, `link_code`) VALUES
(1, 1, 1, 'approved', '2024-06-26 09:30:00', '2024-06-26 09:35:00', 'ABC123XYZ'),
(2, 1, 2, 'pending', '2024-06-26 09:40:00', NULL, 'DEF456UVW');

-- --------------------------------------------------------

--
-- Truncate table before insert `persistent_logins`
--
TRUNCATE TABLE `persistent_logins`;
-- --------------------------------------------------------

--
-- Truncate table before insert `questionnaire_responses`
--
TRUNCATE TABLE `questionnaire_responses`;
--
-- Dumping data for table `questionnaire_responses`
--

INSERT INTO `questionnaire_responses` (`id`, `student_id`, `question`, `answer`, `submitted_at`) VALUES
(1, 1, 'preferred_subjects', 'Science, Math', '2024-06-26 09:05:10'),
(2, 1, 'learning_goals', 'Prepare for university entrance exams.', '2024-06-26 09:05:10'),
(3, 2, 'preferred_subjects', 'History, Literature', '2024-06-26 09:10:25');

-- --------------------------------------------------------

--
-- Truncate table before insert `resources`
--
TRUNCATE TABLE `resources`;
--
-- Dumping data for table `resources`
--

INSERT INTO `resources` (`id`, `title`, `description`, `url`, `type`, `subject`) VALUES
(1, 'Calculus Explained', 'In-depth video tutorials on calculus concepts.', 'http://example.com/calculus', 'video', 'Math'),
(2, 'Modern World History', 'An interactive timeline of major world events.', 'http://example.com/history', 'interactive', 'History'),
(3, 'Chemistry Simulations', 'Practice chemistry experiments in a virtual lab.', 'http://example.com/chemlab', 'simulation', 'Science');

-- --------------------------------------------------------

--
-- Truncate table before insert `students`
--
TRUNCATE TABLE `students`;
--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `name`, `email`, `password`, `learning_style_id`, `points`, `linked_parent_id`, `created_at`) VALUES
(1, 'Alice Smith', 'student@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', 1, 250, 1, '2024-06-26 11:59:04'),
(2, 'Bob Johnson', 'student2@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', 3, 180, 1, '2024-06-26 11:59:04');

-- --------------------------------------------------------

--
-- Truncate table before insert `student_activity`
--
TRUNCATE TABLE `student_activity`;
--
-- Dumping data for table `student_activity`
--

INSERT INTO `student_activity` (`id`, `student_id`, `activity_date`, `completed_study_minutes`, `planned_study_minutes`, `mood`, `focus_minutes`, `current_streak_days`, `tasks_completed_count`) VALUES
(1, 1, '2024-06-26', 60, 90, 'happy', 50, 5, 1),
(2, 1, '2024-06-25', 120, 120, 'normal', 100, 4, 2),
(3, 1, '2024-06-24', 45, 60, 'tired', 30, 3, 0),
(4, 1, '2024-06-23', 90, 90, 'happy', 80, 2, 1),
(5, 1, '2024-06-22', 75, 75, 'happy', 70, 1, 1),
(6, 1, '2024-06-21', 0, 60, 'normal', 0, 0, 0),
(7, 1, '2024-06-20', 100, 100, 'happy', 90, 1, 2);

-- --------------------------------------------------------

--
-- Truncate table before insert `student_bookmarks`
--
TRUNCATE TABLE `student_bookmarks`;
--
-- Dumping data for table `student_bookmarks`
--

INSERT INTO `student_bookmarks` (`id`, `student_id`, `resource_id`, `created_at`) VALUES
(1, 1, 1, '2024-06-26 10:40:15'),
(2, 1, 3, '2024-06-26 10:41:00'),
(3, 2, 2, '2024-06-26 10:42:30');

-- --------------------------------------------------------

--
-- Truncate table before insert `student_exam_recommendations`
--
TRUNCATE TABLE `student_exam_recommendations`;
--
-- Dumping data for table `student_exam_recommendations`
--

INSERT INTO `student_exam_recommendations` (`id`, `student_id`, `exam_id`, `recommendation_score`, `is_bookmarked`, `recommended_on`) VALUES
(1, 1, 1, 0.85, 1, '2024-06-26 09:50:00'),
(2, 1, 2, 0.72, 0, '2024-06-26 09:50:00'),
(3, 2, 2, 0.91, 1, '2024-06-26 09:55:10');

-- --------------------------------------------------------

--
-- Truncate table before insert `student_habits`
--
TRUNCATE TABLE `student_habits`;
--
-- Dumping data for table `student_habits`
--

INSERT INTO `student_habits` (`id`, `student_id`, `habit_name`, `is_completed`, `completion_date`) VALUES
(1, 1, 'Review flashcards for 15 minutes', 1, '2024-06-26'),
(2, 1, 'Plan study session for the day', 1, '2024-06-26'),
(3, 1, 'Read one news article', 0, NULL);

-- --------------------------------------------------------

--
-- Truncate table before insert `student_syllabuses`
--
TRUNCATE TABLE `student_syllabuses`;
-- --------------------------------------------------------

--
-- Truncate table before insert `study_plans`
--
TRUNCATE TABLE `study_plans`;
--
-- Dumping data for table `study_plans`
--

INSERT INTO `study_plans` (`id`, `student_id`, `title`, `start_date`, `end_date`, `description`, `generated_at`, `completion_date`, `syllabus_id`) VALUES
(1, 1, 'Weekly Math Review', '2024-06-24', '2024-06-30', 'Focus on calculus and algebra.', '2024-06-23 20:00:00', NULL, NULL),
(2, 2, 'History Exam Prep', '2024-06-25', '2024-07-05', 'Covering chapters 5-8 of the textbook.', '2024-06-24 18:00:00', NULL, NULL);

-- --------------------------------------------------------

--
-- Truncate table before insert `study_plan_tasks`
--
TRUNCATE TABLE `study_plan_tasks`;
--
-- Dumping data for table `study_plan_tasks`
--

INSERT INTO `study_plan_tasks` (`id`, `plan_id`, `title`, `description`, `due_date`, `status`) VALUES
(1, 1, 'Complete Chapter 1 exercises', 'Problems 1-10 on page 50.', '2024-06-26', 'completed'),
(2, 1, 'Watch video on derivatives', 'Link provided in resources.', '2024-06-27', 'pending'),
(3, 2, 'Read Chapter 5', 'Take notes on key events.', '2024-06-26', 'in_progress');

-- --------------------------------------------------------

--
-- Truncate table before insert `system_settings`
--
TRUNCATE TABLE `system_settings`;
--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `description`, `last_updated`) VALUES
(1, 'site_name', 'EduSense AI', 'The name of the application.', '2024-06-26 10:07:00'),
(2, 'maintenance_mode', '0', 'Set to 1 to enable maintenance mode.', '2024-06-26 10:07:00'),
(3, 'default_notification_frequency', 'daily', 'Default frequency for sending notifications (e.g., daily, weekly).', '2024-06-26 10:07:00');

-- --------------------------------------------------------

--
-- Truncate table before insert `websites`
--
TRUNCATE TABLE `websites`;
--
-- Dumping data for table `websites`
--

INSERT INTO `websites` (`id`, `name`, `category`, `description`, `url`, `icon`) VALUES
(1, 'Stack Overflow', 'Programming', 'Community of programmers asking and answering questions.', 'https://stackoverflow.com/', 'stackoverflow.png'),
(2, 'MDN Web Docs', 'Web Development', 'Documentation for open web technologies, including CSS, HTML, and JavaScript.', 'https://developer.mozilla.org/', 'mdn.png'),
(3, 'GeeksforGeeks', 'Computer Science', 'A computer science portal for geeks with articles, quizzes, and practice problems.', 'https://www.geeksforgeeks.org/', 'geeksforgeeks.png');

SET FOREIGN_KEY_CHECKS=1;