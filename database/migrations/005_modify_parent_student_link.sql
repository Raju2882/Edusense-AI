-- Migration to modify parent_student_link table

-- To avoid issues with existing foreign keys, we'll create a new table and move data.
-- This is a safer approach than altering a complex set of constraints.

-- 1. Rename the existing table to back it up.
RENAME TABLE `parent_student_link` TO `_parent_student_link_old`;

-- 2. Create the new, improved parent_student_link table.
CREATE TABLE `parent_student_link` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `status` ENUM('pending', 'linked', 'rejected') NOT NULL DEFAULT 'pending',
  `requester_type` ENUM('parent', 'student') NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_link` (`parent_id`, `student_id`),
  FOREIGN KEY (`parent_id`) REFERENCES `parents`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
);

-- 3. If there was any data in the old table, migrate it.
-- We assume existing links are already 'linked' and were initiated by a 'parent'.
INSERT INTO `parent_student_link` (parent_id, student_id, status, requester_type, created_at)
SELECT parent_id, student_id, 'linked', 'parent', created_at FROM `_parent_student_link_old`
ON DUPLICATE KEY UPDATE
status='linked', requester_type='parent';

-- 4. Drop the old backup table.
DROP TABLE `_parent_student_link_old`;

-- 5. Also, remove the deprecated `linked_parent_id` from the `students` table to avoid confusion.
-- We will rely entirely on the new `parent_student_link` table.
ALTER TABLE `students` DROP FOREIGN KEY `students_ibfk_1`;
ALTER TABLE `students` DROP COLUMN `linked_parent_id`;

