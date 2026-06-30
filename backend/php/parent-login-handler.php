<?php
// DEPRECATED: This file is no longer in use.
// The functionality has been replaced by link-student-handler.php, which includes a request/approval flow.

require_once 'config.php';
require_once 'functions.php'; // Assuming a functions.php exists for common utility functions

// Ensure session is started for redirects and messages
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// $response = ['success' => false, 'message' => 'An unknown error occurred.']; // No longer using JSON response directly

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ensure parent is logged in
    if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
        $_SESSION['link_message'] = ['text' => 'Authentication required.', 'type' => 'danger'];
        redirect(BASE_URL . '/login.php');
        exit();
    }

    $parent_id = $_SESSION['user_id'];
    $student_email = $_POST['student_email'] ?? '';

    if (empty($student_email)) {
        $_SESSION['link_message'] = ['text' => 'Student email is required.', 'type' => 'danger'];
        redirect(BASE_URL . '/parent_student_link.php');
        exit();
    }

    $conn = get_db_connection();

    // 1. Verify student exists by email
    $stmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
    $stmt->bind_param("s", $student_email);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();

    if (!$student) {
        $_SESSION['link_message'] = ['text' => 'No student found with that email address.', 'type' => 'danger'];
        redirect(BASE_URL . '/parent_student_link.php');
        exit();
    }

    $student_id = $student['id'];

    // 2. Check if parent is already linked to this student
    $stmt = $conn->prepare("SELECT * FROM parent_student_link WHERE parent_id = ? AND student_id = ?");
    $stmt->bind_param("ii", $parent_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['linked_student_id'] = $student_id; // For simplicity, assuming one student for now
        $_SESSION['link_message'] = ['text' => 'You are already linked to this student. Redirecting to dashboard.', 'type' => 'info'];
        redirect(BASE_URL . '/parent_dashboard.php');
        $conn->close();
        exit();
    }

    // 3. Link parent to student
    $stmt = $conn->prepare("INSERT INTO parent_student_link (parent_id, student_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $parent_id, $student_id);

    if ($stmt->execute()) {
        $_SESSION['linked_student_id'] = $student_id; // For simplicity, assuming one student for now
        $_SESSION['link_message'] = ['text' => 'Successfully linked to student. Redirecting to dashboard.', 'type' => 'success'];
        redirect(BASE_URL . '/parent_dashboard.php');
    } else {
        $_SESSION['link_message'] = ['text' => 'Failed to link to student: ' . $stmt->error, 'type' => 'danger'];
        redirect(BASE_URL . '/parent_student_link.php');
    }

    $stmt->close();
    $conn->close();
} else {
    $_SESSION['link_message'] = ['text' => 'Invalid request method.', 'type' => 'danger'];
    redirect(BASE_URL . '/parent_student_link.php');
    exit();
}

