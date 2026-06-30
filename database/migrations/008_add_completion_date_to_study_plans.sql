-- Migration: 008_add_completion_date_to_study_plans.sql
-- Description: Adds a new column 'completion_date' to the 'study_plans' table.

ALTER TABLE `study_plans`
ADD COLUMN `completion_date` DATE DEFAULT NULL AFTER `status`;
