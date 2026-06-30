<?php
// backend/php/register-handler.php

require_once 'functions.php';

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo "Only POST requests are accepted.";
    exit();
}

// --- FORM DATA ---
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$userType = $_POST['user_type'] ?? ''; // 'student' or 'parent'
$studentEmail = trim($_POST['student_email'] ?? ''); // For parents linking to students

// --- VALIDATION ---
if (empty($name) || empty($email) || empty($password) || empty($userType)) {
    // Redirect back with an error
    redirect(BASE_URL . '/register.php?error=emptyfields');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect(BASE_URL . '/register.php?error=invalidemail');
    exit();
}

// Password strength check
$password_regex = "/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).{8,}$/";
if (!preg_match($password_regex, $password)) {
    redirect(BASE_URL . '/register.php?error=weakpassword');
    exit();
}

// --- DATABASE INTERACTION ---
try {
    $pdo = getDBConnection();

    // Check if email already exists in ANY of the user tables
    $stmt = $pdo->prepare("SELECT email FROM students WHERE email = ? UNION SELECT email FROM parents WHERE email = ? UNION SELECT email FROM admins WHERE email = ?");
    $stmt->execute([$email, $email, $email]);
    if ($stmt->fetch()) {
        redirect(BASE_URL . '/register.php?error=emailtaken');
        exit();
    }

    // Hash the password
    $hashedPassword = hashPassword($password);

    // Insert into the appropriate table
    if ($userType === 'student') {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO students (name, email, password, points) VALUES (?, ?, ?, 50)");
            $stmt->execute([$name, $email, $hashedPassword]);
            
            // Also create a default study streak entry
            $student_id = $pdo->lastInsertId();
            $stmt_streak = $pdo->prepare("INSERT INTO study_streaks (student_id) VALUES (?)");
            $stmt_streak->execute([$student_id]);

            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Student registration failed for email: {$email}. Error: " . $e->getMessage());
            redirect(BASE_URL . '/register.php?error=dberror');
            exit();
        }

    } elseif ($userType === 'parent') {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO parents (name, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, $hashedPassword]);
            $parent_id = $pdo->lastInsertId();

            // Link parent to student if studentEmail is provided
            if (!empty($studentEmail)) {
                // Find student by email
                $stmt_find_student = $pdo->prepare("SELECT id, email FROM students WHERE email = ?");
                $stmt_find_student->execute([$studentEmail]);
                $student = $stmt_find_student->fetch(PDO::FETCH_ASSOC);

                if (!$student) {
                    $pdo->rollBack();
                    error_log("Parent registration failed: Student email {$studentEmail} not found.");
                    redirect(BASE_URL . '/register.php?error=invalidstudentemail');
                    exit();
                }
                $student_id = $student['id'];
                $student_actual_email = $student['email'];

                // Get parent's email for a robust self-linking check
                $stmt_parent_email = $pdo->prepare("SELECT email FROM parents WHERE id = ?");
                $stmt_parent_email->execute([$parent_id]);
                $parent_new_email = $stmt_parent_email->fetchColumn();

                // Prevent parent from linking their own student account (if they happen to have one)
                if ($parent_new_email === $student_actual_email) {
                    $pdo->rollBack();
                    error_log("Parent registration failed: Parent attempted to link to their own student account.");
                    redirect(BASE_URL . '/register.php?error=selflinknotallowed');
                    exit();
                }

                // Check if a link/request already exists for this parent-student pair
                $stmt_check_link = $pdo->prepare(
                    "SELECT status FROM parent_student_link WHERE parent_id = ? AND student_id = ?"
                );
                $stmt_check_link->execute([$parent_id, $student_id]);
                $existing_link = $stmt_check_link->fetch(PDO::FETCH_ASSOC);

                // If a link already exists and is not rejected, prevent new request
                if ($existing_link && ($existing_link['status'] === 'approved' || $existing_link['status'] === 'pending')) {
                    $pdo->rollBack();
                    error_log("Parent registration failed: Link already exists or is pending for parent {$email} and student {$studentEmail}.");
                    redirect(BASE_URL . '/register.php?error=linkalreadyexists');
                    exit();
                }

                // Generate a unique link code
                $link_code = bin2hex(random_bytes(16)); // Generate a 32-character hex string

                // Insert into parent_student_link with status 'pending'
                $stmt_link = $pdo->prepare("INSERT INTO parent_student_link (parent_id, student_id, status, link_code) VALUES (?, ?, 'pending', ?)");
                $stmt_link->execute([$parent_id, $student_id, $link_code]);
            }
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Parent registration failed for email: {$email}. Error: " . $e->getMessage());
            redirect(BASE_URL . '/register.php?error=dberror');
            exit();
        }
    } else {
        redirect(BASE_URL . '/register.php?error=invalidusertype');
        exit();
    }

    // Redirect to login page with a success message
    redirect(BASE_URL . '/login.php?success=registered');
    exit();

} catch (PDOException $e) {
    error_log("General database error during registration: " . $e->getMessage());
    redirect(BASE_URL . '/register.php?error=dberror');
    exit();
}
?>
