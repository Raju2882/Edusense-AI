<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

echo "Attempting to apply migration 028_add_is_active_to_parents_table.sql...\n";

try {
    $pdo = getDBConnection();
    $migration_file = 'database/migrations/028_add_is_active_to_parents_table.sql';

    if (!file_exists($migration_file)) {
        throw new Exception("Migration file not found: " . $migration_file);
    }

    $sql = file_get_contents($migration_file);

    // Check if the column already exists to prevent errors on re-run
    $stmt = $pdo->query("SHOW COLUMNS FROM `parents` LIKE 'is_active'");
    if ($stmt->rowCount() > 0) {
        echo "Column 'is_active' already exists in 'parents' table. Skipping ALTER TABLE.\n";
        // Just run the UPDATE statement if it exists and the column was added in an earlier run.
        $update_sql = "UPDATE `parents` SET `is_active` = TRUE WHERE `is_active` IS NULL;";
        $pdo->exec($update_sql);
        echo "Existing parents updated to active (if not already set).\n";
    } else {
        $pdo->exec($sql);
        echo "Migration " . basename($migration_file) . " applied successfully.\n";
    }

} catch (Exception $e) {
    echo "Error applying migration " . basename($migration_file) . ": " . $e->getMessage() . "\n";
}
?>
