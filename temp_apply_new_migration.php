<?php
require_once 'backend/php/config.php';

$migration_file = 'database/migrations/022_add_habits_completed_count_to_student_activity.sql';

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    $sql = file_get_contents($migration_file);

    if ($sql === false) {
        throw new Exception("Could not read migration file: " . $migration_file);
    }

    $pdo->exec($sql);
    $pdo->commit();
    echo "Migration " . basename($migration_file) . " applied successfully.\n";
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Check if the error is due to column already existing (idempotency for ADD COLUMN)
    if (strpos($e->getMessage(), "Duplicate column name 'description'") !== false) {
        echo "Migration " . basename($migration_file) . " already applied (column 'description' exists).\n";
    } else {
        echo "Error applying migration " . basename($migration_file) . ": " . $e->getMessage() . "\n";
    }
    exit(1); // Indicate an error
} catch (Exception $e) {
    echo "An unexpected error occurred: " . $e->getMessage() . "\n";
    exit(1); // Indicate an error
}
?>
