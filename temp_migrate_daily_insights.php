<?php
require_once 'backend/php/config.php';
try {
    $pdo = getDBConnection();
    // Check if study_streak_count column exists
    $stmt = $pdo->query('SHOW COLUMNS FROM daily_insights LIKE \'study_streak_count\'');
    if ($stmt->rowCount() == 0) {
        $pdo->exec('ALTER TABLE daily_insights ADD COLUMN study_streak_count INT DEFAULT 0');
        echo 'Added study_streak_count to daily_insights table.\n';
    } else {
        echo 'study_streak_count column already exists.\n';
    }
    // Check if overall_productivity_score column exists
    $stmt = $pdo->query('SHOW COLUMNS FROM daily_insights LIKE \'overall_productivity_score\'');
    if ($stmt->rowCount() == 0) {
        $pdo->exec('ALTER TABLE daily_insights ADD COLUMN overall_productivity_score DECIMAL(5, 2) DEFAULT 0.00');
        echo 'Added overall_productivity_score to daily_insights table.\n';
    } else {
        echo 'overall_productivity_score column already exists.\n';
    }
} catch (PDOException $e) {
    error_log('Database error during schema migration: ' . $e->getMessage());
    echo 'Error: ' . $e->getMessage() . '\n';
    exit(1);
}
?>
