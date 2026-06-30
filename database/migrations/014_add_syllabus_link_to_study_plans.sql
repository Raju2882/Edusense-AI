-- database/migrations/014_add_syllabus_link_to_study_plans.sql

ALTER TABLE `study_plans`
ADD COLUMN `syllabus_id` INT DEFAULT NULL,
ADD FOREIGN KEY (`syllabus_id`) REFERENCES `student_syllabuses`(`id`) ON DELETE SET NULL;

-- If `student_syllabuses` eventually has a `topics` table, you might add:
-- ALTER TABLE `study_plans`
-- ADD COLUMN `syllabus_topic_id` INT DEFAULT NULL,
-- ADD FOREIGN KEY (`syllabus_topic_id`) REFERENCES `syllabus_topics`(`id`) ON DELETE SET NULL;
