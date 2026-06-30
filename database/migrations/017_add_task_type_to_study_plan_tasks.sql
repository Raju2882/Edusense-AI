ALTER TABLE `study_plan_tasks`
ADD COLUMN `task_type` ENUM('reading', 'watching', 'practice', 'review', 'other') DEFAULT 'other' 
COMMENT 'The type of activity associated with the task, used for learning style analysis.';
