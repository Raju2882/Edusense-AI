<?php
require_once '../backend/php/config.php';
require_once '../backend/php/admin_auth_middleware.php'; // Ensures admin is logged in
$search_query = $_GET['search'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Study Plans - Admin</title>
    <link rel="stylesheet" href="../frontend/css/style.css">
    <link rel="stylesheet" href="../frontend/css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }
        .study-plan-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .study-plan-table th, .study-plan-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
            vertical-align: middle;
        }
        .study-plan-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            color: #333;
        }
        .study-plan-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .study-plan-table tr:hover {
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
        .actions button.delete {
            background-color: #dc3545;
        }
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
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group textarea,
        .form-group select {
            width: calc(100% - 22px);
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include '../frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include '../frontend/includes/admin_header.php'; ?>
            <main class="admin-content">
                <h1 class="dashboard-title">Manage Student Study Plans</h1>

                <form id="searchForm" class="search-form">
                    <input type="text" name="search" placeholder="Search by student, subject, or task..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit"><i class="fas fa-search"></i> Search</button>
                </form>

                <div class="top-bar" style="display: flex; justify-content: flex-end; margin-bottom: 20px;">
                    <button class="btn-login" onclick="openAddModal()"><i class="fas fa-plus"></i> Add New Study Plan</button>
                </div>

                <div class="table-container">
                    <table class="study-plan-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student Name</th>
                                <th>Subject</th>
                                <th>Task</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="study-plan-table-body">
                            <!-- Study plan rows will be inserted here by JavaScript -->
                        </tbody>
                    </table>
                    <p id="no-records-message" class="no-records" style="display: none;">No study plans found.</p>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Study Plan Modal -->
    <div id="addStudyPlanModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Add New Study Plan</h2>
            <form id="addStudyPlanForm">
                <div class="form-group">
                    <label for="add-student-id">Student:</label>
                    <select id="add-student-id" name="student_id" required>
                        <!-- Options populated by JavaScript -->
                    </select>
                </div>
                <div class="form-group">
                    <label for="add-subject">Subject:</label>
                    <input type="text" id="add-subject" name="subject" required>
                </div>
                <div class="form-group">
                    <label for="add-task-description">Task Description:</label>
                    <textarea id="add-task-description" name="task_description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="add-due-date">Due Date:</label>
                    <input type="date" id="add-due-date" name="due_date" required>
                </div>
                <div class="form-group">
                    <label for="add-status">Status:</label>
                    <select id="add-status" name="status" required>
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="overdue">Overdue</option>
                    </select>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn-login" onclick="closeModal('addStudyPlanModal')">Cancel</button>
                    <button type="submit" class="btn-login">Create Plan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Study Plan Modal -->
    <div id="editStudyPlanModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit Study Plan</h2>
            <form id="editStudyPlanForm">
                <input type="hidden" id="edit-plan-id" name="id">
                <div class="form-group">
                    <label for="edit-student-id">Student:</label>
                    <select id="edit-student-id" name="student_id" required>
                        <!-- Options populated by JavaScript -->
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit-subject">Subject:</label>
                    <input type="text" id="edit-subject" name="subject" required>
                </div>
                <div class="form-group">
                    <label for="edit-task-description">Task Description:</label>
                    <textarea id="edit-task-description" name="task_description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="edit-due-date">Due Date:</label>
                    <input type="date" id="edit-due-date" name="due_date" required>
                </div>
                <div class="form-group">
                    <label for="edit-status">Status:</label>
                    <select id="edit-status" name="status" required>
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="overdue">Overdue</option>
                    </select>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn-login" onclick="closeModal('editStudyPlanModal')">Cancel</button>
                    <button type="submit" class="btn-login">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Confirm Deletion</h2>
            <p>Are you sure you want to delete study plan: <strong id="delete-plan-description"></strong> (ID: <span id="delete-plan-id"></span>)?</p>
            <p>This action cannot be undone.</p>
            <div class="modal-buttons">
                <button class="btn-login" onclick="closeModal('deleteConfirmModal')">Cancel</button>
                <button class="btn-login delete" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            fetchStudyPlans();
            fetchStudentsForDropdown('add-student-id');
            fetchStudentsForDropdown('edit-student-id');

            const searchForm = document.getElementById('searchForm');
            searchForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const searchTerm = searchForm.querySelector('input[name="search"]').value;
                fetchStudyPlans(searchTerm);
            });

            document.getElementById('addStudyPlanForm').addEventListener('submit', addStudyPlan);
            document.getElementById('editStudyPlanForm').addEventListener('submit', editStudyPlan);

            // Close buttons for modals
            var closeButtons = document.getElementsByClassName("close-button");
            for (let i = 0; i < closeButtons.length; i++) {
                closeButtons[i].onclick = function() {
                    closeModal(this.closest('.modal').id);
                }
            }
            // Close modal when clicking outside
            window.onclick = function(event) {
                if (event.target.classList.contains('modal')) {
                    closeModal(event.target.id);
                }
            }
        });

        function fetchStudyPlans(searchTerm = '') {
            let url = `../backend/php/admin-study-plan-handler.php?action=fetch_all`;
            if (searchTerm) {
                url += `&search=${encodeURIComponent(searchTerm)}`;
            }

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    const tableBody = document.getElementById('study-plan-table-body');
                    const noRecordsMessage = document.getElementById('no-records-message');
                    const studyPlanTable = document.querySelector('.study-plan-table');
                    tableBody.innerHTML = ''; // Clear existing rows

                    if (data.success && data.study_plans.length > 0) {
                        noRecordsMessage.style.display = 'none';
                        studyPlanTable.style.display = '';
                        data.study_plans.forEach(plan => {
                            const row = document.createElement('tr');
                            row.innerHTML = `
                                <td>${plan.id}</td>
                                <td>${plan.student_name}</td>
                                <td>${plan.subject}</td>
                                <td>${plan.task_description}</td>
                                <td>${plan.due_date}</td>
                                <td>${plan.status}</td>
                                <td class="actions">
                                    <button onclick='openEditModal(${JSON.stringify(plan)})'><i class="fas fa-edit"></i> Edit</button>
                                    <button class="delete" onclick="confirmDeleteStudyPlan(${plan.id}, ${JSON.stringify(plan.task_description)})"><i class="fas fa-trash-alt"></i> Delete</button>
                                </td>
                            `;
                            tableBody.appendChild(row);
                        });
                    } else {
                        noRecordsMessage.style.display = 'block';
                        studyPlanTable.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Error fetching study plans:', error);
                    const tableBody = document.getElementById('study-plan-table-body');
                    const studyPlanTable = document.querySelector('.study-plan-table');
                    const noRecordsMessage = document.getElementById('no-records-message');
                    
                    tableBody.innerHTML = '';
                    studyPlanTable.style.display = 'none';
                    noRecordsMessage.style.display = 'block';
                    noRecordsMessage.textContent = 'Failed to load study plans. Please try again later.';
                });
        }

        function fetchStudentsForDropdown(selectElementId) {
            fetch('../backend/php/admin-study-plan-handler.php?action=fetch_students_for_dropdown')
                .then(response => response.json())
                .then(data => {
                    const selectElement = document.getElementById(selectElementId);
                    selectElement.innerHTML = '<option value="">-- Select Student --</option>'; // Default option
                    if (data.success && data.students.length > 0) {
                        data.students.forEach(student => {
                            const option = document.createElement('option');
                            option.value = student.id;
                            option.textContent = `${student.name} (ID: ${student.id})`;
                            selectElement.appendChild(option);
                        });
                    }
                })
                .catch(error => console.error('Error fetching students for dropdown:', error));
        }

        function openAddModal() {
            document.getElementById('addStudyPlanForm').reset();
            document.getElementById('addStudyPlanModal').style.display = "block";
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = "none";
        }

        function addStudyPlan(event) {
            event.preventDefault();
            const form = document.getElementById('addStudyPlanForm');
            const formData = new FormData(form);
            formData.append('action', 'create');

            fetch('../backend/php/admin-study-plan-handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeModal('addStudyPlanModal');
                    fetchStudyPlans(); // Refresh the list
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while adding the study plan.');
            });
        }

        function openEditModal(plan) {
            document.getElementById('edit-plan-id').value = plan.id;
            document.getElementById('edit-student-id').value = plan.student_id;
            document.getElementById('edit-subject').value = plan.subject;
            document.getElementById('edit-task-description').value = plan.task_description;
            document.getElementById('edit-due-date').value = plan.due_date;
            document.getElementById('edit-status').value = plan.status;
            document.getElementById('editStudyPlanModal').style.display = "block";
        }

        function editStudyPlan(event) {
            event.preventDefault();
            const form = document.getElementById('editStudyPlanForm');
            const formData = new FormData(form);
            formData.append('action', 'update');

            fetch('../backend/php/admin-study-plan-handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeModal('editStudyPlanModal');
                    fetchStudyPlans(); // Refresh the list
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the study plan.');
            });
        }

        function confirmDeleteStudyPlan(planId, planDescription) {
            document.getElementById('delete-plan-id').textContent = planId;
            document.getElementById('delete-plan-description').textContent = planDescription;
            document.getElementById('confirmDeleteBtn').onclick = function() {
                deleteStudyPlan(planId);
            };
            document.getElementById('deleteConfirmModal').style.display = "block";
        }

        function deleteStudyPlan(planId) {
            fetch('../backend/php/admin-study-plan-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=delete&id=' + planId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Study plan deleted successfully!');
                    fetchStudyPlans(); // Refresh the list
                } else {
                    alert('Error deleting study plan: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred during deletion.');
            });
            closeModal('deleteConfirmModal');
        }
    </script>
</body>
</html>
