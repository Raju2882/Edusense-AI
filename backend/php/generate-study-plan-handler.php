<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// backend/php/generate-study-plan-handler.php

require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// --- AUTHENTICATION ---
// Ensure session variables are set to prevent Undefined index notices
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = null;
}
if (!isset($_SESSION['user_type'])) {
    $_SESSION['user_type'] = null;
}

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit();
}

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit();
}

$student_id = $_SESSION['user_id'];

// --- INPUT VALIDATION ---
$learning_style = $_POST['learning_style'] ?? '';
$exam_date = $_POST['exam_date'] ?? '';
$daily_hours = filter_input(INPUT_POST, 'daily_hours', FILTER_VALIDATE_INT);
$all_subjects_str = $_POST['all_subjects'] ?? '';
$weak_subjects_str = $_POST['weak_subjects'] ?? '';
$syllabus_id = filter_input(INPUT_POST, 'syllabus_id', FILTER_VALIDATE_INT); // NEW: Get syllabus_id

if (empty($learning_style) || empty($exam_date) || empty($all_subjects_str) || $daily_hours === false || $daily_hours < 1 || $syllabus_id === false || $syllabus_id < 1) { // NEW: Validate syllabus_id
    $response['message'] = 'Missing or invalid required plan generation parameters, including syllabus_id.';
    http_response_code(400);
    echo json_encode($response);
    exit();
}

// Basic date validation
if (!strtotime($exam_date) || strtotime($exam_date) < strtotime(date('Y-m-d'))) {
    $response['message'] = 'Invalid or past exam date provided.';
    http_response_code(400);
    echo json_encode($response);
    exit();
}

try {
    $pdo = getDBConnection();

    // NEW: Fetch syllabus data
    $syllabus_data_json_str = "[]"; // Default to empty array JSON string
    if ($syllabus_id) {
        $stmt_syllabus = $pdo->prepare("SELECT extracted_subjects_json FROM student_syllabuses WHERE id = ? AND student_id = ?");
        $stmt_syllabus->execute([$syllabus_id, $student_id]);
        $syllabus_result = $stmt_syllabus->fetch(PDO::FETCH_ASSOC);

        if ($syllabus_result && !empty($syllabus_result['extracted_subjects_json'])) {
            $syllabus_data_json_str = $syllabus_result['extracted_subjects_json'];
        } else {
            $response['message'] = 'Syllabus not found or no extracted data for the provided syllabus_id.';
            http_response_code(404);
            echo json_encode($response);
            exit();
        }
    }


    // --- CALL PYTHON SCRIPT ---
    $python_executable = 'python';
    $python_script = __DIR__ . '/../python/generate_plan.py';

    // Escape arguments for shell execution
    $escaped_learning_style = escapeshellarg($learning_style);
    $escaped_all_subjects = escapeshellarg($all_subjects_str);
    $escaped_weak_subjects = escapeshellarg($weak_subjects_str);
    $escaped_exam_date = escapeshellarg($exam_date);
    $escaped_daily_hours = escapeshellarg($daily_hours);
    $escaped_syllabus_data_json = escapeshellarg($syllabus_data_json_str); // NEW: Escape syllabus data

    // NEW: Add syllabus_data_json as an argument
    $command = "$python_executable $python_script $escaped_learning_style $escaped_all_subjects $escaped_weak_subjects $escaped_exam_date $escaped_daily_hours $escaped_syllabus_data_json";
    
    error_log("Executing command: " . $command);
    $output = shell_exec($command);
    error_log("Python script output: " . $output);

    if ($output === null) {
        $response['message'] = 'Failed to execute Python script for plan generation. Check server logs.';
        http_response_code(500);
        error_log("Python plan generation script execution failed. Command: $command");
        echo json_encode($response);
        exit();
    }

    $python_response = json_decode($output, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $response['message'] = 'Failed to parse Python script response for plan generation.';
        http_response_code(500);
        error_log("Python plan generation script output (non-JSON): $output");
        echo json_encode($response);
        exit();
    }

    if (isset($python_response['error'])) {
        $response['message'] = 'Python plan generation error: ' . $python_response['error'];
        http_response_code(500);
        echo json_encode($response);
        exit();
    }

    // Extract exam name and date from Python response
    $exam_name = $python_response['examSelected'] ?? 'Generated Study Plan';
    $exam_date = $python_response['examDate'] ?? $exam_date; // Fallback to input exam_date

    $insert_success = true; // Initialize to true
    // Insert into student_generated_study_plans table
    $stmt_insert_generated_plan = $pdo->prepare(
        "INSERT INTO student_generated_study_plans (student_id, exam_name, exam_date, generated_plan_json)
         VALUES (?, ?, ?, ?)"
    );
    if (!$stmt_insert_generated_plan->execute([$student_id, $exam_name, $exam_date, json_encode($python_response)])) {
        $insert_success = false;
    } else {
        $plan_id = $pdo->lastInsertId(); // This is the plan_id for the generated plan
        $response['generated_plan_id'] = $plan_id; // Return this ID to the frontend
    }



    if ($insert_success) {
        $pdo->commit();
        $response['success'] = true;
        $response['message'] = 'AI-generated study plan saved successfully!';
        $response['plan_id'] = $plan_id; // Pass the generated plan ID back
        http_response_code(200);
    } else {
        $pdo->rollBack();
        $response['message'] = 'Failed to save the AI-generated study plan to the database.';
        http_response_code(500);
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['message'] = 'Database Error: ' . $e->getMessage();
    http_response_code(500);
    error_log("Plan Generation Database Error: " . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    http_response_code(500);
    error_log("Plan Generation General Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>
