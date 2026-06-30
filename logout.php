<?php
require_once 'backend/php/config.php';

// --- "REMEMBER ME" LOGOUT ---
if (isset($_COOKIE['remember_me'])) {
    $token = $_COOKIE['remember_me'];
    $pdo = getDBConnection();

    // Delete the token from the database
    $stmt = $pdo->prepare("DELETE FROM persistent_logins WHERE token = ?");
    $stmt->execute([$token]);

    // Expire the cookie
    setcookie('remember_me', '', time() - 3600, '/');
}

// --- SESSION LOGOUT ---
// Unset all of the session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to the login page
redirect(BASE_URL . '/login.php?logout=success');
exit();
?>
