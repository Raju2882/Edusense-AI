SET FOREIGN_KEY_CHECKS=0;

--
-- Dumping additional data for table `admins`
--
INSERT INTO `admins` (`username`, `email`, `password`) VALUES
('manager', 'manager@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x');

--
-- Dumping additional data for table `parents`
--
INSERT INTO `parents` (`name`, `email`, `password`, `is_approved`) VALUES
('David Lee', 'david.lee@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', TRUE),
('Sarah Kim', 'sarah.kim@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', FALSE); -- Pending approval parent

--
-- Dumping additional data for table `students`
--
INSERT IGNORE INTO `students` (`name`, `email`, `password`, `learning_style_id`, `points`, `linked_parent_id`) VALUES
('Charlie Brown', 'charlie.brown@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', 2, 100, (SELECT id FROM parents WHERE email = 'david.lee@example.com')),
('Diana Prince', 'diana.prince@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', 1, 300, (SELECT id FROM parents WHERE email = 'david.lee@example.com')),
('Eve Adams', 'eve.adams@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', 3, 50, (SELECT id FROM parents WHERE email = 'parent@example.com')), -- Linked to existing parent
('Frank White', 'frank.white@example.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', 4, 150, NULL), -- No parent linked yet
('Ram', 'ram@gmail.com', '$2y$10$Qj28Z.V71.zW5kE1CjD1p.dF2.o.S3c2.x3x.S5Q.j7o.S0c2.x3x', 1, 200, (SELECT id FROM parents WHERE email = 'parent@example.com'));

--
-- Dumping additional data for table `parent_student_link`
--
INSERT INTO `parent_student_link` (`parent_id`, `student_id`, `status`, `request_date`, `link_code`) VALUES
((SELECT id FROM parents WHERE email = 'david.lee@example.com'), (SELECT id FROM students WHERE email = 'charlie.brown@example.com'), 'approved', '2025-12-19 10:00:00', 'DL-CB-123'),
((SELECT id FROM parents WHERE email = 'david.lee@example.com'), (SELECT id FROM students WHERE email = 'diana.prince@example.com'), 'pending', '2025-12-19 10:05:00', 'DL-DP-456'),
((SELECT id FROM parents WHERE email = 'sarah.kim@example.com'), (SELECT id FROM students WHERE email = 'frank.white@example.com'), 'pending', '2025-12-19 10:10:00', 'SK-FW-789'),
((SELECT id FROM parents WHERE email = 'parent@example.com'), (SELECT id FROM students WHERE email = 'eve.adams@example.com'), 'approved', '2025-12-19 10:15:00', 'JD-EA-101'),
((SELECT id FROM parents WHERE email = 'parent@example.com'), (SELECT id FROM students WHERE email = 'ram@gmail.com'), 'approved', '2025-12-21 08:00:00', 'JD-RAM-001');

--
-- Dumping additional data for table `admin_activity_log`
--
INSERT INTO `admin_activity_log` (`admin_id`, `action_type`, `target_entity`, `target_id`, `description`, `ip_address`, `action_time`) VALUES
((SELECT id FROM admins WHERE username = 'manager'), 'login', 'admin', (SELECT id FROM admins WHERE username = 'manager'), 'Manager logged in', '192.168.1.50', '2025-12-20 09:00:00'),
((SELECT id FROM admins WHERE username = 'admin'), 'update', 'student', (SELECT id FROM students WHERE email = 'charlie.brown@example.com'), 'Updated Charlie Brown''s points', '127.0.0.1', '2025-12-20 11:30:00'),
((SELECT id FROM admins WHERE username = 'manager'), 'create', 'news', NULL, 'Created new news article about AI tools', '192.168.1.50', '2025-12-21 14:00:00');

--
-- Dumping additional data for table `admin_notifications`
--
INSERT INTO `admin_notifications` (`admin_id`, `recipient_type`, `parent_recipient_id`, `subject`, `message`, `is_read`, `created_at`, `notification_type`) VALUES
((SELECT id FROM admins WHERE username = 'admin'), 'parent', (SELECT id FROM parents WHERE email = 'sarah.kim@example.com'), 'New Parent Registration', 'Sarah Kim (sarah.kim@example.com) has registered and is awaiting approval.', FALSE, '2025-12-19 12:00:00', 'new_registration'),
((SELECT id FROM admins WHERE username = 'manager'), 'student', (SELECT id FROM students WHERE email = 'diana.prince@example.com'), 'New Study Plan Generated', 'A new study plan has been generated for Diana Prince.', FALSE, '2025-12-20 10:00:00', 'system_alert');

