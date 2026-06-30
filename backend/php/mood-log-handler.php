<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Student not logged in.']);
    exit;
}

$student_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$mood = $data['mood'] ?? null;

if (empty($mood)) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Mood not provided.']);
    exit;
}

// Basic validation for mood value
$allowed_moods = ['low', 'medium', 'high'];
if (!in_array($mood, $allowed_moods)) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid mood value. Mood must be one of: low, medium, high.']);
    exit;
}

$log_date = date('Y-m-d');

try {
    $pdo = getDBConnection();

    // Insert or update the mood for the current day.
    // The UNIQUE constraint on (student_id, log_date) is crucial here.
    $stmt = $pdo->prepare(
        "INSERT INTO student_mood_logs (student_id, mood, log_date) 
         VALUES (?, ?, ?) 
         ON DUPLICATE KEY UPDATE mood = VALUES(mood)"
    );
    
    $stmt->execute([$student_id, $mood, $log_date]);

    // Log the activity
    logStudentActivity(
        $student_id,
        'mood_logged',
        ['mood' => $mood, 'log_date' => $log_date]
    );

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Mood logged successfully.']);

} catch (PDOException $e) {
    error_log("Mood log error: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>
