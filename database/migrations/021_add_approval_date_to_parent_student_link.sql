-- Migration: Add approval_date to parent_student_link table

ALTER TABLE `parent_student_link`
ADD COLUMN `approval_date` TIMESTAMP NULL DEFAULT NULL AFTER `status`;