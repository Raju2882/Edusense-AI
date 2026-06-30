<?php
// backend/php/log-distraction.php

require_once 'config.php';

// --- AUTHENTICATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    redirect(BASE_URL . '/login.php?error=unauthorized');
    exit();
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method Not Allowed");
}

// --- VALIDATION ---
$required_fields = ['duration_minutes', 'activity_type'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        redirect(BASE_URL . '/student_dashboard.php?error=distraction_emptyfields');
        exit();
    }
}

// Sanitize and prepare data
$student_id = $_SESSION['user_id'];
$duration_minutes = filter_var($_POST['duration_minutes'], FILTER_VALIDATE_INT);
$activity_type = filter_var($_POST['activity_type'], FILTER_SANITIZE_STRING);
$notes = filter_var($_POST['notes'] ?? '', FILTER_SANITIZE_STRING);

if ($duration_minutes === false || $duration_minutes <= 0) {
    redirect(BASE_URL . '/student_dashboard.php?error=invalid_duration');
    exit();
}

// --- DATABASE INSERTION ---
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        "INSERT INTO distractions (student_id, distraction_date, duration_minutes, activity_type, notes) 
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$student_id, date('Y-m-d'), $duration_minutes, $activity_type, $notes]);

    redirect(BASE_URL . '/student_dashboard.php?success=distraction_logged');

} catch (PDOException $e) {
    // error_log("Database error logging distraction: " . $e->getMessage());
    redirect(BASE_URL . '/student_dashboard.php?error=dberror');
} catch (Exception $e) {
    redirect(BASE_URL . '/student_dashboard.php?error=unknown');
}
