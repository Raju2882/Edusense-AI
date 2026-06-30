<?php
// backend/php/check_remember_me.php

require_once 'config.php';
require_once 'functions.php';

if (isset($_COOKIE['remember_me']) && !is_logged_in()) {
    $token = $_COOKIE['remember_me'];
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT * FROM persistent_logins WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $login_data = $stmt->fetch();

    if ($login_data) {
        // Token is valid, log the user in
        $user_id = $login_data['user_id'];
        $user_type = $login_data['user_type'];

        $table_name = '';
        switch ($user_type) {
            case 'student':
                $table_name = 'students';
                break;
            case 'parent':
                $table_name = 'parents';
                break;
            case 'admin':
                $table_name = 'admins';
                break;
            default:
                // Invalid user type, delete the token
                $stmt_delete = $pdo->prepare("DELETE FROM persistent_logins WHERE token = ?");
                $stmt_delete->execute([$token]);
                setcookie('remember_me', '', time() - 3600, '/'); // Expire the cookie
                return;
        }

        $stmt_user = $pdo->prepare("SELECT * FROM {$table_name} WHERE id = ?");
        $stmt_user->execute([$user_id]);
        $user = $stmt_user->fetch();

        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['name'] ?? $user['username'];
            $_SESSION['user_type'] = $user_type;
        }
    } else {
        // Token is invalid or expired, delete it
        $stmt_delete = $pdo->prepare("DELETE FROM persistent_logins WHERE token = ?");
        $stmt_delete->execute([$token]);
        setcookie('remember_me', '', time() - 3600, '/'); // Expire the cookie
    }
}
?>
