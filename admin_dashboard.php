<?php
require_once 'backend/php/config.php';
require_once BASE_PATH . '/backend/php/functions.php'; // Include common functions
require_once BASE_PATH . '/backend/php/admin_auth_middleware.php'; // Include the admin authentication middleware

// Prevent browser caching to ensure the latest data is always shown.
// This solves the issue where old content might reappear when using the browser's back button.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$total_students = getTotalStudentsCount();

// Fetch total active scholarships
try {
    $stmt_scholarships = $pdo->query("SELECT COUNT(*) FROM scholarships WHERE is_active = 1");
    $total_scholarships = $stmt_scholarships->fetchColumn();
} catch (PDOException $e) {
    // If the table doesn't exist, set count to 0 and continue. The migration script will fix this.
    $total_scholarships = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EduSense AI</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/admin_style.css"> <!-- Admin specific styles -->
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script>
        // This script forces a page reload if it's loaded from the browser's back/forward cache (bfcache).
        // This is a robust way to ensure the most recent version of the page is always displayed,
        // complementing the server-side cache-control headers.
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</head>
<body>
    <div class="admin-wrapper">
        <?php include BASE_PATH . '/frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include BASE_PATH . '/frontend/includes/admin_header.php'; ?>
            <main class="admin-content">
                <h1 class="dashboard-title">Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>!</h1>
                <p>This is your central control panel for EduSense AI.</p>

                <div class="dashboard-cards">
                    <a href="admin/students.php" class="card">
                        <i class="fas fa-user-graduate card-icon"></i>
                        <h3>Manage Students</h3>
                        <p>View, search, delete, reset passwords, and view student profiles.</p>
                    </a>
                    <div class="card">
                        <i class="fas fa-users card-icon"></i>
                        <h3>Total Registered Students</h3>
                        <p><?php echo $total_students; ?> Students</p>
                    </div>
                    <a href="admin/parents.php" class="card">
                        <i class="fas fa-user-friends card-icon"></i>
                        <h3>Manage Parents</h3>
                        <p>View parent details, linked students, and deactivate accounts.</p>
                    </a>

                    <a href="admin/system_insights.php" class="card">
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