<?php
require_once '../backend/php/admin_auth_middleware.php'; // Protect this page
$search_query = $_GET['search'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Admin Dashboard</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }
        .student-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .student-table th, .student-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
            vertical-align: middle;
        }
        .student-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            color: #333;
        }
        .student-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .student-table tr:hover {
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
        .search-form button:hover {
            background-color: #218838;
        }
        .no-records {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1002; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
        }
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto; /* 15% from the top and centered */
            padding: 20px;
            border: 1px solid #888;
            width: 80%; /* Could be more or less, depending on screen size */
            max-width: 500px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
        }
        .close-button {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close-button:hover,
        .close-button:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }
        .modal-buttons {
            text-align: right;
            margin-top: 20px;
        }
        .modal-buttons button {
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include '../frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include '../frontend/includes/admin_header.php'; ?>
            <main class="admin-content">
                <h1 class="dashboard-title">Manage Students</h1>

                <form id="searchForm" class="search-form">
                    <input type="text" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit"><i class="fas fa-search"></i> Search</button>
                </form>

                <div id="alert-container"></div>

                <div class="table-container">
                    <table class="student-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Registration Date</th>
                                <th>Parent Email</th>
                                <th>Parent Link Status</th>
                                <th>Account Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="student-table-body">
                            <!-- Student rows will be inserted here by JavaScript -->
                        </tbody>
                    </table>
                    <p id="no-records-message" class="no-records" style="display: none;">No students found.</p>
                </div>
            </main>
        </div>
    </div>

    <!-- Deactivation Confirmation Modal -->
    <div id="deactivateConfirmModal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal('deactivateConfirmModal')">&times;</span>
            <h2>Confirm Deactivation</h2>
            <p>Are you sure you want to deactivate student <strong id="deactivate-student-name"></strong> (ID: <strong id="deactivate-student-id"></strong>)?</p>
            <p>Deactivating an account will mark the user as inactive, but will NOT delete their data.</p>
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
            <p>Are you sure you want to reset the password for <strong id="reset-student-name"></strong>?</p>
            <p>The password will be reset to the system default: <strong>Student@123</strong></p>
            <div class="modal-buttons">
                <button onclick="closeModal('resetPasswordModal')">Cancel</button>
                <button class="view" id="confirmResetBtn">Reset Password</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            fetchStudents();

            const searchForm = document.getElementById('searchForm');
            searchForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const searchTerm = searchForm.querySelector('input[name="search"]').value;
                fetchStudents(searchTerm);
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

        function fetchStudents(searchTerm = '') {
            let url = `../backend/php/admin-student-handler.php?action=fetch_all`;
            if (searchTerm) {
                url = `../backend/php/admin-student-handler.php?action=search&search=${encodeURIComponent(searchTerm)}`;
            }

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    const tableBody = document.getElementById('student-table-body');
                    const noRecordsMessage = document.getElementById('no-records-message');
                    const studentTable = document.querySelector('.student-table');
                    tableBody.innerHTML = ''; // Clear existing rows

                    if (data.success && data.students.length > 0) {
                        noRecordsMessage.style.display = 'none';
                        studentTable.style.display = '';
                        data.students.forEach(student => {
                            const row = document.createElement('tr');
                            const parentEmail = student.parent_email ? student.parent_email : 'N/A';
                            const parentLinkStatus = student.parent_email 
                                ? `<span class="badge bg-success">Linked</span>` 
                                : `<span class="badge bg-secondary">Not Linked</span>`;
                            const accountStatus = student.is_active == 1 
                                ? `<span class="badge bg-info">Active</span>` 
                                : `<span class="badge bg-warning">Inactive</span>`;
                            
                            row.innerHTML = `
                                <td>${student.id}</td>
                                <td>${student.name}</td>
                                <td>${student.email}</td>
                                <td>${new Date(student.registration_date).toLocaleDateString()}</td>
                                <td>${parentEmail}</td>
                                <td>${parentLinkStatus}</td>
                                <td>${accountStatus}</td>
                                <td class="actions">
                                    <button class="view" onclick="viewStudentDetails(${student.id})"><i class="fas fa-eye"></i> View</button>
                                    <button class="reset-pw" onclick="confirmResetPassword(${student.id}, '${student.name}')"><i class="fas fa-key"></i> Reset PW</button>
                                    <button class="deactivate" onclick="confirmDeactivateStudent(${student.id}, '${student.name}')"><i class="fas fa-user-slash"></i> Deactivate</button>
                                </td>
                            `;
                            tableBody.appendChild(row);
                        });
                    } else {
                        noRecordsMessage.style.display = 'block';
                        studentTable.style.display = 'none';
                        if (!data.success && data.message) {
                            noRecordsMessage.textContent = data.message;
                        } else {
                            noRecordsMessage.textContent = 'No students found.';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error fetching students:', error);
                    noRecordsMessage.style.display = 'block';
                    noRecordsMessage.textContent = 'Failed to load students. Please try again later.';
                    document.querySelector('.student-table').style.display = 'none';
                });
        }

        function viewStudentDetails(studentId) {
            // Redirect to a read-only student details page
            window.location.href = `view_student.php?student_id=${studentId}`;
        }

        function confirmDeactivateStudent(studentId, studentName) {
            document.getElementById('deactivate-student-id').textContent = studentId;
            document.getElementById('deactivate-student-name').textContent = studentName;
            document.getElementById('confirmDeactivateBtn').onclick = function() {
                deactivateStudent(studentId);
            };
            document.getElementById('deactivateConfirmModal').style.display = "block";
        }

        function deactivateStudent(studentId) {
            fetch('../backend/php/admin-student-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=deactivate&student_id=' + studentId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Student account deactivated successfully!');
                    closeModal('deactivateConfirmModal');
                    fetchStudents(); // Refresh the student list
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => { showAlert('An error occurred during deactivation.', 'danger'); });
        }

        function confirmResetPassword(studentId, studentName) {
            document.getElementById('reset-student-name').textContent = studentName;
            document.getElementById('confirmResetBtn').onclick = function() {
                resetPassword(studentId);
            };
            document.getElementById('resetPasswordModal').style.display = "block";
        }

        function resetPassword(studentId) {
            fetch('../backend/php/admin-student-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=reset_password&student_id=' + studentId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Password reset to <strong>Student@123</strong> successfully!');
                    closeModal('resetPasswordModal');
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => { showAlert('An error occurred during password reset.', 'danger'); });
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = "none";
        }
    </script>
</body>
</html>