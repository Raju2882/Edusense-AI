<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'notification_functions.php';

// Admin Authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ' . BASE_URL . '/admin/admin_login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipient_group = $_POST['recipient_group'] ?? '';
    $type = $_POST['type'] ?? 'general';
    $recipient_email = trim($_POST['recipient_email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($recipient_group) || empty($subject) || empty($message)) {
        $_SESSION['notification_status'] = ['type' => 'danger', 'message' => 'Required fields missing.'];
        header('Location: ' . BASE_URL . '/admin/notifications.php');
        exit();
    }

    try {
        $pdo = getDBConnection();
        $notifications_sent = 0;
        $recipients = [];

        if ($recipient_group === 'all_students') {
            $stmt = $pdo->query("SELECT id FROM students WHERE is_active = 1");
            while ($row = $stmt->fetch()) $recipients[] = ['id' => $row['id'], 'type' => 'student'];
        } elseif ($recipient_group === 'all_parents') {
            $stmt = $pdo->query("SELECT id FROM parents WHERE is_approved = 1");
            while ($row = $stmt->fetch()) $recipients[] = ['id' => $row['id'], 'type' => 'parent'];
        } elseif ($recipient_group === 'specific_student') {
            $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
            $stmt->execute([$recipient_email]);
            $user = $stmt->fetch();
            if ($user) $recipients[] = ['id' => $user['id'], 'type' => 'student'];
        } elseif ($recipient_group === 'specific_parent') {
            $stmt = $pdo->prepare("SELECT id FROM parents WHERE email = ?");
            $stmt->execute([$recipient_email]);
            $user = $stmt->fetch();
            if ($user) $recipients[] = ['id' => $user['id'], 'type' => 'parent'];
        }

        foreach ($recipients as $r) {
            if ($r['type'] === 'student') {
                createNotification($pdo, null, $r['id'], $type, $message, $subject);
            } else {
                createNotification($pdo, $r['id'], null, $type, $message, $subject);
            }
            $notifications_sent++;
        }

        $_SESSION['notification_status'] = ['type' => 'success', 'message' => "Successfully sent $notifications_sent notification(s)."];
    } catch (Exception $e) {
        $_SESSION['notification_status'] = ['type' => 'danger', 'message' => 'Error: ' . $e->getMessage()];
    }
}
header('Location: ' . BASE_URL . '/admin/notifications.php');
exit();