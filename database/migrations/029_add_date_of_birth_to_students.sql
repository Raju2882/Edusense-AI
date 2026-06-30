-- database/migrations/029_add_date_of_birth_to_students.sql

-- Add the 'date_of_birth' column to the 'students' table if it does not already exist.
ALTER TABLE `students`
ADD COLUMN `date_of_birth` DATE NULL AFTER `email`;
