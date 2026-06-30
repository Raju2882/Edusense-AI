<?php
// backend/php/parent-settings-handler.php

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

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit();
}

$parent_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    $pdo = getDBConnection();

    switch ($action) {
        case 'update_email':
            $new_email = trim($_POST['new_email'] ?? '');
            if (empty($new_email) || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
                $response['message'] = 'Please provide a valid email address.';
                http_response_code(400);
                break;
            }

            // Check if email already exists for another parent
            $stmt_check_email = $pdo->prepare("SELECT id FROM parents WHERE email = ? AND id != ?");
            $stmt_check_email->execute([$new_email, $parent_id]);
            if ($stmt_check_email->fetch()) {
                $response['message'] = 'This email is already registered by another account.';
                http_response_code(409); // Conflict
                break;
            }

            $stmt_update_email = $pdo->prepare("UPDATE parents SET email = ? WHERE id = ?");
            if ($stmt_update_email->execute([$new_email, $parent_id])) {
                $_SESSION['user_email'] = $new_email; // Update session
                $response['success'] = true;
                $response['message'] = 'Email updated successfully.';
                http_response_code(200);
            } else {
                $response['message'] = 'Failed to update email. Please try again.';
                http_response_code(500);
            }
            break;

        case 'update_password':
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $response['message'] = 'All password fields are required.';
                http_response_code(400);
                break;
            }
            if ($new_password !== $confirm_password) {
                $response['message'] = 'New password and confirmation do not match.';
                http_response_code(400);
                break;
            }
            if (strlen($new_password) < 8) { // Example password policy
                $response['message'] = 'New password must be at least 8 characters long.';
                http_response_code(400);
                break;
            }

            // Verify current password
            $stmt_get_password = $pdo->prepare("SELECT password FROM parents WHERE id = ?");
            $stmt_get_password->execute([$parent_id]);
            $hashed_password = $stmt_get_password->fetchColumn();

            if (!password_verify($current_password, $hashed_password)) {
                $response['message'] = 'Current password is incorrect.';
                http_response_code(401);
                break;
            }

            $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt_update_password = $pdo->prepare("UPDATE parents SET password = ? WHERE id = ?");
            if ($stmt_update_password->execute([$new_hashed_password, $parent_id])) {
                $response['success'] = true;
                $response['message'] = 'Password updated successfully.';
                http_response_code(200);
            } else {
                $response['message'] = 'Failed to update password. Please try again.';
                http_response_code(500);
            }
            break;

        case 'delete_account':
            $confirm_delete_password = $_POST['confirm_delete_password'] ?? '';

            if (empty($confirm_delete_password)) {
                $response['message'] = 'Please enter your password to confirm account deletion.';
                http_response_code(400);
                break;
            }

            // Verify current password
            $stmt_get_password = $pdo->prepare("SELECT password FROM parents WHERE id = ?");
            $stmt_get_password->execute([$parent_id]);
            $hashed_password = $stmt_get_password->fetchColumn();

            if (!password_verify($confirm_delete_password, $hashed_password)) {
                $response['message'] = 'Incorrect password. Account deletion cancelled.';
                http_response_code(401);
                break;
            }

            // Delete parent account (cascades to parent_student_link, notifications)
            $stmt_delete_account = $pdo->prepare("DELETE FROM parents WHERE id = ?");
            if ($stmt_delete_account->execute([$parent_id])) {
                // Destroy session after successful deletion
                session_unset();
                session_destroy();
                
                $response['success'] = true;
                $response['message'] = 'Account deleted successfully. Redirecting to homepage...';
                $response['redirect'] = BASE_URL . '/index.php'; // Provide redirect URL
                http_response_code(200);
            } else {
                $response['message'] = 'Failed to delete account. Please try again.';
                http_response_code(500);
            }
            break;

        default:
            $response['message'] = 'Invalid action.';
            http_response_code(400);
            break;
    }

} catch (PDOException $e) {
    $response['message'] = 'Database Error: ' . $e->getMessage();
    http_response_code(500);
    error_log("Parent Settings PDO Error ($action): " . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    http_response_code(500);
    error_log("Parent Settings General Error ($action): " . $e->getMessage());
}

echo json_encode($response);
exit();
?>
