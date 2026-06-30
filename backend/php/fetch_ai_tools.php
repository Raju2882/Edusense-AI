<?php
header('Content-Type: application/json');
require_once 'config.php'; // Include your database configuration

$requestedCategory = $_GET['category'] ?? 'all';

$allTools = [];
$categories = [];

// Fetch all tools from the database
try {
    $sql = "SELECT id, name, description AS `desc`, url, category, logo FROM ai_tools";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $allTools[] = $row;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    $conn->close();
    exit;
}

$categorizedTools = [];
$allCategories = [];

foreach ($allTools as &$tool) { // Use & to modify the tool directly in the array
    $category = $tool['category'];

    // AI classification logic: If category is missing or 'Uncategorized', try to infer
    if (empty($category) || strtolower($category) === 'uncategorized') {
        $nameLower = strtolower($tool['name']);
        $descLower = strtolower($tool['desc']);

        if (str_contains($nameLower, 'code') || str_contains($descLower, 'coding') || str_contains($descLower, 'developer') || str_contains($descLower, 'programming')) {
            $category = 'Coding';
        } elseif (str_contains($nameLower, 'chat') || str_contains($nameLower, 'question') || str_contains($descLower, 'answer') || str_contains($descLower, 'chatbot')) {
            $category = 'Doubt Solving';
        } elseif (str_contains($nameLower, 'design') || str_contains($descLower, 'visuals') || str_contains($descLower, 'image') || str_contains($descLower, 'graphic')) {
            $category = 'Design';
        } elseif (str_contains($nameLower, 'research') || str_contains($descLower, 'papers') || str_contains($descLower, 'summarize findings') || str_contains($descLower, 'academic')) {
            $category = 'Research';
        } elseif (str_contains($nameLower, 'productivity') || str_contains($nameLower, 'notes') || str_contains($descLower, 'brainstorming') || str_contains($descLower, 'organize')) {
            $category = 'Productivity';
        } elseif (str_contains($nameLower, 'presentation') || str_contains($nameLower, 'slides') || str_contains($descLower, 'documents') || str_contains($descLower, 'reports')) {
            $category = 'Presentation';
        } elseif (str_contains($nameLower, 'learn') || str_contains($nameLower, 'language') || str_contains($descLower, 'learning') || str_contains($descLower, 'educate')) {
            $category = 'Learning';
        } else {
            $category = 'General'; // Default if no specific keyword matches
        }
        $tool['category'] = $category; // Update tool with inferred category
    }

    if (!in_array($category, $allCategories)) {
        $allCategories[] = $category;
    }
    $categorizedTools[$category][] = $tool;
}
unset($tool); // Break the reference with the last element

// Sort categories alphabetically
sort($allCategories);

$responseTools = [];
if ($requestedCategory === 'all') {
    foreach ($categorizedTools as $category => $toolList) {
        $responseTools = array_merge($responseTools, $toolList);
    }
} elseif (isset($categorizedTools[$requestedCategory])) {
    $responseTools = $categorizedTools[$requestedCategory];
}

// Add 'All Categories' to the beginning of the category list for frontend display
array_unshift($allCategories, 'all');

echo json_encode([
    'categories' => $allCategories,
    'tools' => $responseTools
]);

$conn->close();
?>