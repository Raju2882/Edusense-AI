<?php
header('Content-Type: application/json');
session_start();

require_once 'config.php';
require_once 'functions.php';

$response = ['success' => false, 'message' => '', 'plan_details' => null];

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    $response['message'] = 'User not authenticated or not a student.';
    echo json_encode($response);
    exit;
}

$student_id = $_SESSION['user_id'];
$plan_id = filter_input(INPUT_GET, 'plan_id', FILTER_SANITIZE_NUMBER_INT);

if (!$plan_id) {
    $response['message'] = 'Invalid plan ID.';
    echo json_encode($response);
    exit;
}

$pdo = getDBConnection();

try {
    $stmt = $pdo->prepare("SELECT generated_plan_json FROM student_generated_study_plans WHERE plan_id = ? AND student_id = ?");
    $stmt->execute([$plan_id, $student_id]);
    $plan_data = $stmt->fetch(PDO::FETCH_ASSOC);

    error_log("Fetched plan data for plan_id {$plan_id}: " . print_r($plan_data, true));

    if ($plan_data && !empty($plan_data['generated_plan_json'])) {
        $decoded_plan = json_decode($plan_data['generated_plan_json'], true);
        
        // Check if JSON decoding was successful
        if (json_last_error() === JSON_ERROR_NONE) {
            $response['success'] = true;
            $response['plan_details'] = $decoded_plan;
        } else {
            $response['message'] = 'Error decoding study plan data.';
            error_log("JSON Decode Error for plan_id {$plan_id}: " . json_last_error_msg());
        }
    } else {
        $response['message'] = 'Study plan not found, is empty, or you do not have permission to view it.';
        error_log("No plan data or empty JSON for plan_id {$plan_id} and student_id {$student_id}.");
    }

} catch (PDOException $e) {
    error_log("Error fetching generated study plan details: " . $e->getMessage());
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>
