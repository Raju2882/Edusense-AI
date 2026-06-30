-- Migration: 030_add_productivity_score_to_focus_sessions.sql
-- Add productivity_score column to the focus_sessions table.
ALTER TABLE `focus_sessions`
ADD COLUMN `productivity_score` DECIMAL(5, 2) DEFAULT 0.00;
