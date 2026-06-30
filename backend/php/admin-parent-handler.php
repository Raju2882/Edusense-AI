<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'admin_auth_middleware.php'; // Ensure admin is logged in

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request.'];

if (($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) || ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']))) {
    $pdo = getDBConnection();
    $action = $_POST['action'] ?? $_GET['action'];
    $admin_id = $_SESSION['admin_id'];

    switch ($action) {
        case 'fetch_all':
            try {
                $search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

                // This query provides the data required by the non-intrusive "Manage Parents" feature.
                $sql = "SELECT
                            p.id AS parent_id,
                            p.name AS parent_name,
                            p.email,
                            p.created_at AS registration_date,
                            p.is_approved,
                            COUNT(psl.id) AS linked_students_count,
                            MAX(CASE
                                WHEN psl.status = 'approved' THEN 'Active'
                                WHEN psl.status = 'pending' THEN 'Pending'
                                ELSE 'None'
                            END) AS link_status
                        FROM
                            parents p
                        LEFT JOIN
                            parent_student_link psl ON p.id = psl.parent_id";

                if (!empty($search_query)) {
                    $sql .= " WHERE p.name LIKE :search OR p.email LIKE :search";
                }

                $sql .= " GROUP BY
                            p.id, p.name, p.email, p.created_at, p.is_approved
                        ORDER BY
                            p.created_at ASC";

                $stmt = $pdo->prepare($sql);

                if (!empty($search_query)) {
                    $stmt->bindValue(':search', '%' . $search_query . '%');
                }
                
                $stmt->execute();
                $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $response = ['success' => true, 'parents' => $parents];
            } catch (PDOException $e) {
                $response = ['success' => false, 'message' => 'Failed to fetch parents: ' . $e->getMessage()];
                error_log("Admin Parent Handler Error: " . $e->getMessage());
            }
            break;

        case 'deactivate':
            // Deactivates a parent account by setting their 'is_approved' flag to 0.
            // NOTE FOR DEVELOPER: For this to effectively block login, the main login handler
            // (e.g., 'backend/php/login-handler.php') MUST be updated to check this 'is_approved' flag
            // after finding a parent user and before authenticating their password.
            if (isset($_POST['parent_id'])) {
                $parent_id = (int)$_POST['parent_id'];
                try {
                    $stmt = $pdo->prepare("UPDATE parents SET is_approved = 0 WHERE id = ?");
                    if ($stmt->execute([$parent_id])) {
                        if ($stmt->rowCount() > 0) {
                            $response = ['success' => true, 'message' => 'Parent account deactivated successfully.'];
                            logAdminActivity($pdo, $admin_id, 'deactivate_parent', 'parent', $parent_id, 'Deactivated parent ID: ' . $parent_id, $_SERVER['REMOTE_ADDR']);
                        } else {
                            $response = ['success' => false, 'message' => 'Parent not found or already deactivated.'];
                        }
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to deactivate parent account.'];
                    }
                } catch (PDOException $e) {
                    $response = ['success' => false, 'message' => 'Database error during deactivation: ' . $e->getMessage()];
                    error_log("Admin Parent Handler Deactivation Error: " . $e->getMessage());
                }
            } else {
                $response = ['success' => false, 'message' => 'Parent ID is required for deactivation.'];
            }
            break;

        case 'fetch_parent_details':
            if (isset($_GET['parent_id'])) {
                $parent_id = (int)$_GET['parent_id'];
                try {
                    // Fetch parent profile
                    $stmt_parent = $pdo->prepare("SELECT id, name, email, created_at, is_approved FROM parents WHERE id = ?");
                    $stmt_parent->execute([$parent_id]);
                    $parent_details = $stmt_parent->fetch(PDO::FETCH_ASSOC);

                    if (!$parent_details) {
                        $response = ['success' => false, 'message' => 'Parent not found.'];
                        break;
                    }

                    // Fetch linked students
                    $stmt_students = $pdo->prepare("
                        SELECT s.id, s.name, s.email, psl.status as link_status
                        FROM students s
                        JOIN parent_student_link psl ON s.id = psl.student_id
                        WHERE psl.parent_id = ?
                    ");
                    $stmt_students->execute([$parent_id]);
                    $linked_students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);

                    // Fetch notification history
                    $stmt_notifications = $pdo->prepare("
                        SELECT message, notification_type AS type, created_at AS date_time, 
                               (CASE WHEN is_read = 1 THEN 'Read' ELSE 'Unread' END) AS status
                        FROM notifications
                        WHERE user_id = ? AND user_type = 'parent'
                        ORDER BY created_at DESC
                        LIMIT 50
                    ");
                    $stmt_notifications->execute([$parent_id]);
                    $notifications = $stmt_notifications->fetchAll(PDO::FETCH_ASSOC);

                    $response = [
                        'success' => true,
                        'details' => [
                            'profile' => $parent_details,
                            'linked_students' => $linked_students,
                            'notifications' => $notifications
                        ]
                    ];

                } catch (PDOException $e) {
                    $response = ['success' => false, 'message' => 'Database error fetching details: ' . $e->getMessage()];
                    error_log("Admin Parent Handler Details Error: " . $e->getMessage());
                }
            } else {
                $response = ['success' => false, 'message' => 'Parent ID is required.'];
            }
            break;

        case 'reset_password':
            $parent_id = $_POST['parent_id'] ?? 0;
            if (!$parent_id) {
                echo json_encode(['success' => false, 'message' => 'Missing Parent ID']);
                break;
            }

            // Set to default password: Parent@123
            $new_password_hash = password_hash('Parent@123', PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE parents SET password = ? WHERE id = ?");
            if ($stmt->execute([$new_password_hash, $parent_id])) {
                logAdminActivity($pdo, $admin_id, 'reset_parent_password', 'parent', $parent_id, 'Reset password for parent ID: ' . $parent_id, $_SERVER['REMOTE_ADDR']);
                echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Password reset failed']);
            }
            break;

        default:
            $response = ['success' => false, 'message' => 'Unknown or unauthorized action.'];
            break;
    }
}

echo json_encode($response);
?>