--
-- Dumping additional data for table `parent_notifications`
--
INSERT INTO `parent_notifications` (`parent_id`, `message`, `is_read`, `notification_type`, `related_student_id`) VALUES
((SELECT id FROM parents WHERE email = 'david.lee@example.com'), 'Charlie Brown completed 90% of his study plan today.', FALSE, 'progress_update', (SELECT id FROM students WHERE email = 'charlie.brown@example.com')),
((SELECT id FROM parents WHERE email = 'david.lee@example.com'), 'Diana Prince has a new recommended exam: UPSC Civil Services.', TRUE, 'recommendation', (SELECT id FROM students WHERE email = 'diana.prince@example.com')),
((SELECT id FROM parents WHERE email = 'parent@example.com'), 'Eve Adams started a new focus session.', FALSE, 'focus_session', (SELECT id FROM students WHERE email = 'eve.adams@example.com'));

--
-- Dumping additional data for table `focus_sessions`
--
INSERT INTO `focus_sessions` (`student_id`, `start_time`, `end_time`, `duration_minutes`, `distractions_logged`) VALUES
((SELECT id FROM students WHERE email = 'charlie.brown@example.com'), '2025-12-20 14:00:00', '2025-12-20 14:45:00', 45, 0),
((SELECT id FROM students WHERE email = 'diana.prince@example.com'), '2025-12-20 15:00:00', '2025-12-20 16:00:00', 60, 2),
((SELECT id FROM students WHERE email = 'eve.adams@example.com'), '2025-12-21 09:00:00', '2025-12-21 09:30:00', 30, 1),
((SELECT id FROM students WHERE email = 'ram@gmail.com'), '2025-12-21 10:00:00', '2025-12-21 10:40:00', 40, 0);

--
-- Dumping additional data for table `daily_insights`
--
INSERT INTO `daily_insights` (`student_id`, `insight_date`, `total_study_minutes`, `tasks_completed`, `tasks_missed`, `focus_score`, `distraction_score`) VALUES
((SELECT id FROM students WHERE email = 'charlie.brown@example.com'), '2025-12-20', 120, 3, 0, 0.85, 0.15),
((SELECT id FROM students WHERE email = 'diana.prince@example.com'), '2025-12-20', 90, 2, 1, 0.70, 0.30),
((SELECT id FROM students WHERE email = 'eve.adams@example.com'), '2025-12-21', 60, 1, 0, 0.90, 0.10),
((SELECT id FROM students WHERE email = 'ram@gmail.com'), '2025-12-21', 100, 2, 0, 0.95, 0.05);

--
-- Dumping additional data for table `study_plans`
--
INSERT INTO `study_plans` (`student_id`, `title`, `description`, `start_date`, `end_date`, `due_date`, `status`, `planned_hours`, `completed_hours`, `focus_score`) VALUES
((SELECT id FROM students WHERE email = 'charlie.brown@example.com'), 'Chemistry Fundamentals', 'Review chapters 1-5 and practice problems.', '2025-12-22', '2026-01-05', '2026-01-05', 'Pending', 20, 0, 0.00),
((SELECT id FROM students WHERE email = 'diana.prince@example.com'), 'Advanced Physics Concepts', 'Deep dive into quantum mechanics and relativity.', '2025-12-20', '2026-01-10', '2026-01-10', 'Pending', 30, 5, 0.00),
((SELECT id FROM students WHERE email = 'eve.adams@example.com'), 'Literature Analysis', 'Read and analyze classic novels.', '2025-12-21', '2026-01-15', '2026-01-15', 'Pending', 25, 0, 0.00),
((SELECT id FROM students WHERE email = 'ram@gmail.com'), 'Math Exam Preparation', 'Practice algebra and geometry problems.', '2025-12-22', '2026-01-01', '2026-01-01', 'Pending', 15, 0, 0.00);


SET FOREIGN_KEY_CHECKS=1;