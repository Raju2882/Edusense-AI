<?php
// admin_header.php
// This file assumes session_start() has been called in the parent file (e.g., admin_dashboard.php)
?>
<header class="admin-header">
    <div class="header-left">
        <button class="toggle-sidebar-btn" onclick="document.querySelector('.admin-sidebar').classList.toggle('collapsed')">
            <i class="fas fa-bars"></i>
        </button>
        <span class="admin-panel-title">Admin Panel</span>
    </div>
    <div class="header-right">
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
        <!-- Night Mode Toggle -->
        <button id="theme-toggle" class="btn btn-outline-light btn-sm me-3" title="Toggle theme">
            <i class="fas fa-moon"></i>
        </button>
        <a href="http://localhost/edusynch/index.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</header>

<style>
    /* Basic styling for the admin header */
    .admin-header {
        background-color: #2c3e50; /* Dark blue */
        color: #ecf0f1; /* Light gray */
        padding: 15px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        position: sticky;
        top: 0;
        z-index: 1000;
        height: 60px; /* Fixed height */
    }

    .header-left {
        display: flex;
        align-items: center;
    }

    .toggle-sidebar-btn {
        background: none;
        border: none;
        color: #ecf0f1;
        font-size: 20px;
        cursor: pointer;
        margin-right: 15px;
        transition: color 0.2s ease-in-out;
    }

    .toggle-sidebar-btn:hover {
        color: #3498db; /* Blue on hover */
    }

    .admin-panel-title {
        font-size: 22px;
        font-weight: 700;
    }

    .header-right {
        display: flex;
        align-items: center;
    }

    .header-right span {
        margin-right: 20px;
        font-size: 16px;
    }

    .logout-btn {
        background-color: #e74c3c; /* Red */
        color: white;
        padding: 8px 15px;
        border-radius: 5px;
        text-decoration: none;
        transition: background-color 0.2s ease-in-out;
        display: flex;
        align-items: center;
    }

    .logout-btn:hover {
        background-color: #c0392b; /* Darker red */
    }

    .logout-btn i {
        margin-right: 8px;
    }
</style>

<script>
    // Immediately invoked function to apply dark mode before page load to prevent flashing
    (function() {
        const theme = localStorage.getItem('theme');
        if (theme === 'dark') {
            document.documentElement.classList.add('dark-mode');
        }
    })();

    document.addEventListener('DOMContentLoaded', function() {
        const themeToggle = document.getElementById('theme-toggle');
        if (themeToggle) {
            const htmlEl = document.documentElement;
            const themeIcon = themeToggle.querySelector('i');

            const updateIcon = (isDark) => {
                themeIcon.classList.toggle('fa-sun', isDark);
                themeIcon.classList.toggle('fa-moon', !isDark);
            };

            // Set initial icon state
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

<script>
    // Immediately invoked function to apply dark mode before page load to prevent flashing
    (function() {
        const theme = localStorage.getItem('theme');
        if (theme === 'dark') {
            document.documentElement.classList.add('dark-mode');
        }
    })();

    document.addEventListener('DOMContentLoaded', function() {
        const themeToggle = document.getElementById('theme-toggle');
        if (themeToggle) {
            const htmlEl = document.documentElement;
            const themeIcon = themeToggle.querySelector('i');

            const updateIcon = (isDark) => {
                themeIcon.classList.toggle('fa-sun', isDark);
                themeIcon.classList.toggle('fa-moon', !isDark);
            };

            // Set initial icon state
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