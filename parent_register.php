<?php
session_start();
require_once 'backend/php/config.php'; // For database connection
require_once 'backend/php/functions.php'; // For utility functions like redirect

// Redirect to dashboard if already logged in as parent
if (is_logged_in() && $_SESSION['user_type'] === 'parent') {
    redirect('parent_dashboard.php');
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Include the backend handler for parent registration
    require_once 'backend/php/parent-register-handler.php';
    // The handler will set $error_message or $success_message
}

include 'frontend/includes/header.php'; // Assuming a header for general pages
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Registration - EduSynch AI</title>
    <link rel="stylesheet" href="frontend/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Parent Sign Up</h2>
            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <form action="parent_register.php" method="POST">
                <div class="form-group">
                    <label for="name"><i class="fas fa-user"></i> Name:</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> Confirm Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary-blue">Register</button>
            </form>
            <div class="auth-footer">
                <p>Already have an account? <a href="parent_login.php">Login here</a></p>
            </div>
        </div>
    </div>
</body>
</html>

<?php include 'frontend/includes/footer.php'; ?>
