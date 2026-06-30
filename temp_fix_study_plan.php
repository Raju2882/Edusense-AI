<?php
require_once 'backend/php/config.php';

echo "<h1>Attempting to fix the study_plans table...</h1>";

try {
    $pdo = getDBConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $migration_file = 'database/migrations/020_fix_study_plan_columns.sql';

    if (file_exists($migration_file)) {
        echo "<p>Running migration: <strong>{$migration_file}</strong>...</p>";
        $sql = file_get_contents($migration_file);
        $pdo->exec($sql);
        echo "<p style='color:green;'>Successfully executed {$migration_file}. The 'study_plans' table should now be fixed.</p>";
    } else {
        echo "<p style='color:red;'>Migration file not found: {$migration_file}.</p>";
    }

    echo "<h2>Database fix complete!</h2>";
    echo "<p>You can now try accessing the <a href='my_study_plan.php'>My Study Plan</a> page again. You can also safely delete this file (temp_fix_study_plan.php).</p>";

} catch (PDOException $e) {
    echo "<h2 style='color:red;'>An error occurred:</h2>";
    echo "<pre>This might mean the columns already exist or there's another issue. Error: " . $e->getMessage() . "</pre>";
    die();
}
?>