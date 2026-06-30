<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'admin_auth_middleware.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request.'];

if (($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) || ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']))) {
    $pdo = getDBConnection();
    $action = $_POST['action'] ?? $_GET['action'];
    $admin_id = $_SESSION['admin_id']; // Assuming admin_id is available in session

    switch ($action) {
        case 'fetch_all':
            try {
                $search_term = $_GET['search'] ?? '';
                $sql = "
                    SELECT sp.id, s.id as student_id, s.name as student_name, sp.subject, sp.task_description, sp.due_date, sp.status
                    FROM study_plans sp
                    JOIN students s ON sp.student_id = s.id
                ";
                $params = [];

                if (!empty($search_term)) {
                    $sql .= " WHERE s.name LIKE ? OR sp.subject LIKE ? OR sp.task_description LIKE ?";
                    $params[] = '%' . $search_term . '%';
                    $params[] = '%' . $search_term . '%';
                    $params[] = '%' . $search_term . '%';
                }

                $sql .= " ORDER BY sp.due_date DESC";

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $study_plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response = ['success' => true, 'study_plans' => $study_plans];
            } catch (PDOException $e) {
                $response = ['success' => false, 'message' => 'Failed to fetch study plans: ' . $e->getMessage()];
                logAdminActivity($pdo, $admin_id, 'fetch_study_plans_error', 'study_plan', null, 'Error fetching study plans: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
            }
            break;

        case 'create':
            if (isset($_POST['student_id'], $_POST['subject'], $_POST['task_description'], $_POST['due_date'], $_POST['status'])) {
                $student_id = (int)$_POST['student_id'];
                $subject = trim($_POST['subject']);
                $task_description = trim($_POST['task_description']);
                $due_date = trim($_POST['due_date']);
                $status = trim($_POST['status']);

                if (empty($student_id) || empty($subject) || empty($task_description) || empty($due_date) || empty($status)) {
                    $response = ['success' => false, 'message' => 'All fields are required.'];
                    logAdminActivity($pdo, $admin_id, 'create_study_plan_fail', 'study_plan', null, 'Attempted to create study plan with missing fields.', $_SERVER['REMOTE_ADDR']);
                    break;
                }

                try {
                    $stmt = $pdo->prepare("INSERT INTO study_plans (student_id, subject, task_description, due_date, status) VALUES (?, ?, ?, ?, ?)");
                    if ($stmt->execute([$student_id, $subject, $task_description, $due_date, $status])) {
                        $new_plan_id = $pdo->lastInsertId();
                        $response = ['success' => true, 'message' => 'Study plan created successfully.', 'plan_id' => $new_plan_id];
                        logAdminActivity($pdo, $admin_id, 'create_study_plan', 'study_plan', $new_plan_id, 'Created study plan ID: ' . $new_plan_id . ' for student ID: ' . $student_id, $_SERVER['REMOTE_ADDR']);
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to create study plan.'];
                        logAdminActivity($pdo, $admin_id, 'create_study_plan_error', 'study_plan', null, 'Database error creating study plan for student ID: ' . $student_id . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
                    }
                } catch (PDOException $e) {
                    $response = ['success' => false, 'message' => 'Database error creating study plan: ' . $e->getMessage()];
                    logAdminActivity($pdo, $admin_id, 'create_study_plan_error', 'study_plan', null, 'Database error creating study plan for student ID: ' . $student_id . ' - ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
                }
            } else {
                $response = ['success' => false, 'message' => 'Missing required fields for creating study plan.'];
            }
            break;

        case 'update':
            if (isset($_POST['id'], $_POST['student_id'], $_POST['subject'], $_POST['task_description'], $_POST['due_date'], $_POST['status'])) {
                $id = (int)$_POST['id'];
                $student_id = (int)$_POST['student_id'];
                $subject = trim($_POST['subject']);
                $task_description = trim($_POST['task_description']);
                $due_date = trim($_POST['due_date']);
                $status = trim($_POST['status']);

                if (empty($id) || empty($student_id) || empty($subject) || empty($task_description) || empty($due_date) || empty($status)) {
                    $response = ['success' => false, 'message' => 'All fields are required.'];
                    logAdminActivity($pdo, $admin_id, 'update_study_plan_fail', 'study_plan', $id, 'Attempted to update study plan ' . $id . ' with missing fields.', $_SERVER['REMOTE_ADDR']);
                    break;
                }

                try {
                    $stmt = $pdo->prepare("UPDATE study_plans SET student_id = ?, subject = ?, task_description = ?, due_date = ?, status = ? WHERE id = ?");
                    if ($stmt->execute([$student_id, $subject, $task_description, $due_date, $status, $id])) {
                        if ($stmt->rowCount() > 0) {
                            $response = ['success' => true, 'message' => 'Study plan updated successfully.'];
                            logAdminActivity($pdo, $admin_id, 'update_study_plan', 'study_plan', $id, 'Updated study plan ID: ' . $id, $_SERVER['REMOTE_ADDR']);
                        } else {
                            $response = ['success' => false, 'message' => 'No changes made or study plan not found.'];
                            logAdminActivity($pdo, $admin_id, 'update_study_plan_fail', 'study_plan', $id, 'No changes or study plan ' . $id . ' not found.', $_SERVER['REMOTE_ADDR']);
                        }
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to update study plan.'];
                        logAdminActivity($pdo, $admin_id, 'update_study_plan_error', 'study_plan', $id, 'Database error updating study plan ' . $id . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
                    }
                } catch (PDOException $e) {
                    $response = ['success' => false, 'message' => 'Database error updating study plan: ' . $e->getMessage()];
                    logAdminActivity($pdo, $admin_id, 'update_study_plan_error', 'study_plan', $id, 'Database error updating study plan ' . $id . ' - ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
                }
            } else {
                $response = ['success' => false, 'message' => 'Missing required fields for updating study plan.'];
            }
            break;

        case 'delete':
            if (isset($_POST['id'])) {
                $id = (int)$_POST['id'];

                try {
                    $stmt = $pdo->prepare("DELETE FROM study_plans WHERE id = ?");
                    if ($stmt->execute([$id])) {
                        if ($stmt->rowCount() > 0) {
                            $response = ['success' => true, 'message' => 'Study plan deleted successfully.'];
                            logAdminActivity($pdo, $admin_id, 'delete_study_plan', 'study_plan', $id, 'Deleted study plan ID: ' . $id, $_SERVER['REMOTE_ADDR']);
                        } else {
                            $response = ['success' => false, 'message' => 'Study plan not found or already deleted.'];
                            logAdminActivity($pdo, $admin_id, 'delete_study_plan_fail', 'study_plan', $id, 'Study plan ' . $id . ' not found or already deleted.', $_SERVER['REMOTE_ADDR']);
                        }
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to delete study plan.'];
                        logAdminActivity($pdo, $admin_id, 'delete_study_plan_error', 'study_plan', $id, 'Database error deleting study plan ' . $id . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
                    }
                } catch (PDOException $e) {
                    $response = ['success' => false, 'message' => 'Database error deleting study plan: ' . $e->getMessage()];
                    logAdminActivity($pdo, $admin_id, 'delete_study_plan_error', 'study_plan', $id, 'Database error deleting study plan ' . $id . ' - ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
                }
            } else {
                $response = ['success' => false, 'message' => 'Study plan ID is required for deletion.'];
            }
            break;

        case 'fetch_students_for_dropdown': // New case to fetch students for linking
            try {
                $stmt = $pdo->query("SELECT id, name FROM students ORDER BY name ASC");
                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response = ['success' => true, 'students' => $students];
            } catch (PDOException $e) {
                $response = ['success' => false, 'message' => 'Failed to fetch students: ' . $e->getMessage()];
                logAdminActivity($pdo, $admin_id, 'fetch_students_dropdown_error', 'student', null, 'Error fetching students for dropdown: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
            }
            break;

        default:
            $response = ['success' => false, 'message' => 'Unknown action.'];
            break;
    }
}

echo json_encode($response);
?>