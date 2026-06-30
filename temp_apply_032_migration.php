<?php
require_once 'backend/php/config.php';

// Set appropriate headers for plain text output in the browser
header('Content-Type: text/plain');

$migration_file_path = 'database/migrations/032_create_student_generated_study_plans_table.sql';

echo "Attempting to apply migration: " . basename($migration_file_path) . "\n";
echo "--------------------------------------------------------\n";

try {
    $pdo = getDBConnection();

    $sql = file_get_contents($migration_file_path);

    if ($sql === false) {
        throw new Exception("ERROR: Could not read migration file: " . $migration_file_path);
    }

    $pdo->exec($sql);
    echo "SUCCESS: Migration " . basename($migration_file_path) . " applied successfully.\n";
} catch (PDOException $e) {
    // Check if the error is due to table already existing (idempotency for CREATE TABLE)
    if (strpos($e->getMessage(), "Table '" . DB_NAME . ".student_generated_study_plans' already exists") !== false) {
        echo "WARNING: Migration " . basename($migration_file_path) . " already applied (table 'student_generated_study_plans' exists).\n";
    } else {
        echo "ERROR: Database error applying migration " . basename($migration_file_path) . ": " . $e->getMessage() . "\n";
    }
    exit(1); // Indicate an error
} catch (Exception $e) {
    echo "ERROR: An unexpected error occurred: " . $e->getMessage() . "\n";
    exit(1); // Indicate an error
}

echo "--------------------------------------------------------\n";
echo "You can now safely remove this `temp_apply_032_migration.php` file from your server.\n";

?>