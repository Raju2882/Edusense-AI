<?php
// admin_sidebar.php
// This file assumes session_start() has been called in the parent file (e.g., admin_dashboard.php)
?>
<aside class="admin-sidebar">
    <div class="sidebar-header">
        <a href="<?php echo BASE_URL; ?>/admin_dashboard.php" class="sidebar-logo">EduSense AI</a>
    </div>
    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="<?php echo BASE_URL; ?>/admin_dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php') ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>/admin/students.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'students.php') ? 'active' : ''; ?>">
                    <i class="fas fa-user-graduate"></i> Manage Students
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>/admin/parents.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'parents.php') ? 'active' : ''; ?>">
                    <i class="fas fa-user-friends"></i> Manage Parents
                </a>
            </li>

            <li>
                <a href="<?php echo BASE_URL; ?>/admin/system_insights.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'system_insights.php') ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i> System Insights
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>/admin/notifications.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'notifications.php') ? 'active' : ''; ?>">
                    <i class="fas fa-bell"></i> Send Notifications
                </a>
            </li>
        </ul>
    </nav>
</aside>

<style>
    /* Basic styling for the admin sidebar */
    .admin-sidebar {
        width: 250px;
        background-color: #34495e; /* Darker blue/gray */
        color: #ecf0f1;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        transition: width 0.3s ease-in-out;
        box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
        overflow-y: auto; /* Enable scrolling for long content */
        z-index: 1001; /* Ensure sidebar is above other content */
    }

    .admin-sidebar.collapsed {
        width: 70px; /* Collapsed width */
    }

    .admin-sidebar.collapsed .sidebar-logo,
    .admin-sidebar.collapsed .sidebar-nav span {
        display: none;
    }

    .admin-sidebar.collapsed .sidebar-nav a {
        justify-content: center;
        padding: 15px 0;
    }

    .admin-sidebar.collapsed .sidebar-nav a i {
        margin-right: 0;
    }

    .sidebar-header {
        padding: 20px;
        text-align: center;
        border-bottom: 1px solid #4a667d;
    }

    .sidebar-logo {
        color: #ecf0f1;
        font-size: 24px;
        font-weight: 700;
        text-decoration: none;
        display: block;
    }

    .sidebar-nav ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-nav li a {
        display: flex;
        align-items: center;
        padding: 15px 20px;
        color: #ecf0f1;
        text-decoration: none;
        transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
    }

    .sidebar-nav li a:hover,
    .sidebar-nav li a.active {
        background-color: #2c3e50; /* Dark blue on hover/active */
        color: #3498db; /* Blue for active link */
    }

    .sidebar-nav li a i {
        margin-right: 15px;
        font-size: 18px;
    }
</style>