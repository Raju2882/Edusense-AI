-- 019_add_fields_to_study_plans.sql
-- Adds new columns to the study_plans table for the "My Study Plan" feature.

ALTER TABLE `study_plans`
ADD COLUMN `exam_type` VARCHAR(50) NULL AFTER `student_id`,
ADD COLUMN `exam_name` VARCHAR(255) NULL AFTER `exam_type`,
ADD COLUMN `exam_date` DATE NULL AFTER `exam_name`,
ADD COLUMN `daily_study_hours` INT NULL AFTER `exam_date`,
ADD COLUMN `syllabus_path` VARCHAR(255) NULL AFTER `daily_study_hours`,
ADD COLUMN `due_date` DATE NULL AFTER `syllabus_path`;