<?php
require_once '../backend/php/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EduSense AI</title>
    <link rel="stylesheet" href="../frontend/css/style.css">
    <link rel="stylesheet" href="../frontend/css/admin_style.css"> <!-- Admin specific styles -->
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include '../frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include '../frontend/includes/admin_header.php'; ?>
            <main class="admin-content">
                <h1 class="dashboard-title">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</h1>
                <p>This is your central control panel for EduSense AI.</p>

                <div class="dashboard-cards">
                    <a href="students.php" class="card">
                        <i class="fas fa-user-graduate card-icon"></i>
                        <h3>Manage Students</h3>
                        <p>View, search, delete, reset passwords, and view student profiles.</p>
                    </a>
                    <a href="parents.php" class="card">
                        <i class="fas fa-user-friends card-icon"></i>
                        <h3>Manage Parents</h3>
                        <p>View, link, approve, delete, and reset parent accounts.</p>
                    </a>

                    <a href="government_exams.php" class="card">
                        <i class="fas fa-landmark card-icon"></i>
                        <h3>Manage Government Exams</h3>
                        <p>Add, edit, and manage details for various government exams.</p>
                    </a>
                    <a href="news.php" class="card">
                        <i class="fas fa-newspaper card-icon"></i>
                        <h3>Manage News</h3>
                        <p>Publish, edit, and schedule educational news and updates.</p>
                    </a>
                    <a href="system_insights.php" class="card">
                        <i class="fas fa-chart-line card-icon"></i>
                        <h3>System Insights</h3>
                        <p>Access platform-wide analytics and student behavior insights.</p>
                    </a>
                </div>
            </main>
        </div>
    </div>
</body>
</html>