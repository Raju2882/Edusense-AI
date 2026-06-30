<?php
// This file handles the registration logic for parents

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config.php';
    require_once 'functions.php';

    $pdo = getDBConnection();

    // 1. Sanitize and validate input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } else {
        // 2. Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM parents WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error_message = "An account with this email already exists.";
        } else {
            // 3. Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // 4. Insert new parent into the database
            $stmt = $pdo->prepare(
                "INSERT INTO parents (name, email, password) VALUES (?, ?, ?)"
            );
            if ($stmt->execute([$name, $email, $hashed_password])) {
                $success_message = "Registration successful! You can now log in.";
                // Optionally, log the parent in directly or redirect
                // For now, we'll just show a success message and allow them to click login
                // redirect('parent_login.php?registered=true'); // Could redirect to login
            } else {
                $error_message = "Registration failed. Please try again.";
            }
        }
    }
} else {
    // If not a POST request, do nothing or redirect
    // This script is intended to be included by parent_register.php on POST
}
