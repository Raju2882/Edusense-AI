<?php
// backend/php/update-link-request.php

require_once 'config.php';
require_once 'functions.php';
require_once 'notification_functions.php';

// --- AUTHENTICATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    // Redirect to login if not a logged-in student
    header('Location: ' . BASE_URL . '/login.php?error=unauthorized');
    exit();
}

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    exit("Method Not Allowed");
}

$student_id = $_SESSION['user_id'];
$link_id = filter_input(INPUT_POST, 'link_id', FILTER_VALIDATE_INT);
$action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING); // 'approve' or 'reject'

// --- VALIDATION ---
if (!$link_id && !($action === 'approve_by_code' && isset($_POST['link_code']))) {
    $_SESSION['link_update_message'] = ['type' => 'danger', 'text' => 'Invalid request.'];
    header('Location: ' . BASE_URL . '/parent_link_requests_page.php'); // Redirect to parent link requests page
    exit();
}

try {
    $pdo = getDBConnection();

    // Check if the link request actually exists and is pending for this student
    $stmt_check_request = $pdo->prepare(
        "SELECT id, parent_id, student_id FROM parent_student_link WHERE id = ? AND status = 'pending'"
    );
    $stmt_check_request->execute([$link_id]);
    $request = $stmt_check_request->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        $_SESSION['link_update_message'] = ['type' => 'danger', 'text' => 'No pending link request found.'];
        header('Location: ' . BASE_URL . '/student_dashboard.php');
        exit();
    }

    // Verify that the link request belongs to the currently logged-in student
    if ($request['student_id'] != $student_id) {
        $_SESSION['link_update_message'] = ['type' => 'danger', 'text' => 'Unauthorized action on link request.'];
        header('Location: ' . BASE_URL . '/student_dashboard.php');
        exit();
    }
    // Now we have the correct parent_id from the link request
    $parent_id = $request['parent_id'];

    if ($action === 'approve') {
        error_log("Attempting to approve link request for link_id: $link_id, student_id: $student_id, parent_id: $parent_id via link_id.");
        // Update status to 'approved'
        $stmt_update_status = $pdo->prepare(
            "UPDATE parent_student_link SET status = 'linked', approval_date = CURRENT_TIMESTAMP, notified_parent = FALSE WHERE id = ?"
        );
        $stmt_update_status->execute([$link_id]);

        // Get student name for notification
        $student_name = getStudentName($pdo, $student_id);
        // Create notification for the parent
        createNotification(
            $pdo,
            $parent_id,
            $student_id,
            'link_approved',
            "$student_name has approved your link request. You can now view their activities."
        );

        $_SESSION['link_update_message'] = ['type' => 'success', 'text' => 'Parent link request accepted!'];
    } elseif ($action === 'reject') {
        error_log("Attempting to reject link request for link_id: $link_id, student_id: $student_id, parent_id: $parent_id.");
        // Update status to 'rejected'
        $stmt_update_status = $pdo->prepare(
            "UPDATE parent_student_link SET status = 'rejected', approval_date = CURRENT_TIMESTAMP WHERE id = ?"
        );
        $stmt_update_status->execute([$link_id]);
        
        $_SESSION['link_update_message'] = ['type' => 'info', 'text' => 'Parent link request rejected.'];
    } elseif ($action === 'approve_by_code') {
        $link_code = filter_input(INPUT_POST, 'link_code', FILTER_SANITIZE_STRING);

        if (empty($link_code) || !preg_match('/^[a-fA-F0-9]{32}$/', $link_code)) {
            $_SESSION['link_update_message'] = ['type' => 'danger', 'text' => 'Invalid link code format.'];
            header('Location: ' . BASE_URL . '/parent_link_requests_page.php');
            exit();
        }

        // Find the pending request by link_code for the current student
        $stmt_find_request = $pdo->prepare(
            "SELECT id FROM parent_student_link WHERE student_id = ? AND link_code = ? AND status = 'pending'"
        );
        $stmt_find_request->execute([$student_id, $link_code]);
        $request_by_code = $stmt_find_request->fetch(PDO::FETCH_ASSOC);

        if (!$request_by_code) {
            $_SESSION['link_update_message'] = ['type' => 'danger', 'text' => 'No pending request found for this code or code is invalid.'];
            header('Location: ' . BASE_URL . '/parent_link_requests_page.php');
            exit();
        }

        // Use the id found by the code to approve the request
        $link_id_to_approve = $request_by_code['id'];
        error_log("Attempting to approve link request for link_id: $link_id_to_approve, student_id: $student_id via link code.");


        $stmt_update_status = $pdo->prepare(
            "UPDATE parent_student_link SET status = 'linked', approval_date = CURRENT_TIMESTAMP, notified_parent = FALSE WHERE id = ?"
        );
        $stmt_update_status->execute([$link_id_to_approve]);

        // Need to fetch parent_id for the newly approved link
        $stmt_get_parent_id = $pdo->prepare("SELECT parent_id FROM parent_student_link WHERE id = ?");
        $stmt_get_parent_id->execute([$link_id_to_approve]);
        $parent_id_for_code_approval = $stmt_get_parent_id->fetchColumn();

        if ($parent_id_for_code_approval) {
            $student_name = getStudentName($pdo, $student_id);
            createNotification(
                $pdo,
                $parent_id_for_code_approval,
                $student_id,
                'link_approved',
                "$student_name has approved your link request using the provided code. You can now view their activities."
            );
        }

        $_SESSION['link_update_message'] = ['type' => 'success', 'text' => 'Parent link request approved using code!'];

    }

} catch (PDOException $e) {
    error_log("Database error in update-link-request: " . $e->getMessage());
    $_SESSION['link_update_message'] = ['type' => 'danger', 'text' => 'A database error occurred. Please contact support.'];
} catch (Exception $e) {
    error_log("General error in update-link-request: " . $e->getMessage());
    $_SESSION['link_update_message'] = ['type' => 'danger', 'text' => 'An unexpected error occurred.'];
}

    // Redirect back to the parent link requests page
    header('Location: ' . BASE_URL . '/parent_link_requests_page.php');
    exit();