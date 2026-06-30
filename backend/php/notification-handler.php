<?php
// backend/php/notification-handler.php

require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// --- AUTHENTICATION ---
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // --- Fetch Notifications ---
    try {
        $pdo = getDBConnection();
        $parent_id = $_SESSION['user_id'];

        $status_filter = $_GET['status'] ?? 'all'; // 'all', 'read', 'unread'
        $student_filter_id = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);

        $sql = "SELECT n.id, n.type, n.message, n.created_at AS date_time, 
                       (CASE WHEN n.is_read = 1 THEN 'read' ELSE 'unread' END) AS status, s.name as student_name
                FROM notifications n
                LEFT JOIN students s ON n.student_id = s.id
                WHERE n.parent_id = :parent_id";
        $params = [':parent_id' => $parent_id];

        if ($status_filter !== 'all') {
            $sql .= " AND n.is_read = :is_read";
            $params[':is_read'] = ($status_filter === 'read') ? 1 : 0;
        }
        if ($student_filter_id) {
            $sql .= " AND n.student_id = :student_id_filter";
            $params[':student_id_filter'] = $student_filter_id;
        }

        $sql .= " ORDER BY n.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $response['success'] = true;
        $response['message'] = 'Notifications fetched successfully.';
        $response['data'] = $notifications;
        http_response_code(200);

    } catch (PDOException $e) {
        $response['message'] = 'Database Error: ' . $e->getMessage();
        http_response_code(500);
        error_log("Notification Fetch PDO Error: " . $e->getMessage());
    } catch (Exception $e) {
        $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
        http_response_code(500);
        error_log("Notification Fetch General Error: " . $e->getMessage());
    }
    echo json_encode($response);
    exit();

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $notification_ids = $_POST['notification_ids'] ?? []; // Can be a single ID or an array of IDs

    if (!is_array($notification_ids)) {
        $notification_ids = [$notification_ids]; // Ensure it's an array
    }

    if (empty($notification_ids) || !in_array($action, ['mark_read', 'delete'])) {
        $response['message'] = 'Invalid action or notification IDs provided.';
        http_response_code(400);
        echo json_encode($response);
        exit();
    }

    try {
        $pdo = getDBConnection();
        $parent_id = $_SESSION['user_id'];

        // Build a string of placeholders for the IN clause
        $placeholders = implode(',', array_fill(0, count($notification_ids), '?'));

        // Prepare parameters for the execute method, adding parent_id first
        $params = [$parent_id];
        foreach ($notification_ids as $id) {
            $params[] = (int)$id; // Ensure IDs are integers
        }

        if ($action === 'mark_read') {
            $stmt = $pdo->prepare(
                "UPDATE notifications SET is_read = 1
                 WHERE parent_id = ? AND id IN ($placeholders)"
            );
            $stmt->execute($params);
            $response['message'] = 'Notifications marked as read.';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare(
                "DELETE FROM notifications WHERE parent_id = ? AND id IN ($placeholders)"
            );
            $stmt->execute($params);
            $response['message'] = 'Notifications deleted.';
        }
        $response['success'] = true;
        http_response_code(200);

    } catch (PDOException $e) {
        $response['message'] = 'Database Error: ' . $e->getMessage();
        http_response_code(500);
        error_log("Notification Handler PDO Error: " . $e->getMessage());
    } catch (Exception $e) {
        $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
        http_response_code(500);
        error_log("Notification Handler General Error: " . $e->getMessage());
    }
    echo json_encode($response);
    exit();

} else {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit();
}