<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Ensure parent is logged in
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect('login.php');
}

$page_title = 'Parent Settings';
include 'frontend/includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - EduSynch</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .settings-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .card {
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #f8f9fa;
        }
        .btn-danger-outline {
            color: #dc3545;
            border-color: #dc3545;
        }
        .btn-danger-outline:hover {
            color: #fff;
            background-color: #dc3545;
        }
    </style>
</head>
<body>

<div class="settings-container">
    <h2 class="mb-4 text-center">Parent Account Settings</h2>

    <!-- Update Email Section -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Update Email Address</h5>
        </div>
        <div class="card-body">
            <form id="updateEmailForm">
                <div class="mb-3">
                    <label for="newEmail" class="form-label">New Email</label>
                    <input type="email" class="form-control" id="newEmail" name="new_email" value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Update Email</button>
                <div id="emailMessage" class="mt-2"></div>
            </form>
        </div>
    </div>

    <!-- Update Password Section -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Change Password</h5>
        </div>
        <div class="card-body">
            <form id="updatePasswordForm">
                <div class="mb-3">
                    <label for="currentPassword" class="form-label">Current Password</label>
                    <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                </div>
                <div class="mb-3">
                    <label for="newPassword" class="form-label">New Password</label>
                    <input type="password" class="form-control" id="newPassword" name="new_password" required>
                </div>
                <div class="mb-3">
                    <label for="confirmPassword" class="form-label">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary">Change Password</button>
                <div id="passwordMessage" class="mt-2"></div>
            </form>
        </div>
    </div>

    <!-- Delete Account Section -->
    <div class="card border-danger">
        <div class="card-header bg-danger text-white">
            <h5 class="mb-0">Delete Account</h5>
        </div>
        <div class="card-body">
            <p class="text-danger">Permanently delete your account and all associated data. This action cannot be undone.</p>
            <form id="deleteAccountForm">
                <div class="mb-3">
                    <label for="confirmDeletePassword" class="form-label">Enter Password to Confirm</label>
                    <input type="password" class="form-control" id="confirmDeletePassword" name="confirm_delete_password" required>
                </div>
                <button type="submit" class="btn btn-danger">Delete Account</button>
                <div id="deleteMessage" class="mt-2"></div>
            </form>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="parent_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS for Parent Settings -->
<script src="frontend/js/parent_settings.js"></script>
</body>
</html>

<?php
include 'frontend/includes/footer.php';
?>
