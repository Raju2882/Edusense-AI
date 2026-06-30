-- Migration: 028_add_is_active_to_parents_table.sql
-- Add is_active column to the parents table for soft deletion/deactivation.
ALTER TABLE `parents`
ADD COLUMN `is_active` BOOLEAN DEFAULT TRUE;

-- Set existing parents to active by default
UPDATE `parents`
SET `is_active` = TRUE;
