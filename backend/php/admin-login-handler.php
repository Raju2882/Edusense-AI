<?php
// backend/php/admin-login-handler.php

session_start();
require_once 'config.php';
require_once 'functions.php'; // Add this line

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo "Only POST requests are accepted.";
    exit();
}


// --- FORM DATA ---
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Initialize PDO connection early to allow logging validation failures
try {
    $pdo = getDBConnection();
} catch (PDOException $e) {
    // Log fatal database error, can't proceed
    error_log("Admin login handler - failed to get DB connection: " . $e->getMessage());
    redirect(BASE_URL . '/admin_login.php?error=dberror');
    exit();
}


// --- VALIDATION ---
if (empty($email) || empty($password)) {
    // Log failed admin login attempt due to empty fields
    logAdminActivity($pdo, 0, 'admin_login_failure', 'admin', null, 'Admin login failed - empty fields for email: ' . $email, $_SERVER['REMOTE_ADDR']); // Use 0 for adminId if no admin is identified
    redirect(BASE_URL . '/admin_login.php?error=emptyfields');
    exit();
}

// --- DATABASE INTERACTION & AUTHENTICATION ---
try {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    // --- PASSWORD VERIFICATION & SESSION CREATION ---
    if ($admin && verifyPassword($password, $admin['password'])) {
        // Password is correct, start the session and store admin data
        
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);

        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_name'] = $admin['username']; 
        
        // Log successful admin login
        logAdminActivity($pdo, $admin['id'], 'admin_login_success', 'admin', $admin['id'], 'Admin logged in successfully', $_SERVER['REMOTE_ADDR']);

        redirect(BASE_URL . '/admin_dashboard.php');
        
    } else {
        // Invalid credentials
        // Log failed admin login attempt
        // If admin is not found, $admin['id'] would be null, so use 0 or handle it
        $admin_id_for_log = $admin ? $admin['id'] : 0; // Log with admin_id if found, else 0
        logAdminActivity($pdo, $admin_id_for_log, 'admin_login_failure', 'admin', null, 'Admin login failed for email: ' . $email . ' - Invalid credentials', $_SERVER['REMOTE_ADDR']);
        redirect(BASE_URL . '/admin_login.php?error=invalidcredentials');
    }

} catch (PDOException $e) {
    // Log error and show a generic message
    // error_log("Admin login failed: " . $e->getMessage());
    // Also log database errors during login as a failure
    logAdminActivity($pdo, 0, 'admin_login_failure', 'admin', null, 'Admin login database error for email: ' . $email . ' - ' . $e->getMessage(), $_SERVER['REMOTE_ADDR']);
    redirect(BASE_URL . '/admin_login.php?error=dberror');
}
?>