<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'admin_auth_middleware.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$pdo = getDBConnection();

try {
    switch ($action) {
        case 'fetch_all':
            $stmt = $pdo->query("
                SELECT s.id, s.name, s.email, s.created_at AS registration_date, s.is_active, p.email AS parent_email
                FROM students s
                LEFT JOIN parent_student_link psl ON s.id = psl.student_id AND psl.status = 'linked'
                LEFT JOIN parents p ON psl.parent_id = p.id
                ORDER BY s.created_at DESC
            ");
            $students = $stmt->fetchAll();
            echo json_encode(['success' => true, 'students' => $students]);
            break;

        case 'search':
            $search = $_GET['search'] ?? '';
            $stmt = $pdo->prepare("
                SELECT s.id, s.name, s.email, s.created_at AS registration_date, s.is_active, p.email AS parent_email
                FROM students s
                LEFT JOIN parent_student_link psl ON s.id = psl.student_id AND psl.status = 'linked'
                LEFT JOIN parents p ON psl.parent_id = p.id
                WHERE s.name LIKE ? OR s.email LIKE ?
                ORDER BY s.created_at DESC
            ");
            $searchTerm = "%$search%";
            $stmt->execute([$searchTerm, $searchTerm]);
            $students = $stmt->fetchAll();
            echo json_encode(['success' => true, 'students' => $students]);
            break;

        case 'deactivate':
            $student_id = $_POST['student_id'] ?? 0;
            if (!$student_id) {
                echo json_encode(['success' => false, 'message' => 'Missing Student ID']);
                break;
            }
            
            // Check if student exists
            $check = $pdo->prepare("SELECT id FROM students WHERE id = ?");
            $check->execute([$student_id]);
            if (!$check->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Student not found']);
                break;
            }

            // Perform toggle/deactivation. Here we force is_active = 0
            $stmt = $pdo->prepare("UPDATE students SET is_active = 0 WHERE id = ?");
            if ($stmt->execute([$student_id])) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Update failed']);
            }
            break;

        case 'reset_password':
            $student_id = $_POST['student_id'] ?? 0;
            if (!$student_id) {
                echo json_encode(['success' => false, 'message' => 'Missing Student ID']);
                break;
            }

            // Set to default password: Student@123
            $new_password_hash = password_hash('Student@123', PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE students SET password = ? WHERE id = ?");
            if ($stmt->execute([$new_password_hash, $student_id])) {
                echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Password reset failed']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid Action']);
            break;
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>