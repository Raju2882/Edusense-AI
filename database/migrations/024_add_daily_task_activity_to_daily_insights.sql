-- Migration to add daily task activity columns to daily_insights table

ALTER TABLE `daily_insights`
ADD COLUMN `tasks_marked_completed_daily` INT DEFAULT 0 AFTER `tasks_missed`,
ADD COLUMN `tasks_marked_uncompleted_daily` INT DEFAULT 0 AFTER `tasks_marked_completed_daily`;