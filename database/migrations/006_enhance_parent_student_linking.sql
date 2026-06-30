-- Migration: Enhance Parent-Student Linking and Add Exam Subscriptions
--
-- This migration introduces two major changes:
-- 1. It adds a 'status' and 'request_date' column to the `parent_student_link` table
--    to manage the linking request lifecycle (pending, approved, rejected).
-- 2. It creates a new `student_exam_subscriptions` table to track which
--    government exams students are subscribed to.
--

-- --------------------------------------------------------

--
-- Modify `parent_student_link` to include status and request date
--
ALTER TABLE `parent_student_link`
ADD COLUMN `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending' AFTER `student_id`,
ADD COLUMN `request_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `status`;

-- --------------------------------------------------------

--
-- Table structure for table `student_exam_subscriptions`
--
-- Links students to the government exams they are preparing for.
--
CREATE TABLE `student_exam_subscriptions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `exam_id` INT NOT NULL,
  `subscribed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('subscribed', 'unsubscribed') DEFAULT 'subscribed',
  `preparation_status` VARCHAR(255) DEFAULT 'Not Started', -- e.g., 'Not Started', 'In Progress', 'Completed'
  UNIQUE (`student_id`, `exam_id`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`exam_id`) REFERENCES `government_exams`(`id`) ON DELETE CASCADE
);

-- --------------------------------------------------------
