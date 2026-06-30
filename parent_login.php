<?php
require_once 'backend/php/config.php';

// If parent is already logged in, redirect to their dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'parent') {
    header('Location: parent_dashboard.php');
    exit();
}
?>

<?php require_once 'frontend/includes/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg">
                <div class="card-body">
                    <h3 class="card-title text-center mb-4">Parent Login</h3>

                    <?php 
                    // Display alerts for error messages
                    if (isset($_GET['error'])): 
                        $error_messages = [
                            'emptyfields' => 'Please fill in all fields.',
                            'invalidcredentials' => 'Invalid email or password.',
                            'dberror' => 'A database error occurred. Please try again later.'
                        ];
                        $error_key = $_GET['error'];
                        $message = $error_messages[$error_key] ?? 'An unknown error occurred.';
                    ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>

                    <form action="backend/php/login-handler.php" method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email address</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Login</button>
                        </div>
                        <div class="text-center mt-3">
                            <p>Don't have an account? <a href="parent_register.php">Register here</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>
