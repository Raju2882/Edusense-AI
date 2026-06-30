<?php
// backend/php/login-handler.php

require_once 'config.php';
require_once 'functions.php';

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo "Only POST requests are accepted.";
    exit();
}

// --- FORM DATA ---
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// --- VALIDATION ---
if (empty($email) || empty($password)) {
    redirect(BASE_URL . '/login.php?error=emptyfields');
    exit();
}

    // --- DATABASE INTERACTION & AUTHENTICATION ---
    try {
        $pdo = getDBConnection();
        
        $user = null;
        $userType = null;
        $user_id = null;

        // 1. Check if the user is an admin
        $stmt = $pdo->prepare("SELECT id, email, password, username FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $userType = 'admin';
            $user_id = $user['id'];
        }

        // 2. If not an admin, check if the user is a student
        if (!$user) {
            $stmt = $pdo->prepare("SELECT id, email, password, name FROM students WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user) {
                $userType = 'student';
                $user_id = $user['id'];
            }
        }

        // 3. If not a student, check if the user is a parent
        if (!$user) {
            $stmt = $pdo->prepare("SELECT id, email, password, name FROM parents WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user) {
                $userType = 'parent';
                $user_id = $user['id'];
            }
        }
        
        // If no user found, redirect directly
        if (!$user) {
            // Log failed attempt for non-existent user email
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $stmt_fail = $pdo->prepare("INSERT INTO login_attempts (user_type, ip_address, attempt_time, success) VALUES (?, ?, NOW(), ?)");
            $stmt_fail->execute(['unknown', $ip_address, 0]); // user_type can be 'unknown' for non-existent users
            
            redirect(BASE_URL . '/login.php?error=invalidcredentials');
            exit();
        }

        // --- ACCOUNT LOCKOUT CHECK (Only for existing users) ---
        $lockout_time_minutes = 15; // 15 minutes
        $max_attempts = 5;

        // Count failed attempts for this user within the lockout period
        $stmt_lock = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE user_id = ? AND user_type = ? AND success = 0 AND attempt_time > NOW() - INTERVAL ? MINUTE");
        $stmt_lock->execute([$user_id, $userType, $lockout_time_minutes]);
        $attempts = $stmt_lock->fetchColumn();

        if ($attempts >= $max_attempts) {
            redirect(BASE_URL . '/login.php?error=locked');
            exit();
        }
        
        // --- PASSWORD VERIFICATION & SESSION CREATION ---
        if (verifyPassword($password, $user['password'])) {
            // Password is correct, record successful attempt
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $stmt_success = $pdo->prepare("INSERT INTO login_attempts (user_id, user_type, ip_address, attempt_time, success) VALUES (?, ?, ?, NOW(), ?)");
            $stmt_success->execute([$user_id, $userType, $ip_address, 1]);

            // Clear any previous failed attempts for this user (optional, but good for resetting count)
            // Or only delete if you don't want to keep a history of failed attempts once a success occurs
            $stmt_clear_failures = $pdo->prepare("DELETE FROM login_attempts WHERE user_id = ? AND user_type = ? AND success = 0");
            $stmt_clear_failures->execute([$user_id, $userType]);
            
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['name'] ?? $user['username']; // 'name' for student/parent, 'username' for admin
            $_SESSION['user_type'] = $userType;

            // "Remember Me" functionality
            if (isset($_POST['remember_me']) && $_POST['remember_me'] == 'on') {
                $token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));

                $stmt_token = $pdo->prepare("INSERT INTO persistent_logins (user_id, user_type, token, expires_at) VALUES (?, ?, ?, ?)");
                $stmt_token->execute([$user_id, $userType, $token, $expires_at]);

                setcookie('remember_me', $token, time() + (30 * 24 * 60 * 60), '/');
            }

            // Redirect to the correct dashboard
            switch ($userType) {
                case 'admin':
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $user_id;
                    $_SESSION['admin_email'] = $user['email'];
                    $_SESSION['admin_name'] = $user['username'];
                    redirect(BASE_URL . '/admin_dashboard.php'); // Corrected path
                    break;
                case 'student':
                    $_SESSION['student_id'] = $user_id;
                    $_SESSION['student_name'] = $user['name'];
                    $_SESSION['student_email'] = $user['email'];
                    redirect(BASE_URL . '/student_dashboard.php'); // Corrected path
                    break;
                case 'parent':
                    $_SESSION['parent_id'] = $user_id;
                    $_SESSION['parent_name'] = $user['name'];
                    $_SESSION['parent_email'] = $user['email'];
                    $stmt_link = $pdo->prepare("SELECT student_id, status FROM parent_student_link WHERE parent_id = ? AND status = 'approved'"); // Only approved links
                    $stmt_link->execute([$user_id]);
                    $linked_students = $stmt_link->fetchAll();

                    if (count($linked_students) > 1) {
                        redirect(BASE_URL . '/select_student.php'); // Corrected path
                    } elseif (count($linked_students) === 1) {
                        $_SESSION['linked_student_id'] = $linked_students[0]['student_id'];
                        redirect(BASE_URL . '/parent_dashboard.php'); // Corrected path
                    } else {
                        redirect(BASE_URL . '/parent_dashboard.php'); // Redirect to parent dashboard even if no students are linked, it will show the link option.
                    }
                    break;
                default:
                    error_log("Unknown user type encountered after successful login: {$userType} for user_id: {$user_id}");
                    redirect(BASE_URL . '/login.php?error=dberror');
                    exit();
            }
        } else {
            // Invalid credentials - record the failed attempt for existing user
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $stmt_fail = $pdo->prepare("INSERT INTO login_attempts (user_id, user_type, ip_address, attempt_time, success) VALUES (?, ?, ?, NOW(), ?)");
            $stmt_fail->execute([$user_id, $userType, $ip_address, 0]);

            redirect(BASE_URL . '/login.php?error=invalidcredentials');
            exit();
        }

    } catch (PDOException $e) {
        error_log("Login PDOException: " . $e->getMessage());
        redirect(BASE_URL . '/login.php?error=dberror');
        exit();
    }?>
