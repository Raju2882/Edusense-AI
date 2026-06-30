<?php
require_once __DIR__ . '/config.php'; // For getDBConnection()

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();

    // Fetch all AI tools from the database
    $stmt = $pdo->query("SELECT id, name, description, url, category FROM ai_tools");
    $tools = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all distinct categories from the database
    $stmt = $pdo->query("SELECT DISTINCT category FROM ai_tools WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
    $allCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Determine requested category
    $requestedCategory = $_GET['category'] ?? 'all';

    $responseTools = [];
    if ($requestedCategory === 'all') {
        $responseTools = $tools;
    } else {
        // Filter tools by the requested category
        foreach ($tools as $tool) {
            if (isset($tool['category']) && $tool['category'] === $requestedCategory) {
                $responseTools[] = $tool;
            }
        }
    }

    echo json_encode([
        'categories' => $allCategories,
        'tools' => $responseTools
    ]);

} catch (PDOException $e) {
    error_log("Database error in fetch_categorized_tools.php: " . $e->getMessage());
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    error_log("General error in fetch_categorized_tools.php: " . $e->getMessage());
    echo json_encode(['error' => 'An unexpected error occurred: ' . $e->getMessage()]);
    exit;
}