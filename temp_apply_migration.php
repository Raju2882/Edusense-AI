<?php
require_once 'backend/php/config.php';

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    // SQL from 024_add_daily_task_activity_to_daily_insights.sql
    $sql = "
    ALTER TABLE `daily_insights`
    ADD COLUMN `tasks_marked_completed_daily` INT DEFAULT 0 AFTER `tasks_missed`,
    ADD COLUMN `tasks_marked_uncompleted_daily` INT DEFAULT 0 AFTER `tasks_marked_completed_daily`;
    ";

    $pdo->exec($sql);
    $pdo->commit();
    echo "Migration 024 applied successfully.\n";
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Check if the error is due to columns already existing
    if (strpos($e->getMessage(), "Duplicate column name 'tasks_marked_completed_daily'") !== false ||
        strpos($e->getMessage(), "Duplicate column name 'tasks_marked_uncompleted_daily'") !== false) {
        echo "Migration 024 already applied (columns exist).\n";
    } else {
        echo "Error applying migration 024: " . $e->getMessage() . "\n";
    }
    exit(1); // Indicate an error
} catch (Exception $e) {
    echo "An unexpected error occurred: " . $e->getMessage() . "\n";
    exit(1); // Indicate an error
}
?>
