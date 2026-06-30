<?php
require_once 'backend/php/config.php'; // For database connection

$json_data = file_get_contents('backend/ai_tools.json');
$tools = json_decode($json_data, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error decoding JSON: " . json_last_error_msg());
}

if (empty($tools)) {
    die("No tools found in ai_tools.json");
}

$conn = getDBConnection(); // Assuming this function exists in config.php and returns a PDO object

if (!$conn) {
    die("Database connection failed.");
}

$stmt = $conn->prepare("INSERT INTO ai_tools (name, description, url, category) VALUES (:name, :description, :url, :category) ON DUPLICATE KEY UPDATE description = VALUES(description), url = VALUES(url), category = VALUES(category)");

foreach ($tools as $tool) {
    try {
        $stmt->execute([
            ':name' => $tool['name'],
            ':description' => $tool['desc'],
            ':url' => $tool['url'],
            ':category' => $tool['category']
        ]);
        echo "Inserted/Updated AI tool: " . $tool['name'] . "\n";
    } catch (PDOException $e) {
        echo "Error inserting/updating " . $tool['name'] . ": " . $e->getMessage() . "\n";
    }
}

echo "AI tools population complete.\n";
$conn = null; // Close connection
?>
