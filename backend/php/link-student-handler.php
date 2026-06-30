<?php
// backend/php/link-student-handler.php

require_once 'config.php'; // Includes session_start()
require_once 'functions.php'; // For the redirect function if it's there

// --- AUTHENTICATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'parent') {
    // Redirect to login if not a logged-in parent
    header('Location: ' . BASE_URL . '/login.php?error=unauthorized');
    exit();
}

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    exit("Method Not Allowed");
}

$parent_id = $_SESSION['user_id'];
$student_email = trim($_POST['student_email'] ?? '');

// --- VALIDATION ---
if (empty($student_email) || !filter_var($student_email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'Please provide a valid student email address.'];
    header('Location: ' . BASE_URL . '/parent_student_link.php');
    exit();
}

try {
    $pdo = getDBConnection();

    // 1. Find the student by email
    $stmt_find_student = $pdo->prepare("SELECT id, email FROM students WHERE email = ?");
    $stmt_find_student->execute([$student_email]);
    $student = $stmt_find_student->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'No student found with that email address.'];
        header('Location: ' . BASE_URL . '/parent_student_link.php');
        exit();
    }
    $student_id = $student['id'];
    $student_actual_email = $student['email'];
    
    // Get parent's email for a robust self-linking check
    $stmt_parent_email = $pdo->prepare("SELECT email FROM parents WHERE id = ?");
    $stmt_parent_email->execute([$parent_id]);
    $parent_email = $stmt_parent_email->fetchColumn();

    // Prevent parent from linking their own student account (if they happen to have one)
    if ($parent_email === $student_actual_email) {
        $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'You cannot link to your own student account.'];
        header('Location: ' . BASE_URL . '/parent_student_link.php');
        exit();
    }


    // 2. Check if a link/request already exists
    $stmt_check_link = $pdo->prepare(
        "SELECT status FROM parent_student_link WHERE parent_id = ? AND student_id = ?"
    );
    $stmt_check_link->execute([$parent_id, $student_id]);
    $existing_link = $stmt_check_link->fetch(PDO::FETCH_ASSOC);

    if ($existing_link) {
        $status = $existing_link['status'];
        if ($status === 'approved') {
            $message = 'This student is already linked to your account.';
        } elseif ($status === 'pending') {
            $message = 'A link request for this student is already pending.';
        } else { // 'rejected'
            $link_code = bin2hex(random_bytes(16)); // Generate a new unique link code
            $stmt_update_rejected = $pdo->prepare(
                "UPDATE parent_student_link SET status = 'pending', link_code = ? WHERE parent_id = ? AND student_id = ? AND status = 'rejected'"
            );
            $stmt_update_rejected->execute([$link_code, $parent_id, $student_id]);
            // Now proceed as if a new request was just initiated, but it was an update.
            $_SESSION['link_message'] = ['type' => 'success', 'text' => 'Previous link request reactivated with a new code. The student must approve it from their dashboard.'];
            $_SESSION['last_link_code'] = $link_code; // Store the link code in session
            header('Location: ' . BASE_URL . '/parent_student_link.php');
            exit();
        }
        
        if($status === 'approved' || $status === 'pending'){
            $_SESSION['link_message'] = ['type' => 'warning', 'text' => $message];
            header('Location: ' . BASE_URL . '/parent_student_link.php');
            exit();
        }
    }

    // 3. Generate a unique link code
    $link_code = bin2hex(random_bytes(16)); // Generate a 32-character hex string

    // 4. Create a new link request
    $stmt_insert_request = $pdo->prepare(
        "INSERT INTO parent_student_link (parent_id, student_id, status, link_code) VALUES (?, ?, 'pending', ?)
         ON DUPLICATE KEY UPDATE status = VALUES(status), link_code = VALUES(link_code), updated_at = CURRENT_TIMESTAMP"
    );
    
    // Add logging before execution
    error_log("Attempting to insert new link request for parent_id: $parent_id, student_id: $student_id with link_code: $link_code");

    if ($stmt_insert_request->execute([$parent_id, $student_id, $link_code])) {
        error_log("Successfully inserted new link request.");
        $_SESSION['link_message'] = ['type' => 'success', 'text' => 'Link request sent successfully! The student must approve it from their dashboard.'];
        $_SESSION['last_link_code'] = $link_code; // Store the link code in session
    } else {
        // This block is unlikely to be reached if PDO::ERRMODE_EXCEPTION is set,
        // as failed queries usually throw exceptions. But good for robustness.
        $error_info = $stmt_insert_request->errorInfo();
        error_log("Failed to insert new link request. ErrorInfo: " . print_r($error_info, true));
        $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'Failed to send link request. Please try again.'];
    }

} catch (PDOException $e) {
    error_log("Database error in link-student-handler: " . $e->getMessage());
    $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'A database error occurred. Please contact support. Details: ' . $e->getMessage()];
} catch (Exception $e) {
    // error_log("General error in link-student-handler: " . $e->getMessage());
    $_SESSION['link_message'] = ['type' => 'danger', 'text' => 'An unexpected error occurred.'];
}

// Redirect back to the linking page
header('Location: ' . BASE_URL . '/parent_student_link.php');
exit();

