<?php
require_once 'config.php'; // For getDBConnection()

// This script is intended to be run manually or via a cron job, not directly exposed to users.
// No session or user authentication required for this specific classification task.

// Function to execute a Python script and capture its output
function executePythonScript($scriptPath, $args = []) {
    $command = escapeshellcmd("python " . $scriptPath . " " . implode(" ", array_map('escapeshellarg', $args)));
    $output = shell_exec($command);
    return trim($output);
}

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction(); // Start transaction for atomicity

    $pythonScriptPath = __DIR__ . '/../python/ai_classifier.py'; // Path to the Python classifier

    // --- Classify AI Tools ---
    echo "Classifying AI Tools...\n";
    $stmtAiTools = $pdo->query("SELECT id, description, category FROM ai_tools WHERE category IS NULL OR category = 'General'");
    while ($tool = $stmtAiTools->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($tool['description'])) {
            $predictedCategory = executePythonScript($pythonScriptPath, ['ai_tools', $tool['description']]);
            // Ensure the category is not an error message from Python script
            if (strpos($predictedCategory, '{') !== 0) { // Check if it's not a JSON error
                $updateStmt = $pdo->prepare("UPDATE ai_tools SET category = ? WHERE id = ?");
                $updateStmt->execute([$predictedCategory, $tool['id']]);
                echo "Updated AI Tool '{$tool['id']}' to category: {$predictedCategory}\n";
            } else {
                echo "Error classifying AI Tool '{$tool['id']}': " . $predictedCategory . "\n";
            }
        } else {
            echo "AI Tool '{$tool['id']}' has no description. Skipping classification.\n";
            // Optionally, set to 'Uncategorized' explicitly or 'General'
            $updateStmt = $pdo->prepare("UPDATE ai_tools SET category = 'Uncategorized' WHERE id = ?");
            $updateStmt->execute([$tool['id']]);
        }
    }

    // --- Classify Websites ---
    echo "\nClassifying Websites...\n";
    $stmtWebsites = $pdo->query("SELECT id, description, category FROM websites WHERE category IS NULL OR category = 'General'");
    while ($website = $stmtWebsites->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($website['description'])) {
            $predictedCategory = executePythonScript($pythonScriptPath, ['websites', $website['description']]);
            // Ensure the category is not an error message from Python script
            if (strpos($predictedCategory, '{') !== 0) { // Check if it's not a JSON error
                $updateStmt = $pdo->prepare("UPDATE websites SET category = ? WHERE id = ?");
                $updateStmt->execute([$predictedCategory, $website['id']]);
                echo "Updated Website '{$website['id']}' to category: {$predictedCategory}\n";
            } else {
                echo "Error classifying Website '{$website['id']}': " . $predictedCategory . "\n";
            }
        } else {
            echo "Website '{$website['id']}' has no description. Skipping classification.\n";
            // Optionally, set to 'Uncategorized' explicitly or 'General'
            $updateStmt = $pdo->prepare("UPDATE websites SET category = 'Uncategorized' WHERE id = ?");
            $updateStmt->execute([$website['id']]);
        }
    }

    $pdo->commit(); // Commit all changes if successful
    echo "\nClassification process completed successfully.\n";

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // Rollback on error
    }
    error_log("Database error during classification: " . $e->getMessage());
    echo "An error occurred: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    error_log("General error during classification: " . $e->getMessage());
    echo "An unexpected error occurred: " . $e->getMessage() . "\n";
}

?>
