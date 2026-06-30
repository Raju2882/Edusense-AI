<?php
// backend/php/admin-resource-handler.php

require_once 'config.php';

// --- AUTHENTICATION ---
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    redirect(BASE_URL . '/admin_login.php?error=unauthorized');
    exit();
}

// Only process POST requests for actions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method Not Allowed");
}

$action = $_POST['action'] ?? '';
$admin_id = $_SESSION['admin_id']; // The ID of the admin performing the action

try {
    $pdo = getDBConnection();

    switch ($action) {
        case 'add':
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $url = trim($_POST['url'] ?? '');
            $file_path = trim($_POST['file_path'] ?? '');
            $resource_type = trim($_POST['resource_type'] ?? '');

            if (empty($title) || empty($resource_type) || (empty($url) && empty($file_path))) {
                redirect(BASE_URL . '/admin/resources.php?error=emptyfields');
                exit();
            }
            if (!empty($url) && !filter_var($url, FILTER_VALIDATE_URL)) {
                redirect(BASE_URL . '/admin/resources.php?error=invalidurl');
                exit();
            }

            $stmt = $pdo->prepare(
                "INSERT INTO resources (title, description, url, file_path, resource_type, uploaded_by) 
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$title, $description, $url, $file_path, $resource_type, $admin_id]);
            redirect(BASE_URL . '/admin/resources.php?success=added');
            break;

        case 'delete':
            $id = $_POST['id'] ?? null;
            if (empty($id)) {
                redirect(BASE_URL . '/admin/resources.php?error=missingid');
                exit();
            }

            $stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
            $stmt->execute([$id]);
            redirect(BASE_URL . '/admin/resources.php?success=deleted');
            break;
        
        case 'edit':
            $id = $_POST['id'] ?? null;
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $url = trim($_POST['url'] ?? '');
            $file_path = trim($_POST['file_path'] ?? '');
            $resource_type = trim($_POST['resource_type'] ?? '');

            if (empty($id) || empty($title) || empty($resource_type) || (empty($url) && empty($file_path))) {
                redirect(BASE_URL . '/admin/resources.php?error=emptyfields');
                exit();
            }
            if (!empty($url) && !filter_var($url, FILTER_VALIDATE_URL)) {
                redirect(BASE_URL . '/admin/resources.php?error=invalidurl');
                exit();
            }

            $stmt = $pdo->prepare(
                "UPDATE resources SET title = ?, description = ?, url = ?, file_path = ?, resource_type = ? WHERE id = ?"
            );
            $stmt->execute([$title, $description, $url, $file_path, $resource_type, $id]);
            redirect(BASE_URL . '/admin/resources.php?success=updated');
            break;

        default:
            redirect(BASE_URL . '/admin/resources.php?error=invalidaction');
            break;
    }

} catch (PDOException $e) {
    // error_log("Database error in admin-resource-handler: " . $e->getMessage());
    redirect(BASE_URL . '/admin/resources.php?error=dberror');
} catch (Exception $e) {
    redirect(BASE_URL . '/admin/resources.php?error=unknown');
}
