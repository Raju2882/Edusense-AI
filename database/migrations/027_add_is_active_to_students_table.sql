-- Migration: 027_add_is_active_to_students_table.sql
-- Add is_active column to the students table for soft deletion/deactivation.
ALTER TABLE `students`
ADD COLUMN `is_active` BOOLEAN DEFAULT TRUE;

-- Set existing students to active by default
UPDATE `students`
SET `is_active` = TRUE;
