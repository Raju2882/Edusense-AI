<?php
require_once '../backend/php/admin_auth_middleware.php'; // Protect this page
require_once '../backend/php/config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Parents - Admin Dashboard</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }
        .parent-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .parent-table th, .parent-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
            vertical-align: middle;
        }
        .parent-table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .parent-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .parent-table tr:hover {
            background-color: #f1f1f1;
        }
        .actions button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.2s ease;
            margin-right: 5px;
            margin-bottom: 5px;
        }
        .actions button.view { background-color: #17a2b8; }
        .actions button.deactivate { background-color: #dc3545; }
        .actions button.reset-pw { background-color: #ffc107; color: #212529; }

        .badge { padding: 5px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .bg-success { background-color: #28a745; color: white; }
        .bg-secondary { background-color: #6c757d; color: white; }
        .bg-warning { background-color: #ffc107; color: #212529; }
        .bg-info { background-color: #17a2b8; color: white; }

        .actions button:hover {
            opacity: 0.9;
        }
        .no-records {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .search-form input[type="text"] {
            flex-grow: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .search-form button {
            padding: 10px 15px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Assuming a sidebar include file exists -->
        <?php include '../frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include '../frontend/includes/admin_header.php'; ?>
            <main class="admin-content">
                <h1 class="dashboard-title">Manage Parents</h1>

                <form id="searchForm" class="search-form">
                    <input type="text" name="search" placeholder="Search by name or email...">
                    <button type="submit"><i class="fas fa-search"></i> Search</button>
                </form>

                <div id="alert-container"></div>

                <div class="table-container">
                    <table class="parent-table">
                        <thead>
                            <tr>
                                <th>Parent ID</th>
                                <th>Parent Name</th>
                                <th>Email</th>
                                <th>Registration Date</th>
                                <th>Linked Students</th>
                                <th>Link Status</th>
                                <th>Account Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="parent-table-body">
                            <!-- Rows will be inserted by JavaScript -->
                        </tbody>
                    </table>
                    <p id="no-records-message" class="no-records" style="display: none;">No parents found.</p>
                </div>
            </main>
        </div>
    </div>

    <!-- Deactivation Confirmation Modal -->
    <div id="deactivateConfirmModal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal('deactivateConfirmModal')">&times;</span>
            <h2>Confirm Deactivation</h2>
            <p>Are you sure you want to deactivate parent <strong id="deactivate-parent-name"></strong> (ID: <strong id="deactivate-parent-id"></strong>)?</p>
            <p>Deactivating an account will revoke their login access, but will NOT delete their data.</p>
            <div class="modal-buttons">
                <button onclick="closeModal('deactivateConfirmModal')">Cancel</button>
                <button class="deactivate" id="confirmDeactivateBtn">Deactivate</button>
            </div>
        </div>
    </div>

    <!-- Password Reset Confirmation Modal -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal('resetPasswordModal')">&times;</span>
            <h2>Reset Password</h2>
            <p>Are you sure you want to reset the password for <strong id="reset-parent-name"></strong>?</p>
            <p>The password will be reset to the system default: <strong>Parent@123</strong></p>
            <div class="modal-buttons">
                <button onclick="closeModal('resetPasswordModal')">Cancel</button>
                <button class="view" id="confirmResetBtn">Reset Password</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchForm = document.getElementById('searchForm');
            
            // Function to parse URL parameters
            const urlParams = new URLSearchParams(window.location.search);
            const searchTermFromUrl = urlParams.get('search') || '';

            // Set the search input value from URL parameter
            if (searchTermFromUrl) {
                searchForm.querySelector('input[name="search"]').value = searchTermFromUrl;
            }
            
            fetchParents(searchTermFromUrl);

            searchForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const searchTerm = searchForm.querySelector('input[name="search"]').value;
                // Update URL without reloading the page to keep search term
                const newUrl = window.location.pathname + (searchTerm ? `?search=${encodeURIComponent(searchTerm)}` : '');
                history.pushState({ path: newUrl }, '', newUrl);
                fetchParents(searchTerm);
            });
        });

        function showAlert(message, type = 'success') {
            const container = document.getElementById('alert-container');
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} alert-dismissible fade show`;
            alert.style.padding = "10px";
            alert.style.marginBottom = "15px";
            alert.style.borderRadius = "5px";
            alert.innerHTML = message;
            container.appendChild(alert);
            setTimeout(() => alert.remove(), 5000);
        }

        function fetchParents(searchTerm = '') {
            let url = `../backend/php/admin-parent-handler.php?action=fetch_all`;
            if (searchTerm) {
                url += `&search=${encodeURIComponent(searchTerm)}`;
            }

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    const tableBody = document.getElementById('parent-table-body');
                    const noRecordsMessage = document.getElementById('no-records-message');
                    tableBody.innerHTML = ''; // Clear

                    if (data.success && data.parents.length > 0) {
                        noRecordsMessage.style.display = 'none';
                        document.querySelector('.parent-table').style.display = '';
                        data.parents.forEach(parent => {
                            const row = document.createElement('tr');

                            const linkStatus = parent.link_status === 'Active' 
                                ? `<span class="badge bg-success">Active</span>` 
                                : (parent.link_status === 'Pending' 
                                    ? `<span class="badge bg-warning">Pending</span>` 
                                    : `<span class="badge bg-secondary">None</span>`);
                            
                            const accountStatus = parent.is_approved == 1 
                                ? `<span class="badge bg-info">Active</span>` 
                                : `<span class="badge bg-warning">Inactive</span>`;

                            row.innerHTML = `
                                <td>${parent.parent_id}</td>
                                <td>${parent.parent_name}</td>
                                <td>${parent.email}</td>
                                <td>${new Date(parent.registration_date).toLocaleDateString()}</td>
                                <td>${parent.linked_students_count}</td>
                                <td>${linkStatus}</td>
                                <td>${accountStatus}</td>
                                <td class="actions">
                                    <button class="view" onclick="viewParent(${parent.parent_id})"><i class="fas fa-eye"></i> View</button>
                                    <button class="reset-pw" onclick="confirmResetPassword(${parent.parent_id}, '${parent.parent_name}')"><i class="fas fa-key"></i> Reset PW</button>
                                    <button class="deactivate" onclick="confirmDeactivateParent(${parent.parent_id}, '${parent.parent_name}')"><i class="fas fa-user-slash"></i> Deactivate</button>
                                </td>
                            `;
                            tableBody.appendChild(row);
                        });
                    } else {
                        noRecordsMessage.style.display = 'block';
                        document.querySelector('.parent-table').style.display = 'none';
                        noRecordsMessage.textContent = searchTerm ? `No parents found matching "${searchTerm}".` : 'No parents found.';
                    }
                })
                .catch(error => {
                    console.error('Error fetching parents:', error);
                    document.getElementById('no-records-message').textContent = 'Failed to load parents.';
                });
        }

        function viewParent(parentId) {
            window.location.href = `view_parent.php?parent_id=${parentId}`;
        }

        function deactivateParent(parentId) {
            if (confirm('Are you sure you want to deactivate this parent account? This will revoke their login access.')) {
                const formData = new FormData();
                formData.append('action', 'deactivate');
                formData.append('parent_id', parentId);

                fetch('../backend/php/admin-parent-handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Parent account deactivated.');
                        const searchTerm = document.getElementById('searchForm').querySelector('input[name="search"]').value;
                        fetchParents(searchTerm); // Refresh the list
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred during deactivation.');
                });
            }
        }
    </script>
</body>
</html>
