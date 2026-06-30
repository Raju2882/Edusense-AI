<?php
require_once 'config.php';
require_once 'functions.php'; // For getDBConnection and other utility functions

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.', 'notifications' => [], 'unread_count' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Ensure parent is logged in and linked to a student
    if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
        $response['message'] = 'Authentication required.';
        http_response_code(401);
        echo json_encode($response);
        exit();
    }

    $parent_id = $_SESSION['user_id'];
    $student_id = $_SESSION['viewing_student_id'] ?? null; // Use viewing_student_id for the currently selected student

    if (!$student_id) {
        $response['message'] = 'No student linked to this parent account.';
        http_response_code(400);
        echo json_encode($response);
        exit();
    }

    $pdo = getDBConnection(); // Use PDO

    // Fetch notifications for the linked student and parent
    $stmt = $pdo->prepare("SELECT id, notification_type, subject, message, created_at, is_read FROM notifications WHERE parent_id = :parent_id AND (student_id = :student_id OR student_id IS NULL) ORDER BY created_at DESC");
    $stmt->execute([':parent_id' => $parent_id, ':student_id' => $student_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC); // Fetch all results

    // Get unread count
    $stmt = $pdo->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE parent_id = :parent_id AND (student_id = :student_id OR student_id IS NULL) AND is_read = FALSE");
    $stmt->execute([':parent_id' => $parent_id, ':student_id' => $student_id]);
    $unread_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $unread_count = $unread_result['unread_count'] ?? 0;

    $response['success'] = true;
    $response['message'] = 'Notifications fetched successfully.';
    $response['notifications'] = $notifications;
    $response['unread_count'] = $unread_count;

} else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_as_read') {
    // Ensure parent is logged in
    if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
        $response['message'] = 'Authentication required.';
        http_response_code(401);
        echo json_encode($response);
        exit();
    }

    $parent_id = $_SESSION['user_id'];
    $notification_id = $_POST['notification_id'] ?? null;

    if (!$notification_id) {
        $response['message'] = 'Notification ID is required.';
        echo json_encode($response);
        exit();
    }

    $pdo = getDBConnection(); // Use PDO
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = :notification_id AND user_id = :user_id AND user_type = 'parent'");
    if ($stmt->execute([':notification_id' => $notification_id, ':user_id' => $parent_id])) {
        $response['success'] = true;
        $response['message'] = 'Notification marked as read.';
    } else {
        $response['message'] = 'Failed to mark notification as read.';
    }

} else {
    $response['message'] = 'Invalid request method or action.';
    http_response_code(405); // Method Not Allowed
}

echo json_encode($response);
?>
