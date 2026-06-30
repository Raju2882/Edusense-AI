<?php
require_once 'backend/php/config.php';

try {
    $pdo = getDBConnection();
    
    $sql = "
    ALTER TABLE `daily_insights`
    ADD COLUMN `tasks_marked_completed_daily` INT DEFAULT 0 AFTER `tasks_missed`,
    ADD COLUMN `tasks_marked_uncompleted_daily` INT DEFAULT 0 AFTER `tasks_marked_completed_daily`;
    ";
    
    $pdo->exec($sql);
    echo "Migration for daily_insights table applied successfully.\n";
} catch (PDOException $e) {
    echo "Error applying migration: " . $e->getMessage() . "\n";
}
?>
