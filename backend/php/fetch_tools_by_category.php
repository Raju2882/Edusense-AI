<?php
header('Content-Type: application/json');

// Include database config and functions if needed for future database integration
// require_once 'config.php';
// require_once 'functions.php';

$type = isset($_GET['type']) ? $_GET['type'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : 'all';

$filePath = '';
if ($type === 'ai_tools') {
    $filePath = __DIR__ . '/../ai_tools.json';
} elseif ($type === 'websites') {
    $filePath = __DIR__ . '/../websites.json';
} else {
    echo json_encode(['error' => 'Invalid type specified.']);
    exit;
}

if (!file_exists($filePath)) {
    echo json_encode(['error' => 'Data file not found.']);
    exit;
}

$jsonData = file_get_contents($filePath);
$tools = json_decode($jsonData, true);

if ($tools === null) {
    echo json_encode(['error' => 'Error decoding JSON data.']);
    exit;
}

$filteredTools = [];
if ($category === 'all') {
    $filteredTools = $tools;
} else {
    foreach ($tools as $tool) {
        // Simple case-insensitive comparison for category
        if (isset($tool['category']) && strtolower($tool['category']) === strtolower($category)) {
            $filteredTools[] = $tool;
        }
    }
}

echo json_encode($filteredTools);
?>