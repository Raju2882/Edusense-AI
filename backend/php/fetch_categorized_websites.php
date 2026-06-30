<?php
require_once __DIR__ . '/config.php'; // For getDBConnection()

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();

    // Fetch all websites from the database
    $stmt = $pdo->query("SELECT id, name, description, url, category FROM websites");
    $websites = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all distinct categories from the database
    $stmt = $pdo->query("SELECT DISTINCT category FROM websites WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
    $allCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Determine requested category
    $requestedCategory = $_GET['category'] ?? 'all';

    $responseWebsites = [];
    if ($requestedCategory === 'all') {
        $responseWebsites = $websites;
    } else {
        // Filter websites by the requested category
        foreach ($websites as $website) {
            if (isset($website['category']) && $website['category'] === $requestedCategory) {
                $responseWebsites[] = $website;
            }
        }
    }

    echo json_encode([
        'categories' => $allCategories,
        'websites' => $responseWebsites
    ]);

} catch (PDOException $e) {
    error_log("Database error in fetch_categorized_websites.php: " . $e->getMessage());
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    error_log("General error in fetch_categorized_websites.php: " . $e->getMessage());
    echo json_encode(['error' => 'An unexpected error occurred: ' . $e->getMessage()]);
    exit;
}