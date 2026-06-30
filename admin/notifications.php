<?php
require_once '../backend/php/config.php';
require_once '../backend/php/functions.php'; // Required for getDBConnection
require_once '../backend/php/admin_auth_middleware.php'; // Check admin auth

$page_title = 'Send Notifications';

// Fetch recent notifications for history
$recent_notifications = [];
try {
    $pdo = getDBConnection();
    // Check if table exists to avoid fatal error on first load before migration
    $stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5");
    if ($stmt) {
        $recent_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // Table might not exist yet or connection failed
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Notifications - Admin Dashboard</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --admin-primary: #4e73df;
            --admin-success: #1cc88a;
            --admin-info: #36b9cc;
            --admin-warning: #f6c23e;
            --admin-danger: #e74a3b;
            --admin-gray: #858796;
        }

        .notification-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            background: #fff;
        }

        .card-header-custom {
            background-color: #fff;
            border-bottom: 1px solid #e3e6f0;
            padding: 1.5rem;
            border-radius: 15px 15px 0 0 !important;
        }

        .card-header-custom h4 {
            color: var(--admin-primary);
            font-weight: 700;
            margin: 0;
        }

        .form-label {
            font-weight: 600;
            color: #4e5159;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d3e2;
        }

        .form-control:focus, .form-select:focus {
            border-color: #bac8f3;
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }

        .btn-primary {
            background-color: var(--admin-primary);
            border-color: var(--admin-primary);
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background-color: #2e59d9;
            transform: translateY(-1px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }

        .history-item {
            border: none;
            border-bottom: 1px solid #e3e6f0;
            padding: 1.25rem;
            transition: all 0.2s ease;
            display: flex;
            align-items: flex-start;
        }

        .history-item:hover {
            background-color: #f8f9fc;
        }

        .history-item:last-child { border-bottom: none; }

        .badge-type {
            text-transform: capitalize;
            border-radius: 6px;
            padding: 0.4em 0.6em;
        }

        .notif-icon-circle {
            height: 40px; width: 40px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin-right: 1rem; flex-shrink: 0;
        }
        .bg-notif-general { background-color: rgba(78, 115, 223, 0.1); color: var(--admin-primary); }
        .bg-notif-alert { background-color: rgba(231, 74, 59, 0.1); color: var(--admin-danger); }
        .bg-notif-update { background-color: rgba(28, 200, 138, 0.1); color: var(--admin-success); }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include BASE_PATH . '/frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include BASE_PATH . '/frontend/includes/admin_header.php'; ?>
            <main class="admin-content">
                <h1 class="dashboard-title mb-5">Notification Center</h1>
                
                <?php if (isset($_SESSION['notification_status'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['notification_status']['type']; ?> alert-dismissible fade show mb-4" role="alert">
                        <?php echo htmlspecialchars($_SESSION['notification_status']['message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['notification_status']); ?>
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Send Notification Form -->
                    <div class="col-lg-7">
                        <div class="card notification-card h-100">
                            <div class="card-header card-header-custom">
                                <h4 class="mb-0"><i class="fas fa-paper-plane me-2"></i> Compose Notification</h4>
                            </div>
                            <div class="card-body p-4">
                                <form action="<?php echo BASE_URL; ?>/backend/php/admin_send_notification.php" method="POST">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="recipient_group" class="form-label">Recipient Group</label>
                                            <select class="form-select" id="recipient_group" name="recipient_group" required onchange="toggleSpecificInput()">
                                                <option value="" disabled selected>Select Audience</option>
                                                <option value="all_students">📢 All Students</option>
                                                <option value="all_parents">👨‍👩‍👧 All Parents</option>
                                                <option value="specific_student">👤 Specific Student (by Email)</option>
                                                <option value="specific_parent">👤 Specific Parent (by Email)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="type" class="form-label">Notification Type</label>
                                            <select class="form-select" id="type" name="type">
                                                <option value="general">ℹ️ General Info</option>
                                                <option value="alert">⚠️ Important Alert</option>
                                                <option value="update">🚀 System Update</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mb-3" id="specific_email_div" style="display: none;">
                                        <label for="recipient_email" class="form-label">Recipient Email</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                            <input type="email" class="form-control" id="recipient_email" name="recipient_email" placeholder="Enter user's email address">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="subject" class="form-label">Subject</label>
                                        <input type="text" class="form-control" id="subject" name="subject" required placeholder="Brief summary of the notification">
                                    </div>

                                    <div class="mb-3">
                                        <label for="message" class="form-label">Message Content</label>
                                        <textarea class="form-control" id="message" name="message" rows="6" required placeholder="Type your full message here..."></textarea>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-paper-plane me-2"></i> Send Notification</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Notifications History -->
                    <div class="col-lg-5">
                        <div class="card notification-card h-100">
                            <div class="card-header bg-white border-bottom p-3">
                                <h5 class="mb-0 text-dark"><i class="fas fa-history me-2"></i> Recently Sent</h5>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recent_notifications)): ?>
                                    <div class="text-center p-5 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                                        <p>No notifications sent yet.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_notifications as $notif): ?>
                                            <div class="list-group-item history-item p-3">
                                                <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                                    <span class="badge bg-secondary badge-type"><?php echo htmlspecialchars($notif['notification_type']); ?></span>
                                                    <small class="text-muted"><?php echo date('M d, H:i', strtotime($notif['created_at'])); ?></small>
                                                </div>
                                                <h6 class="mb-1 text-truncate" title="<?php echo htmlspecialchars($notif['subject']); ?>"><?php echo htmlspecialchars($notif['subject']); ?></h6>
                                                <small class="text-muted">To: <?php echo ucfirst($notif['user_type']); ?> (ID: <?php echo $notif['user_id']; ?>)</small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSpecificInput() {
            const group = document.getElementById('recipient_group').value;
            const specificDiv = document.getElementById('specific_email_div');
            const emailInput = document.getElementById('recipient_email');

            if (group === 'specific_student' || group === 'specific_parent') {
                specificDiv.style.display = 'block';
                emailInput.setAttribute('required', 'required');
            } else {
                specificDiv.style.display = 'none';
                emailInput.removeAttribute('required');
                emailInput.value = '';
            }
        }
    </script>
</body>
</html>