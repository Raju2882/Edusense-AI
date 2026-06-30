<?php
// backend/php/admin-news-handler.php

require_once 'config.php';
require_once 'functions.php'; // For logAdminActivity() and getDBConnection()
require_once 'admin_auth_middleware.php'; // Ensure admin is logged in and session is started

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request.'];

// Only process POST requests for actions (or GET for fetch_all)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
} else {
    http_response_code(405);
    $response['message'] = 'Method Not Allowed.';
    echo json_encode($response);
    exit();
}

$admin_id = $_SESSION['user_id'] ?? null; // The ID of the admin performing the action, guaranteed by middleware

try {
    $pdo = getDBConnection();

    switch ($action) {
        case 'add':
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');

            if (empty($title) || empty($content)) {
                $response['message'] = 'Title and content are required.';
                logAdminActivity($pdo, $admin_id, 'add_news_fail', 'news', null, 'Failed to add news - Missing fields', $_SERVER['REMOTE_ADDR']);
                echo json_encode($response);
                exit();
            }

            $stmt = $pdo->prepare(
                "INSERT INTO news (title, content, published_by) 
                 VALUES (?, ?, ?)"
            );
            
            if ($stmt->execute([$title, $content, $admin_id])) {
                $new_news_id = $pdo->lastInsertId();
                $response = ['success' => true, 'message' => 'News item added successfully!'];
                logAdminActivity($pdo, $admin_id, 'add_news', 'news', $new_news_id, 'Added news item: ' . $title . ' (ID: ' . $new_news_id . ')', $_SERVER['REMOTE_ADDR']);
            } else {
                $response['message'] = 'Failed to add news item.';
                logAdminActivity($pdo, $admin_id, 'add_news_error', 'news', null, 'Database error adding news: ' . $title . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
            }
            echo json_encode($response);
            break;

        case 'delete':
            $id = $_POST['id'] ?? null;
            if (empty($id)) {
                $response['message'] = 'News ID is required for deletion.';
                logAdminActivity($pdo, $admin_id, 'delete_news_fail', 'news', null, 'Failed to delete news - Missing ID', $_SERVER['REMOTE_ADDR']);
                echo json_encode($response);
                exit();
            }

            $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
            if ($stmt->execute([$id])) {
                if ($stmt->rowCount() > 0) {
                    $response = ['success' => true, 'message' => 'News item deleted successfully!'];
                    logAdminActivity($pdo, $admin_id, 'delete_news', 'news', $id, 'Deleted news item ID: ' . $id, $_SERVER['REMOTE_ADDR']);
                } else {
                    $response['message'] = 'News item not found or already deleted.';
                    logAdminActivity($pdo, $admin_id, 'delete_news_fail', 'news', $id, 'Failed to delete news - Not found', $_SERVER['REMOTE_ADDR']);
                }
            } else {
                $response['message'] = 'Failed to delete news item.';
                logAdminActivity($pdo, $admin_id, 'delete_news_error', 'news', $id, 'Database error deleting news ID: ' . $id . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
            }
            echo json_encode($response);
            break;
        
        case 'update':
            $id = $_POST['id'] ?? null;
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');

            if (empty($id) || empty($title) || empty($content)) {
                $response['message'] = 'News ID, title, and content are required for update.';
                logAdminActivity($pdo, $admin_id, 'update_news_fail', 'news', $id, 'Failed to update news - Missing fields', $_SERVER['REMOTE_ADDR']);
                echo json_encode($response);
                exit();
            }

            $stmt = $pdo->prepare(
                "UPDATE news SET title = ?, content = ? WHERE id = ?"
            );
            if ($stmt->execute([$title, $content, $id])) {
                if ($stmt->rowCount() > 0) {
                    $response = ['success' => true, 'message' => 'News item updated successfully!'];
                    logAdminActivity($pdo, $admin_id, 'update_news', 'news', $id, 'Updated news item ID: ' . $id . ' (' . $title . ')', $_SERVER['REMOTE_ADDR']);
                } else {
                    $response['message'] = 'News item not found or no changes made.';
                    logAdminActivity($pdo, $admin_id, 'update_news_fail', 'news', $id, 'Failed to update news - Not found or no changes', $_SERVER['REMOTE_ADDR']);
                }
            } else {
                $response['message'] = 'Failed to update news item.';
                logAdminActivity($pdo, $admin_id, 'update_news_error', 'news', $id, 'Database error updating news ID: ' . $id . ' - ' . $stmt->errorInfo()[2], $_SERVER['REMOTE_ADDR']);
            }
            echo json_encode($response);
            break;

        case 'fetch_all': // New action to fetch all news items for dynamic display
            try {
                $stmt = $pdo->query("SELECT id, title, content, created_at FROM news ORDER BY created_at DESC");
                $news_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response = ['success' => true, 'news_items' => $news_items];
            } catch (PDOException $e) {
                $response = ['success' => false, 'message' => 'Failed to fetch news items: ' . $e->getMessage()];
                logAdminActivity($pdo, $admin_id, 'fetch_all_news_error', 'news', null, 'Database error fetching all news: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
            }
            echo json_encode($response);
            break;

        default:
            $response['message'] = 'Unknown action.';
            echo json_encode($response);
            break;
    }

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log("Database error in admin-news-handler: " . $e->getMessage());
    logAdminActivity($pdo, $admin_id, 'news_handler_error', null, null, 'General DB error in handler: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
    echo json_encode($response);
} catch (Exception $e) {
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    error_log("General error in admin-news-handler: " . $e->getMessage());
    logAdminActivity($pdo, $admin_id, 'news_handler_error', null, null, 'General error in handler: ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
    echo json_encode($response);
}
