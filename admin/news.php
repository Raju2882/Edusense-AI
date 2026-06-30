<?php
// admin/news.php
require_once '../backend/php/config.php';
require_once '../backend/php/admin_auth_middleware.php'; // Ensures admin is logged in

$admin_name = htmlspecialchars($_SESSION['user_name']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Educational News & Announcements - Admin</title>
    <link rel="stylesheet" href="../frontend/css/style.css">
    <link rel="stylesheet" href="../frontend/css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }
        .news-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .news-table th, .news-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
            vertical-align: middle;
        }
        .news-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            color: #333;
        }
        .news-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .news-table tr:hover {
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
            max-width: 700px;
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
        .form-group textarea {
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
                <h1 class="dashboard-title">Manage Educational News & Announcements</h1>

                <div id="alert-messages" class="mb-3">
                    <!-- Dynamic alert messages will be inserted here -->
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Add New News Item</h5>
                    </div>
                    <div class="card-body">
                        <form id="addNewsForm">
                            <div class="form-group">
                                <label for="add-title" class="form-label">News Title</label>
                                <input type="text" class="form-control" id="add-title" name="title" required>
                            </div>
                            <div class="form-group">
                                <label for="add-content" class="form-label">Content</label>
                                <textarea class="form-control" id="add-content" name="content" rows="5" required></textarea>
                            </div>
                            <button type="submit" class="btn-login"><i class="fas fa-plus"></i> Add News Item</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">Existing News Items</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="news-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Content (Snippet)</th>
                                        <th>Published On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="news-table-body">
                                    <!-- News items will be inserted here by JavaScript -->
                                </tbody>
                            </table>
                            <p id="no-records-message" class="no-records" style="display: none;">No news items added yet.</p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit News Modal -->
    <div id="editNewsModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Edit News Item</h2>
            <form id="editNewsForm">
                <input type="hidden" name="id" id="edit-news-id">
                <div class="form-group">
                    <label for="edit-title" class="form-label">News Title</label>
                    <input type="text" class="form-control" id="edit-title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="edit-content" class="form-label">Content</label>
                    <textarea class="form-control" id="edit-content" name="content" rows="5" required></textarea>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn-login" onclick="closeModal('editNewsModal')">Cancel</button>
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
            <p>Are you sure you want to delete news item: <strong id="delete-news-title"></strong> (ID: <span id="delete-news-id"></span>)?</p>
            <p>This action cannot be undone.</p>
            <div class="modal-buttons">
                <button class="btn-login" onclick="closeModal('deleteConfirmModal')">Cancel</button>
                <button class="btn-login delete" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            fetchNews();

            document.getElementById('addNewsForm').addEventListener('submit', addNews);
            document.getElementById('editNewsForm').addEventListener('submit', editNews);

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

        function fetchNews() {
            fetch('../backend/php/admin-news-handler.php?action=fetch_all')
                .then(response => response.json())
                .then(data => {
                    const tableBody = document.getElementById('news-table-body');
                    const noRecordsMessage = document.getElementById('no-records-message');
                    const newsTable = document.querySelector('.news-table');
                    tableBody.innerHTML = ''; // Clear existing rows

                    if (data.success && data.news_items.length > 0) {
                        noRecordsMessage.style.display = 'none';
                        newsTable.style.display = '';
                        data.news_items.forEach(news => {
                            const row = document.createElement('tr');
                            const snippet = news.content.length > 100 ? news.content.substring(0, 100) + '...' : news.content;
                            const formattedDate = new Date(news.created_at).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
                            
                            row.innerHTML = `
                                <td>${news.id}</td>
                                <td>${news.title}</td>
                                <td>${snippet}</td>
                                <td>${formattedDate}</td>
                                <td class="actions">
                                    <button onclick='openEditModal(${JSON.stringify(news)})'><i class="fas fa-edit"></i> Edit</button>
                                    <button class="delete" onclick="confirmDeleteNews(${news.id}, 
                                        `${news.title}`
                                    )"><i class="fas fa-trash-alt"></i> Delete</button>
                                </td>
                            `;
                            tableBody.appendChild(row);
                        });
                    } else {
                        noRecordsMessage.style.display = 'block';
                        newsTable.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Error fetching news:', error);
                    const tableBody = document.getElementById('news-table-body');
                    const newsTable = document.querySelector('.news-table');
                    const noRecordsMessage = document.getElementById('no-records-message');
                    
                    tableBody.innerHTML = '';
                    newsTable.style.display = 'none';
                    noRecordsMessage.style.display = 'block';
                    noRecordsMessage.textContent = 'Failed to load news items. Please try again later.';
                });
        }

        function showAlert(message, type = 'success') {
            const alertMessages = document.getElementById('alert-messages');
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`; // Assuming Bootstrap alert styles
            alertDiv.textContent = message;
            alertMessages.appendChild(alertDiv);
            setTimeout(() => alertDiv.remove(), 5000); // Remove after 5 seconds
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = "none";
        }

        function addNews(event) {
            event.preventDefault();
            const form = document.getElementById('addNewsForm');
            const formData = new FormData(form);
            formData.append('action', 'add');

            fetch('../backend/php/admin-news-handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    form.reset();
                    fetchNews(); // Refresh the list
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while adding the news item.', 'danger');
            });
        }

        function openEditModal(news) {
            document.getElementById('edit-news-id').value = news.id;
            document.getElementById('edit-title').value = news.title;
            document.getElementById('edit-content').value = news.content;
            document.getElementById('editNewsModal').style.display = "block";
        }

        function editNews(event) {
            event.preventDefault();
            const form = document.getElementById('editNewsForm');
            const formData = new FormData(form);
            formData.append('action', 'update');

            fetch('../backend/php/admin-news-handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeModal('editNewsModal');
                    fetchNews(); // Refresh the list
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while updating the news item.', 'danger');
            });
        }

        function confirmDeleteNews(newsId, newsTitle) {
            document.getElementById('delete-news-id').textContent = newsId;
            document.getElementById('delete-news-title').textContent = newsTitle;
            document.getElementById('confirmDeleteBtn').onclick = function() {
                deleteNews(newsId);
            };
            document.getElementById('deleteConfirmModal').style.display = "block";
        }

        function deleteNews(newsId) {
            fetch('../backend/php/admin-news-handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=delete&id=' + newsId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    closeModal('deleteConfirmModal');
                    fetchNews(); // Refresh the list
                } else {
                    showAlert('Error deleting news item: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred during deletion.', 'danger');
            });
        }
    </script>
</body>
</html>