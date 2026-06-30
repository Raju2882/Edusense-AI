<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$student_id = $_SESSION['user_id'];
$pdo = getDBConnection();

// Handle "Mark as Read" action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
    $notif_id = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);
    if ($notif_id) {
        try {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND user_type = 'student'");
            $stmt->execute([$notif_id, $student_id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'DB Error']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    }
    exit();
}

// Handle Fetching
try {
    // Fetch unread notifications first, then read ones, limit to 20
    $stmt = $pdo->prepare("
        SELECT id, subject, message, notification_type, is_read, created_at 
        FROM notifications 
        WHERE user_id = ? AND user_type = 'student' 
        ORDER BY is_read ASC, created_at DESC 
        LIMIT 20
    ");
    $stmt->execute([$student_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $notifications]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}