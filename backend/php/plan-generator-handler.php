<?php
// backend/php/plan-generator-handler.php

require_once 'config.php';

// --- AUTHENTICATION & VALIDATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    redirect(BASE_URL . '/login.php?error=unauthorized');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method Not Allowed");
}

$student_id = $_SESSION['user_id'];
$required_fields = ['subjects', 'weak_subjects', 'exam_date', 'study_hours'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        redirect(BASE_URL . '/plan_input.php?error=emptyfields');
        exit();
    }
}

// --- DATA COLLECTION ---
$subjects = trim($_POST['subjects']);
$weak_subjects = trim($_POST['weak_subjects']);
$exam_date = trim($_POST['exam_date']);
$study_hours = trim($_POST['study_hours']);

try {
    $pdo = getDBConnection();

    // Fetch the student's learning style
    $stmt = $pdo->prepare("SELECT s.id, lsm.name AS learning_style_name FROM students s LEFT JOIN learning_styles_map lsm ON s.learning_style_id = lsm.id WHERE s.id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();

    if (!$student || empty($student['learning_style_name'])) {
        redirect(BASE_URL . '/questionnaire.php?error=nostyle');
        exit();
    }
    $learning_style = $student['learning_style_name'];

    // --- PYTHON SCRIPT INTEGRATION ---
    $python_script_path = dirname(__DIR__) . '/python/generate_plan.py';
    
    // Arguments must be in the correct order for the Python script
    $command = "python " . escapeshellarg($python_script_path) . " "
        . escapeshellarg($learning_style) . " "
        . escapeshellarg($subjects) . " "
        . escapeshellarg($weak_subjects) . " "
        . escapeshellarg($exam_date) . " "
        . escapeshellarg($study_hours);

    $output = [];
    $return_status = -1;
    exec($command, $output, $return_status);
    
    if ($return_status !== 0) {
        // error_log("Python script for plan generation failed. Output: " . implode(" ", $output));
        redirect(BASE_URL . '/plan_input.php?error=pythongeneratorfail');
        exit();
    }

    $plan_json = implode(" ", $output);
    $plan_tasks = json_decode($plan_json, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($plan_tasks)) {
        redirect(BASE_URL . '/plan_input.php?error=jsondecodefail');
        exit();
    }
    
    // Check for error key from python script
    if (isset($plan_tasks['error'])) {
        // error_log("Python script returned an error: " . $plan_tasks['error']);
        redirect(BASE_URL . '/plan_input.php?error=pythonerror');
        exit();
    }

    // --- DATABASE UPDATE ---
    $pdo->beginTransaction();
    
    // 1. Delete old plan
    $stmt_delete = $pdo->prepare("DELETE FROM study_plans WHERE student_id = ?");
    $stmt_delete->execute([$student_id]);

    // 2. Insert new plan
    $stmt_insert = $pdo->prepare(
        "INSERT INTO study_plans (student_id, subject, task_description, due_date, status) VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($plan_tasks as $task) {
        $stmt_insert->execute([
            $student_id,
            $task['subject'],
            $task['task_description'],
            $task['due_date'],
            $task['status']
        ]);
    }
    
    $pdo->commit();

    // --- REDIRECTION ---
    redirect(BASE_URL . '/student_dashboard.php?success=plan_generated');
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // error_log("Database error during plan generation: " . $e->getMessage());
    redirect(BASE_URL . '/plan_input.php?error=dberror');
    exit();
} catch (Exception $e) {
    redirect(BASE_URL . '/plan_input.php?error=unknown');
    exit();
}
?>
