<?php
require_once 'backend/php/config.php';

// Set appropriate headers for plain text output in the browser
header('Content-Type: text/plain');

echo "Attempting to fix the 'government_exams' table...\n";
echo "--------------------------------------------------------\n";

try {
    $pdo = getDBConnection();

    // Check if the 'exam_name' column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM `government_exams` LIKE 'exam_name'");
    
    if ($stmt->rowCount() > 0) {
        echo "SUCCESS: The 'exam_name' column already exists in the 'government_exams' table. No changes needed.\n";
    } else {
        echo "INFO: The 'exam_name' column does not exist. Attempting to add it...\n";
        
        // Add the column. We'll add it after the 'id' column.
        $alter_sql = "ALTER TABLE `government_exams` ADD COLUMN `exam_name` VARCHAR(255) NOT NULL AFTER `id`";
        
        $pdo->exec($alter_sql);
        
        echo "SUCCESS: The 'exam_name' column has been added to the 'government_exams' table.\n";
    }

    echo "--------------------------------------------------------\n";
    echo "The table schema should now be correct. Please try using the 'Manage Government Exams' feature again.\n";
    echo "You can safely delete this file (temp_fix_government_exams_table.php) now.\n";

} catch (PDOException $e) {
    echo "ERROR: Database error: " . $e->getMessage() . "\n";
    echo "Please check your database configuration and table structure.\n";
}
?>