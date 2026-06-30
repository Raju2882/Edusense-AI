<?php
require_once 'backend/php/config.php';

// Set appropriate headers for plain text output in the browser
header('Content-Type: text/plain');

$migration_file_path = 'database/migrations/033_create_government_exams_table.sql';

echo "Attempting to apply migration: " . basename($migration_file_path) . "\n";
echo "--------------------------------------------------------\n";

try {
    $pdo = getDBConnection();

    if (!file_exists($migration_file_path)) {
        throw new Exception("Migration file not found at: " . $migration_file_path);
    }

    $sql = file_get_contents($migration_file_path);

    if ($sql === false) {
        throw new Exception("ERROR: Could not read migration file.");
    }

    $pdo->exec($sql);
    echo "SUCCESS: Migration " . basename($migration_file_path) . " applied successfully.\n";
    echo "Table 'government_exams' created or already exists.\n";
} catch (PDOException $e) {
    echo "ERROR: Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>