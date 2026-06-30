<?php
require_once 'config.php'; // Ensure BASE_URL is defined

// backend/php/admin_auth_middleware.php

// Function to check if the request is AJAX
function is_ajax_request() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

$is_admin_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$is_ajax = is_ajax_request();

// Ensure session variables are set to prevent Undefined index notices
if (!isset($_SESSION['admin_logged_in'])) {
    $_SESSION['admin_logged_in'] = false;
}
if (!isset($_SESSION['LAST_ACTIVITY'])) {
    $_SESSION['LAST_ACTIVITY'] = time();
}


// Check if admin is logged in
if (!$is_admin_logged_in) {
    if ($is_ajax) {
        http_response_code(401); // Unauthorized
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Authentication required.', 'redirect' => BASE_URL . '/admin/admin_login.php']);
    } else {
        redirect(BASE_URL . '/admin/admin_login.php');
    }
    exit();
}

// Optionally, refresh session to prevent timeout for active users (adjust frequency as needed)
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)) { // 30 minutes (1800 seconds)
    session_unset();     // unset $_SESSION variable for the run-time
    session_destroy();   // destroy session data in storage
    if ($is_ajax) {
        http_response_code(401); // Unauthorized
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.', 'redirect' => BASE_URL . '/admin/admin_login.php?session_expired=true']);
    } else {
        redirect(BASE_URL . '/admin/admin_login.php?session_expired=true');
    }
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time(); // Update last activity time

