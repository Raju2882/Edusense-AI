-- This SQL script needs to be run manually on your 'edusense_ai' database.
-- It adds two new columns to the 'daily_insights' table which are required by the application.

-- To run this script:
-- 1. Open your MySQL client (e.g., phpMyAdmin, MySQL Workbench, or command line).
-- 2. Select the 'edusense_ai' database.
-- 3. Execute the following SQL statements:

ALTER TABLE `daily_insights`
ADD COLUMN `tasks_marked_completed_daily` INT DEFAULT 0 AFTER `tasks_missed`;

ALTER TABLE `daily_insights`
ADD COLUMN `tasks_marked_uncompleted_daily` INT DEFAULT 0 AFTER `tasks_marked_completed_daily`;

-- After running, the error "Unknown column 'tasks_marked_completed_daily'" should be resolved.
