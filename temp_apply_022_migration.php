<?php
require_once 'backend/php/config.php';

// Set appropriate headers for plain text output in the browser
header('Content-Type: text/plain');

$migration_file_path = 'database/migrations/022_add_more_dummy_data.sql';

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
    echo "ERROR: Database error applying migration " . basename($migration_file_path) . ": " . $e->getMessage() . "\n";
    exit(1); // Indicate an error
} catch (Exception $e) {
    echo "ERROR: An unexpected error occurred: " . $e->getMessage() . "\n";
    exit(1); // Indicate an error
}

echo "--------------------------------------------------------\n";
echo "Migration application complete for 022_add_more_dummy_data.sql.\n";
echo "You can now safely remove this `temp_apply_022_migration.php` file.\n";

?>