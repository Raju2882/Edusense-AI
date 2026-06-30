<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'notification_functions.php';

// Admin Authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_notification') {
    $target = $_POST['target'] ?? '';
    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $type = 'admin_message'; // Custom type for admin-sent messages

    if (empty($target) || empty($subject) || empty($message)) {
        $response['message'] = 'Please fill in all required fields.';
        echo json_encode($response);
        exit();
    }
    
    $full_message = "Subject: " . $subject . "\n\n" . $message;

    try {
        $pdo = getDBConnection();
        $notifications_sent = 0;

        $students_to_notify = [];

        if ($target === 'specific') {
            if (empty($student_id)) {
                $response['message'] = 'Please provide a valid Student ID.';
                echo json_encode($response);
                exit();
            }
            // Check if student exists
            $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            if ($stmt->fetch()) {
                $students_to_notify[] = ['id' => $student_id];
            } else {
                $response['message'] = "Student with ID $student_id not found.";
                echo json_encode($response);
                exit();
            }
        } else { // target === 'all'
            // Get all students who have at least one linked and approved parent
            $stmt = $pdo->query(
                "SELECT DISTINCT s.id FROM students s
                 JOIN parent_student_link psl ON s.id = psl.student_id
                 JOIN parents p ON psl.parent_id = p.id
                 WHERE p.is_approved = 1"
            );
            $students_to_notify = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if (empty($students_to_notify)) {
            $response['message'] = 'No students found matching the criteria to send notifications.';
            $response['success'] = true; // Not an error, just no one to send to
            echo json_encode($response);
            exit();
        }

        foreach ($students_to_notify as $student) {
            $current_student_id = $student['id'];
            $parent_ids = getParentsForStudent($pdo, $current_student_id);
            
            foreach ($parent_ids as $parent_id) {
                createNotification($pdo, $parent_id, $current_student_id, $type, $full_message);
                $notifications_sent++;
            }
        }

        $response['success'] = true;
        $response['message'] = "Successfully sent $notifications_sent notification(s).";

    } catch (PDOException $e) {
        error_log("Admin Notification Handler PDO Error: " . $e->getMessage());
        $response['message'] = 'Database error occurred while sending notifications.';
    } catch (Exception $e) {
        error_log("Admin Notification Handler General Error: " . $e->getMessage());
        $response['message'] = 'An unexpected error occurred.';
    }

    echo json_encode($response);
    exit();
}

$response['message'] = 'Invalid action specified.';
echo json_encode($response);
exit();
