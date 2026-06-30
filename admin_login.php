<?php
require_once 'frontend/includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <h2>Admin Portal</h2>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <form action="backend/php/admin-login-handler.php" method="POST">
            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="Enter admin email" required>
            </div>
            
            <div class="form-group">
                <label for="password"><i class="fas fa-lock"></i> Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>
            
            <button type="submit" class="btn btn-primary mt-3">Login</button>
        </form>
        <div class="auth-footer">
            <a href="index.php">Back to Home</a>
        </div>
    </div>
</div>

<?php
require_once 'frontend/includes/footer.php';
?>