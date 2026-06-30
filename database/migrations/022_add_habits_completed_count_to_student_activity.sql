-- Migration: 022_add_habits_completed_count_to_student_activity.sql
-- Add habits_completed_count column to student_activity table

ALTER TABLE student_activity
ADD COLUMN habits_completed_count INT DEFAULT 0;
