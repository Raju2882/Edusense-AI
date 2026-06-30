<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Ensure parent is logged in
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect('login.php');
}

$page_title = 'Parent Notification Center';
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
    <!-- Custom CSS for Parent Notification (optional) -->
    <link rel="stylesheet" href="frontend/css/parent_notification.css">
    <style>
        .notification-container {
            max-width: 900px;
            margin: 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .notification-item {
            display: flex;
            align-items: flex-start;
            padding: 15px;
            border-bottom: 1px solid #eee;
            background-color: #f9f9f9;
            margin-bottom: 10px;
            border-radius: 5px;
            position: relative;
        }
        .notification-item.unread {
            background-color: #e6f7ff; /* Light blue for unread */
            border-left: 5px solid #2196f3;
        }
        .notification-item .icon {
            font-size: 1.8rem;
            margin-right: 15px;
            color: #555;
            flex-shrink: 0;
        }
        .notification-item.unread .icon {
            color: #2196f3;
        }
        .notification-content {
            flex-grow: 1;
        }
        .notification-content p {
            margin-bottom: 5px;
            line-height: 1.4;
        }
        .notification-content .message {
            font-weight: 500;
            color: #333;
        }
        .notification-content .time {
            font-size: 0.85rem;
            color: #888;
        }
        .notification-actions {
            margin-left: 20px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .notification-actions .form-check {
            margin-bottom: 5px;
        }
        .notification-item:last-child {
            border-bottom: none;
        }
        .no-notifications {
            text-align: center;
            color: #666;
            padding: 30px;
        }
    </style>
</head>
<body>

<div class="notification-container">
    <h2 class="mb-4 text-center">Your Notifications</h2>

    <?php if (isset($_SESSION['notification_message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['notification_message']['type']; ?>" role="alert">
            <?php echo htmlspecialchars($_SESSION['notification_message']['text']); ?>
        </div>
        <?php unset($_SESSION['notification_message']); ?>
    <?php endif; ?>

    <div class="d-flex justify-content-between mb-3">
        <div class="filter-options">
            <select id="notificationFilter" class="form-select">
                <option value="all">All Notifications</option>
                <option value="unread" selected>Unread</option>
                <option value="read">Read</option>
            </select>
        </div>
        <div class="action-buttons">
            <button class="btn btn-sm btn-outline-primary" id="markSelectedReadBtn">Mark Selected Read</button>
            <button class="btn btn-sm btn-outline-danger" id="deleteSelectedBtn">Delete Selected</button>
        </div>
    </div>

    <div id="notificationList">
        <!-- Notifications will be loaded here by JavaScript -->
        <p class="text-center text-muted">Loading notifications...</p>
    </div>

    <div class="text-center mt-4">
        <a href="parent_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS for Notifications -->
<script src="frontend/js/parent_notification.js"></script>
</body>
</html>

<?php
include 'frontend/includes/footer.php';
?>
