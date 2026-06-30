<?php
require_once '../backend/php/admin_auth_middleware.php';
require_once '../backend/php/config.php';

$parent_id = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : 0;

if ($parent_id === 0) {
    // Or redirect to the main parents list with an error message
    die("No parent ID provided.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Parent Details - Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Page-specific styles for view parent page */
        .detail-card { margin-bottom: 20px; }
        .detail-card h3 { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 15px; color: #2c3e50; }
        .detail-item { display: flex; margin-bottom: 10px; align-items: center; }
        .detail-item strong { width: 150px; color: #555; }
        .status-active, .status-approved { color: #27ae60; font-weight: bold; }
        .status-pending { color: #f39c12; font-weight: bold; }
        .status-rejected { color: #e74c3c; font-weight: bold; }
        .account-active { color: #27ae60; }
        .account-inactive { color: #c0392b; }
        .table-container { overflow-x: auto; }
        .detail-table { width: 100%; border-collapse: collapse; }
        .detail-table th, .detail-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .detail-table th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include '../frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include '../frontend/includes/admin_header.php'; ?>
            <main class="admin-content" id="main-content-area">
                <a href="parents.php" style="margin-bottom: 20px; display: inline-block;">&larr; Back to Manage Parents</a>
                <h1 id="page-title">Loading Parent Details...</h1>

                <!-- Profile Section -->
                <div id="profile-section" class="detail-card" style="display: none;">
                    <h3><i class="fas fa-user-circle"></i> Parent Profile</h3>
                    <div id="profile-details"></div>
                </div>

                <!-- Linked Students Section -->
                <div id="students-section" class="detail-card" style="display: none;">
                    <h3><i class="fas fa-users"></i> Linked Students</h3>
                    <div class="table-container">
                        <table class="detail-table">
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Student Name</th>
                                    <th>Student Email</th>
                                    <th>Link Status</th>
                                </tr>
                            </thead>
                            <tbody id="linked-students-body"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Notifications Section -->
                <div id="notifications-section" class="detail-card" style="display: none;">
                    <h3><i class="fas fa-bell"></i> Notification History</h3>
                    <div class="table-container">
                        <table class="detail-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Message</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="notifications-body"></tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const parentId = <?php echo $parent_id; ?>;
            fetchParentDetails(parentId);
        });

        function fetchParentDetails(parentId) {
            fetch(`../backend/php/admin-parent-handler.php?action=fetch_parent_details&parent_id=${parentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const details = data.details;
                        displayProfile(details.profile);
                        displayLinkedStudents(details.linked_students);
                        displayNotifications(details.notifications);
                    } else {
                        document.getElementById('page-title').textContent = 'Error';
                        document.getElementById('main-content-area').innerHTML += `<p class="error">${data.message}</p>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching details:', error);
                    document.getElementById('page-title').textContent = 'Error';
                    document.getElementById('main-content-area').innerHTML += '<p class="error">Could not load parent details.</p>';
                });
        }

        function displayProfile(profile) {
            document.getElementById('page-title').textContent = `Details for ${profile.name}`;
            const profileDetailsDiv = document.getElementById('profile-details');
            const accountStatus = profile.is_approved == 1 ? '<span class="account-active">Active</span>' : '<span class="account-inactive">Inactive</span>';

            profileDetailsDiv.innerHTML = `
                <div class="detail-item"><strong>Parent ID:</strong> ${profile.id}</div>
                <div class="detail-item"><strong>Name:</strong> ${profile.name}</div>
                <div class="detail-item"><strong>Email:</strong> ${profile.email}</div>
                <div class="detail-item"><strong>Registered On:</strong> ${new Date(profile.created_at).toLocaleDateString()}</div>
                <div class="detail-item"><strong>Account Status:</strong> ${accountStatus}</div>
            `;
            document.getElementById('profile-section').style.display = 'block';
        }

        function displayLinkedStudents(students) {
            const studentsBody = document.getElementById('linked-students-body');
            studentsBody.innerHTML = '';
            if (students.length > 0) {
                students.forEach(student => {
                    const statusClass = `status-${student.link_status.toLowerCase()}`;
                    const row = `
                        <tr>
                            <td>${student.id}</td>
                            <td>${student.name}</td>
                            <td>${student.email}</td>
                            <td><span class="${statusClass}">${student.link_status}</span></td>
                        </tr>
                    `;
                    studentsBody.innerHTML += row;
                });
            } else {
                studentsBody.innerHTML = '<tr><td colspan="4" style="text-align:center;">No students linked.</td></tr>';
            }
            document.getElementById('students-section').style.display = 'block';
        }

        function displayNotifications(notifications) {
            const notificationsBody = document.getElementById('notifications-body');
            notificationsBody.innerHTML = '';
            if (notifications.length > 0) {
                notifications.forEach(notification => {
                    const row = `
                        <tr>
                            <td>${new Date(notification.date_time).toLocaleString()}</td>
                            <td>${notification.type}</td>
                            <td>${notification.message}</td>
                            <td>${notification.status}</td>
                        </tr>
                    `;
                    notificationsBody.innerHTML += row;
                });
            } else {
                notificationsBody.innerHTML = '<tr><td colspan="4" style="text-align:center;">No notification history found.</td></tr>';
            }
            document.getElementById('notifications-section').style.display = 'block';
        }
    </script>
</body>
</html>
