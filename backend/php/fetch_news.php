<?php
header('Content-Type: application/json');

// !!! IMPORTANT: Replace 'YOUR_GNEWS_API_KEY' with your actual GNews API key !!!
// You can get a free developer API key from https://gnews.io/
define('GNEWS_API_KEY', '325a0917d1b8e79cdaee006346d2f5c0');
define('GNEWS_SEARCH_ENDPOINT', 'https://gnews.io/api/v4/search');
define('GNEWS_TOP_HEADLINES_ENDPOINT', 'https://gnews.io/api/v4/top-headlines');

$response = [
    'success' => false,
    'message' => 'An unknown error occurred.',
    'articles' => []
];

if (empty(GNEWS_API_KEY) || GNEWS_API_KEY === 'YOUR_GNEWS_API_KEY') {
    $response['message'] = 'GNEWS_API_KEY is not set. Please add your key from gnews.io.';
    echo json_encode($response);
    exit;
}

$category = $_GET['category'] ?? 'general';
$searchQuery = $_GET['search_query'] ?? '';
$language = 'en'; // English news
$pageSize = 30;

$queryParams = [
    'lang' => $language,
    'max' => $pageSize,
    'apikey' => GNEWS_API_KEY,
];

$url = GNEWS_TOP_HEADLINES_ENDPOINT;

// GNews has fixed topics. We map our categories to them.
// 'Education' and 'Jobs' are not topics, so we'll use search for them.
$gnewsTopics = ['general', 'world', 'nation', 'business', 'technology', 'entertainment', 'sports', 'science', 'health'];

if (!empty($searchQuery)) {
    $url = GNEWS_SEARCH_ENDPOINT;
    $queryParams['q'] = urlencode($searchQuery);
} else {
    if (in_array($category, $gnewsTopics)) {
        $queryParams['topic'] = $category;
    } elseif ($category === 'education') {
        $url = GNEWS_SEARCH_ENDPOINT;
        $queryParams['q'] = 'education OR students OR exams';
    } elseif ($category === 'jobs') {
        $url = GNEWS_SEARCH_ENDPOINT;
        $queryParams['q'] = '"government jobs" OR recruitment OR hiring OR UPSC OR SSC';
    } else {
        // Fallback for any other case
        $queryParams['topic'] = 'general';
    }
}

$fullUrl = $url . '?' . http_build_query($queryParams);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $fullUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'EduSynch News Fetcher/1.0');
$apiResponse = curl_exec($ch);

if (curl_errno($ch)) {
    $response['message'] = 'cURL Error: ' . curl_error($ch);
    curl_close($ch);
    echo json_encode($response);
    exit;
}

curl_close($ch);

$data = json_decode($apiResponse, true);

if ($data && isset($data['articles'])) {
    $response['success'] = true;
    $response['message'] = 'News fetched successfully.';
    $articles = [];
    foreach ($data['articles'] as $article) {
        // GNews provides 'image' field. Let's map it to 'urlToImage' for frontend compatibility
        if (empty($article['title']) || empty($article['url'])) {
            continue;
        }
        
        $articles[] = [
            'title' => $article['title'],
            'description' => $article['description'],
            'url' => $article['url'],
            'urlToImage' => $article['image'], // Map image to urlToImage
            'publishedAt' => $article['publishedAt'],
            'source' => $article['source']['name'] ?? 'Unknown Source'
        ];
    }
    $response['articles'] = $articles;
} elseif ($data && isset($data['errors'])) {
    $response['message'] = 'API Error: ' . implode(', ', $data['errors']);
} else {
    $response['message'] = 'Failed to fetch news or invalid API response.';
}

echo json_encode($response);
?>