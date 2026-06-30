<?php
// backend/php/parent-exam-data.php

require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.', 'data' => []];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit();
}

try {
    // Ensure parent is logged in
    if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
        $response['message'] = 'Authentication required.';
        http_response_code(401);
        echo json_encode($response);
        exit();
    }

    $parent_id = $_SESSION['user_id'];
    $student_id = $_SESSION['viewing_student_id'] ?? null;

    if (!$student_id) {
        $response['message'] = 'No student is currently being viewed.';
        $response['success'] = false;
        echo json_encode($response);
        exit();
    }

    $pdo = getDBConnection();

    // Fetch subscribed exams for the student
    $stmt_exams = $pdo->prepare("
        SELECT
            ses.id AS subscription_id,
            ses.preparation_status,
            ge.exam_name,
            ge.exam_date,
            ge.syllabus_guide,
            ge.recommended_websites,
            ge.recommended_ai_tools
        FROM student_exam_subscriptions ses
        JOIN government_exams ge ON ses.exam_id = ge.id
        WHERE ses.student_id = :student_id
        ORDER BY ge.exam_date ASC
    ");
    $stmt_exams->execute([':student_id' => $student_id]);
    $subscribed_exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);

    $response['success'] = true;
    $response['message'] = 'Student exam data fetched successfully.';
    $response['data']['exams'] = $subscribed_exams;
    http_response_code(200);

} catch (PDOException $e) {
    $response['message'] = 'Database Error: ' . $e->getMessage();
    http_response_code(500);
    error_log("Parent Exam Data PDO Error: " . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    http_response_code(500);
    error_log("Parent Exam Data General Error: " . $e->getMessage());
}

echo json_encode($response);
?>
