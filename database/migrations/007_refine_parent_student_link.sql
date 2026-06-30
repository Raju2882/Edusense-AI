-- Migration: Refine Parent-Student Link Table
--
-- This migration refines the `parent_student_link` table by:
-- 1. Adding an auto-incrementing primary key `id` for easier referencing.
-- 2. Adding an `updated_at` timestamp to track when a link status is changed.
--

-- --------------------------------------------------------

--
-- Step 1: Drop the existing primary key
--
-- Note: This might fail if there are foreign key constraints referencing the composite key.
-- Assuming no such complex constraints exist in this project.
ALTER TABLE `parent_student_link` DROP PRIMARY KEY;

-- --------------------------------------------------------

--
-- Step 2: Add the new `id` column and make it the primary key
--
ALTER TABLE `parent_student_link`
ADD COLUMN `id` INT AUTO_INCREMENT PRIMARY KEY FIRST;

-- --------------------------------------------------------

--
-- Step 3: Add a UNIQUE constraint to the parent_id and student_id pair
--
-- This ensures that a parent can only have one link request per student.
ALTER TABLE `parent_student_link`
ADD UNIQUE `unique_parent_student` (`parent_id`, `student_id`);

-- --------------------------------------------------------

--
-- Step 4: Add the `updated_at` column
--
ALTER TABLE `parent_student_link`
ADD COLUMN `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `request_date`;

-- --------------------------------------------------------
