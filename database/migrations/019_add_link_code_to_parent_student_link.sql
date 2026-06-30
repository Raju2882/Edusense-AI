-- Migration: Add link_code to parent_student_link table
--
-- This migration adds the `link_code` column to the `parent_student_link` table.
-- The `link_code` is a unique string used to identify and approve link requests.
--

ALTER TABLE `parent_student_link`
ADD COLUMN `link_code` VARCHAR(255) UNIQUE NOT NULL AFTER `approval_date`;
