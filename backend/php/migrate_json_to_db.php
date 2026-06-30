<?php
require_once 'config.php';

echo "Starting JSON to Database Migration...\n";

try {
    $pdo = getDBConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // --- Migrate AI Tools ---
    echo "\nMigrating AI Tools...\n";
    $aiToolsJson = file_get_contents('../../backend/ai_tools.json');
    if ($aiToolsJson === false) {
        throw new Exception("Could not read ai_tools.json");
    }
    $aiTools = json_decode($aiToolsJson, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Error decoding ai_tools.json: " . json_last_error_msg());
    }

    $aiToolsCount = 0;
    foreach ($aiTools as $tool) {
        $stmt = $pdo->prepare(
            "INSERT INTO ai_tools (name, description, url, category) 
             VALUES (:name, :description, :url, :category)
             ON DUPLICATE KEY UPDATE 
             description = VALUES(description), url = VALUES(url), category = VALUES(category), updated_at = CURRENT_TIMESTAMP"
        );
        $stmt->execute([
            ':name' => $tool['name'],
            ':description' => $tool['desc'] ?? null, // Use 'desc' from JSON
            ':url' => $tool['url'],
            ':category' => $tool['category'] ?? null
        ]);
        $aiToolsCount++;
        echo "  - Processed AI Tool: " . $tool['name'] . "\n";
    }
    echo "Successfully migrated {$aiToolsCount} AI Tools.\n";

    // --- Migrate Websites ---
    echo "\nMigrating Websites...\n";
    $websitesJson = file_get_contents('../../backend/websites.json');
    if ($websitesJson === false) {
        throw new Exception("Could not read websites.json");
    }
    $websites = json_decode($websitesJson, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Error decoding websites.json: " . json_last_error_msg());
    }

    $websitesCount = 0;
    foreach ($websites as $website) {
        $stmt = $pdo->prepare(
            "INSERT INTO websites (name, description, url, category) 
             VALUES (:name, :description, :url, :category)
             ON DUPLICATE KEY UPDATE 
             description = VALUES(description), url = VALUES(url), category = VALUES(category), updated_at = CURRENT_TIMESTAMP"
        );
        $stmt->execute([
            ':name' => $website['name'],
            ':description' => $website['desc'] ?? null, // Use 'desc' from JSON
            ':url' => $website['url'],
            ':category' => $website['category'] ?? null
        ]);
        $websitesCount++;
        echo "  - Processed Website: " . $website['name'] . "\n";
    }
    echo "Successfully migrated {$websitesCount} Websites.\n";

    echo "\nMigration complete!\n";

} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
