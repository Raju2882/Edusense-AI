<?php
// backend/php/upload-syllabus-handler.php

require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// --- AUTHENTICATION ---
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit();
}

$student_id = $_SESSION['user_id'];

// --- INPUT VALIDATION ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit();
}

if (!isset($_FILES['syllabus_pdf']) || $_FILES['syllabus_pdf']['error'] !== UPLOAD_ERR_OK) {
    $response['message'] = 'No file uploaded or an upload error occurred.';
    http_response_code(400);
    echo json_encode($response);
    exit();
}

$file = $_FILES['syllabus_pdf'];
$file_name = $file['name'];
$file_tmp_name = $file['tmp_name'];
$file_size = $file['size'];
$file_type = $file['type'];
$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

$allowed_ext = ['pdf'];
$max_file_size = 5 * 1024 * 1024; // 5MB

if (!in_array($file_ext, $allowed_ext)) {
    $response['message'] = 'Invalid file type. Only PDF files are allowed.';
    http_response_code(400);
    echo json_encode($response);
    exit();
}

if ($file_size > $max_file_size) {
    $response['message'] = 'File size exceeds the maximum limit of 5MB.';
    http_response_code(400);
    echo json_encode($response);
    exit();
}

// --- MOVE UPLOADED FILE ---
$upload_dir = '../../uploads/syllabuses/'; // Relative to current script
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$unique_filename = uniqid('syllabus_') . '.' . $file_ext;
$target_file_path = $upload_dir . $unique_filename;

if (!move_uploaded_file($file_tmp_name, $target_file_path)) {
    $response['message'] = 'Failed to move uploaded file.';
    http_response_code(500);
    echo json_encode($response);
    exit();
}

try {
    // --- CALL PYTHON SCRIPT ---
    $python_executable = 'python';
    $python_script = __DIR__ . '/../python/extract_syllabus.py';

    $escaped_pdf_path = escapeshellarg($target_file_path);
    $command = "$python_executable $python_script $escaped_pdf_path";
    
    error_log("Executing command: " . $command);
    $output = shell_exec($command);
    error_log("Python script output: " . $output);

    // Clean up the uploaded PDF file after processing
    unlink($target_file_path);

    if ($output === null) {
        $response['message'] = 'Failed to execute Python script for syllabus extraction. Check server logs.';
        http_response_code(500);
        error_log("Python syllabus extraction script execution failed. Command: $command");
        echo json_encode($response);
        exit();
    }

    $python_response = json_decode($output, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $response['message'] = 'Failed to parse Python script response for syllabus extraction.';
        http_response_code(500);
        error_log("Python syllabus extraction script output (non-JSON): $output");
        echo json_encode($response);
        exit();
    }

    if (isset($python_response['error'])) {
        $response['message'] = 'Python syllabus extraction error: ' . $python_response['error'];
        http_response_code(500);
        echo json_encode($response);
        exit();
    }

    if (!isset($python_response['extracted_text']) || !isset($python_response['detected_subjects_json'])) {
        $response['message'] = 'Python script returned incomplete data.';
        http_response_code(500);
        echo json_encode($response);
        exit();
    }

    $extracted_text = $python_response['extracted_text'];
    $detected_subjects_json = json_encode($python_response['detected_subjects_json']);

    // --- SAVE TO DATABASE ---
    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        "INSERT INTO student_syllabuses (student_id, original_filename, extracted_text, extracted_subjects_json)
         VALUES (?, ?, ?, ?)"
    );

    if ($stmt->execute([$student_id, $file_name, $extracted_text, $detected_subjects_json])) {
        $response['success'] = true;
        $response['message'] = 'Syllabus uploaded and processed successfully.';
        $response['syllabus_id'] = $pdo->lastInsertId(); // Return the ID of the newly inserted syllabus
        http_response_code(200);
    } else {
        $response['message'] = 'Failed to save extracted syllabus data to the database.';
        http_response_code(500);
    }

} catch (PDOException $e) {
    $response['message'] = 'Database Error: ' . $e->getMessage();
    http_response_code(500);
    error_log("Syllabus Upload Database Error: " . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    http_response_code(500);
    error_log("Syllabus Upload General Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>