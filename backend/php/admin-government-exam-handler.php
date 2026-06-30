<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// backend/php/admin-government-exam-handler.php

session_start();
require_once 'config.php';
require_once 'functions.php'; // For getDBConnection() and logAdminActivity()
require_once 'admin_auth_middleware.php'; // Ensure admin is logged in

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['message'] = 'Method Not Allowed.';
    echo json_encode($response);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$admin_id = $_SESSION['admin_id'] ?? null; // Admin ID from session

try {
    $pdo = getDBConnection();

    switch ($action) {
        case 'add':
            $name = trim($_POST['name'] ?? '');
            $exam_date = trim($_POST['exam_date'] ?? null); // Can be null
            $syllabus_guide = trim($_POST['syllabus_guide'] ?? null);
            $recommended_websites = trim($_POST['recommended_websites'] ?? null);
            $recommended_ai_tools = trim($_POST['recommended_ai_tools'] ?? null);
            $benefits = trim($_POST['benefits'] ?? null);
            $preparation_guidance = trim($_POST['preparation_guidance'] ?? null);

            if (empty($exam_name)) {
                $response['message'] = 'Exam name is required.';
                logAdminActivity($pdo, $admin_id, 'add_government_exam_fail', 'government_exam', null, 'Failed to add exam - Missing name', $_SERVER['REMOTE_ADDR']);
                echo json_encode($response);
                exit();
            }

            $stmt = $pdo->prepare(
                "INSERT INTO government_exams (exam_name, exam_date, syllabus_guide, recommended_websites, recommended_ai_tools, benefits, preparation_guidance)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            
            if ($stmt->execute([$exam_name, $exam_date, $syllabus_guide, $recommended_websites, $recommended_ai_tools, $benefits, $preparation_guidance])) {
                $new_exam_id = $pdo->lastInsertId();
                $response = ['success' => true, 'message' => 'Government exam added successfully.'];
                logAdminActivity($pdo, $admin_id, 'add_government_exam', 'government_exam', $new_exam_id, 'Added new government exam: ' . $exam_name . ' (ID: ' . $new_exam_id . ')', $_SERVER['REMOTE_ADDR']);
            } else {
                $response['message'] = 'Failed to add government exam.';
                logAdminActivity($pdo, $admin_id, 'add_government_exam_error', 'government_exam', null, 'Database error adding exam: ' . $exam_name . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
            }
            break;

        case 'edit':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $exam_name = trim($_POST['exam_name'] ?? '');
            $exam_date = trim($_POST['exam_date'] ?? null);
            $syllabus_guide = trim($_POST['syllabus_guide'] ?? null);
            $recommended_websites = trim($_POST['recommended_websites'] ?? null);
            $recommended_ai_tools = trim($_POST['recommended_ai_tools'] ?? null);
            $benefits = trim($_POST['benefits'] ?? null);
            $preparation_guidance = trim($_POST['preparation_guidance'] ?? null);

            if (!$id || empty($exam_name)) {
                $response['message'] = 'Invalid exam ID or name.';
                logAdminActivity($pdo, $admin_id, 'edit_government_exam_fail', 'government_exam', $id, 'Failed to edit exam - Invalid ID or Missing name', $_SERVER['REMOTE_ADDR']);
                echo json_encode($response);
                exit();
            }

            $stmt = $pdo->prepare(
                "UPDATE government_exams SET exam_name = ?, exam_date = ?, syllabus_guide = ?, recommended_websites = ?, recommended_ai_tools = ?, benefits = ?, preparation_guidance = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?"
            );

            if ($stmt->execute([$exam_name, $exam_date, $syllabus_guide, $recommended_websites, $recommended_ai_tools, $benefits, $preparation_guidance, $id])) {
                $response = ['success' => true, 'message' => 'Government exam updated successfully.'];
                logAdminActivity($pdo, $admin_id, 'edit_government_exam', 'government_exam', $id, 'Updated government exam ID: ' . $id . ' (' . $exam_name . ')', $_SERVER['REMOTE_ADDR']);
            } else {
                $response['message'] = 'Failed to update government exam.';
                logAdminActivity($pdo, $admin_id, 'edit_government_exam_error', 'government_exam', $id, 'Database error updating exam ID: ' . $id . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
            }
            break;

        case 'delete':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

            if (!$id) {
                $response['message'] = 'Invalid exam ID.';
                logAdminActivity($pdo, $admin_id, 'delete_government_exam_fail', 'government_exam', $id, 'Failed to delete exam - Invalid ID', $_SERVER['REMOTE_ADDR']);
                echo json_encode($response);
                exit();
            }

            $stmt = $pdo->prepare("DELETE FROM government_exams WHERE id = ?");
            if ($stmt->execute([$id])) {
                if ($stmt->rowCount() > 0) {
                    $response = ['success' => true, 'message' => 'Government exam deleted successfully.'];
                    logAdminActivity($pdo, $admin_id, 'delete_government_exam', 'government_exam', $id, 'Deleted government exam ID: ' . $id, $_SERVER['REMOTE_ADDR']);
                } else {
                    $response['message'] = 'Government exam not found.';
                    logAdminActivity($pdo, $admin_id, 'delete_government_exam_fail', 'government_exam', $id, 'Failed to delete exam - Not found', $_SERVER['REMOTE_ADDR']);
                }
            } else {
                $response['message'] = 'Failed to delete government exam.';
                logAdminActivity($pdo, $admin_id, 'delete_government_exam_error', 'government_exam', $id, 'Database error deleting exam ID: ' . $id . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
            }
            break;

        case 'fetch': // For populating edit forms or specific exam details
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                $response['message'] = 'Exam ID is required.';
                echo json_encode($response);
                exit();
            }
            $stmt = $pdo->prepare("SELECT * FROM government_exams WHERE id = ?");
            $stmt->execute([$id]);
            $exam = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($exam) {
                $response = ['success' => true, 'exam' => $exam];
            } else {
                $response['message'] = 'Exam not found.';
            }
            break;

        case 'list': // New action to fetch all exams with optional search
            $search_query = $_GET['search'] ?? '';
            try {
                $sql = "SELECT id, exam_name, exam_date, syllabus_guide, recommended_websites, recommended_ai_tools, benefits, preparation_guidance FROM government_exams";
                $params = [];
                if (!empty($search_query)) {
                    $sql .= " WHERE exam_name LIKE ?";
                    $params[] = '%' . $search_query . '%';
                }
                $sql .= " ORDER BY exam_name ASC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response = ['success' => true, 'exams' => $exams];
            } catch (PDOException $e) {
                $response = ['success' => false, 'message' => 'Failed to fetch exam list: ' . $e->getMessage()];
                logAdminActivity($pdo, $admin_id, 'fetch_exam_list_error', 'government_exam', null, 'Error fetching exam list: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
            }
            break;

        default:
            $response['message'] = 'Unknown action.';
            break;
    }

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log('admin-government-exam-handler PDO Error: ' . $e->getMessage());
    logAdminActivity($pdo, $admin_id, 'government_exam_handler_error', null, null, 'General DB error in handler: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
} catch (Exception $e) {
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    error_log('admin-government-exam-handler General Error: ' . $e->getMessage());
    logAdminActivity($pdo, $admin_id, 'government_exam_handler_error', null, null, 'General error in handler: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
}

echo json_encode($response);
