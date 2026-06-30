-- database/migrations/027_add_notified_parent_to_parent_student_link.sql

-- Add the notified_parent column to the parent_student_link table
ALTER TABLE `parent_student_link`
ADD COLUMN `notified_parent` BOOLEAN DEFAULT TRUE;
