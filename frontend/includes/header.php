<?php
// frontend/includes/header.php


require_once dirname(__DIR__, 2) . '/backend/php/config.php';
require_once dirname(__DIR__, 2) . '/backend/php/check_remember_me.php';

// Check for login status to dynamically change the navigation
$is_logged_in = isset($_SESSION['user_id']);
$user_type = $_SESSION['user_type'] ?? '';
?>
<script>
    window.isLoggedIn = <?php echo json_encode($is_logged_in); ?>;
    window.userType = <?php echo json_encode($user_type); ?>;
</script>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-g">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduSense AI - Your Personalised Learning Partner</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" integrity="sha512-1ycn6IcaQQ40/MKBW2W4Rhis/DbILU74C1vSrLJxCq57o941Ym01SwNsOMqvEBFlcgUa6xLiPY/NS5R+E6ztJQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <!-- Google Fonts (Optional, for a nicer look) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

    <script>
        // Immediately invoked function to apply dark mode before page load to prevent flashing
        (function() {
            const theme = localStorage.getItem('theme');
            if (theme === 'dark') {
                document.documentElement.classList.add('dark-mode');
            }
        })();
    </script>
    <style>
        /* Global background color for the entire website */
        body {
            background-color: #265a88ff; /* AliceBlue - a light blue */
        }
        .tn-outline-primary{
            color:white !important;
        }
        .navbar-nav .nav-link.active {
            background-color: transparent !important;
        }
        .navbar-nav .nav-link.active:hover {
            background-color: blue !important;
            color: white !important;
            border-radius: 5px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark custom-navbar">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo BASE_URL; ?>/index.php">
            <i class="fas fa-brain me-2"></i>EduSense AI
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link active" aria-current="page" href="<?php echo BASE_URL; ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/news.php">News</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/smart_adviser.php">Smart Adviser</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/scholarships.php">Scholarships</a>
                </li>
            </ul>
            <form class="d-flex me-3">
                <input class="form-control me-2" type="search" placeholder="Search here..." aria-label="Search">
                <button class="btn btn-outline-success" type="submit"><i class="fas fa-search"></i></button>
            </form>
            <ul class="navbar-nav">
                <?php if ($is_logged_in && $user_type === 'parent'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>/parent_dashboard.php">Parent Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>/parent_notification_center.php">Notifications</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/logout.php">Logout</a>
                    </li>
                <?php elseif ($is_logged_in && $user_type === 'student'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>/student_dashboard.php">Dashboard</a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/logout.php">Logout</a>
                    </li>
                <?php elseif ($is_logged_in && $user_type === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>/admin_dashboard.php">Admin Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item me-2">
                        <a class="btn btn-outline-primary" href="<?php echo BASE_URL; ?>/login.php">Student Login</a>
                    </li>
                    <li class="nav-item me-2">
                        <a class="btn btn-outline-secondary" href="<?php echo BASE_URL; ?>/parent_login.php">Parent Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-dark" href="<?php echo BASE_URL; ?>/admin_login.php">Admin Login</a>
                        <!-- <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/login.php">Login</a> -->
                    </li>

                <?php endif; ?>
                <!-- Night Mode Toggle -->
                <li class="nav-item ms-2 d-flex align-items-center">
                    <button id="theme-toggle" class="btn btn-outline-light btn-sm" title="Toggle theme">
                        <i class="fas fa-moon"></i>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Bootstrap JS Bundle (popper included) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        const htmlEl = document.documentElement;
        const themeIcon = themeToggle.querySelector('i');

        const updateIcon = (isDark) => {
            themeIcon.classList.toggle('fa-sun', isDark);
            themeIcon.classList.toggle('fa-moon', !isDark);
        };

        updateIcon(htmlEl.classList.contains('dark-mode'));

        themeToggle.addEventListener('click', () => {
            htmlEl.classList.toggle('dark-mode');
            const isDark = htmlEl.classList.contains('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateIcon(isDark);
        });
    }
});
</script>