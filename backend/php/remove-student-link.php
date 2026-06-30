<?php
// backend/php/remove-student-link.php

require_once 'config.php';
require_once 'functions.php';

// --- AUTHENTICATION ---
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect(BASE_URL . '/login.php?error=unauthorized');
    exit();
}

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method Not Allowed");
}

$parent_id = $_SESSION['user_id'];
$student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);

// --- VALIDATION ---
if (!$student_id) {
    $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'Invalid student ID.'];
    redirect(BASE_URL . '/parent_student_link.php');
    exit();
}

try {
    $pdo = getDBConnection();

    // Delete the link from the parent_student_link table
    $stmt = $pdo->prepare(
        "DELETE FROM parent_student_link WHERE parent_id = ? AND student_id = ?"
    );
    
    if ($stmt->execute([$parent_id, $student_id])) {
        $_SESSION['link_message'] = ['type' => 'success', 'text' => 'Student link removed successfully.'];
    } else {
        $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'Failed to remove the link. Please try again.'];
    }

} catch (PDOException $e) {
    // error_log("Database error removing link: " . $e->getMessage());
    $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'A database error occurred.'];
}

redirect(BASE_URL . '/parent_student_link.php');
exit();
