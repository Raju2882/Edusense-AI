-- database/migrations/013_refactor_government_exams_recommendations.sql

-- Remove the old text columns for recommendations
ALTER TABLE `government_exams`
DROP COLUMN `recommended_websites`,
DROP COLUMN `recommended_ai_tools`;
