<?php
require_once '../backend/php/config.php';
require_once '../backend/php/admin_auth_middleware.php'; // Ensures admin is logged in

$admin_name = htmlspecialchars($_SESSION['user_name']);

$resources = [];
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT * FROM resources ORDER BY created_at DESC");
    $resources = $stmt->fetchAll();
} catch (PDOException $e) {
    // error_log("Database error fetching resources: " . $e->getMessage());
    // Display error to admin
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Educational Resources - Admin</title>
    <link rel="stylesheet" href="../frontend/css/style.css">
    <link rel="stylesheet" href="../frontend/css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .table th, .table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
            vertical-align: middle;
        }
        .table th {
            background-color: #f2f2f2;
            font-weight: bold;
            color: #333;
        }
        .table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .table tr:hover {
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
        .form-group input[type="url"],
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
                <h1 class="page-title">Manage Educational Resources</h1>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">Resource <?php echo htmlspecialchars($_GET['success']); ?> successfully!</div>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">Error: <?php echo htmlspecialchars($_GET['error']); ?></div>
                <?php endif; ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Add New Resource</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo BASE_URL; ?>/backend/php/admin-resource-handler.php" method="POST">
                            <input type="hidden" name="action" value="add">
                            <div class="form-group">
                                <label for="title" class="form-label">Resource Title</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="form-group">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="url" class="form-label">URL (if external link)</label>
                                <input type="url" class="form-control" id="url" name="url">
                            </div>
                            <div class="form-group">
                                <label for="file_path" class="form-label">File Path (if internal file)</label>
                                <input type="text" class="form-control" id="file_path" name="file_path" placeholder="e.g., /uploads/my_document.pdf">
                                <div class="form-text">Provide either a URL or a File Path, not both.</div>
                            </div>
                            <div class="form-group">
                                <label for="resource_type" class="form-label">Resource Type</label>
                                <select class="form-select" id="resource_type" name="resource_type" required>
                                    <option value="" selected disabled>Select Type</option>
                                    <option value="PDF">PDF</option>
                                    <option value="Video">Video</option>
                                    <option value="Link">Link</option>
                                    <option value="Article">Article</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Add Resource</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">Existing Resources</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($resources)): ?>
                            <div class="alert alert-info text-center mb-0">No resources added yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Description</th>
                                            <th>Type</th>
                                            <th>Location</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($resources as $res): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($res['title']); ?></td>
                                                <td><?php echo htmlspecialchars(substr($res['description'], 0, 100)) . (strlen($res['description']) > 100 ? '...' : ''); ?></td>
                                                <td><?php echo htmlspecialchars($res['resource_type']); ?></td>
                                                <td>
                                                    <?php if (!empty($res['url'])): ?>
                                                        <a href="<?php echo htmlspecialchars($res['url']); ?>" target="_blank">Link</a>
                                                    <?php elseif (!empty($res['file_path'])): ?>
                                                        File: <?php echo htmlspecialchars($res['file_path']); ?>
                                                    <?php else: ?>
                                                        N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <!-- Edit and Delete actions will likely use modals or separate pages -->
                                                    <button class="btn btn-sm btn-info edit-btn" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($res)); ?>)"><i class="fas fa-edit"></i> Edit</button>
                                                    <form action="<?php echo BASE_URL; ?>/backend/php/admin-resource-handler.php" method="POST" style="display:inline-block;">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $res['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this resource?');"><i class="fas fa-trash-alt"></i> Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit Resource Modal -->
    <div class="modal fade" id="editResourceModal" tabindex="-1" aria-labelledby="editResourceModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editResourceModalLabel">Edit Resource</h5>
            <button type="button" class="btn-close close-button" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form id="editResourceForm" action="<?php echo BASE_URL; ?>/backend/php/admin-resource-handler.php" method="POST">
              <input type="hidden" name="action" value="edit">
              <input type="hidden" id="edit-id" name="id">
              <div class="form-group">
                <label for="edit-title" class="form-label">Resource Title</label>
                <input type="text" class="form-control" id="edit-title" name="title" required>
              </div>
              <div class="form-group">
                <label for="edit-description" class="form-label">Description</label>
                <textarea class="form-control" id="edit-description" name="description" rows="3"></textarea>
              </div>
              <div class="form-group">
                <label for="edit-url" class="form-label">URL (if external link)</label>
                <input type="url" class="form-control" id="edit-url" name="url">
              </div>
              <div class="form-group">
                <label for="edit-file_path" class="form-label">File Path (if internal file)</label>
                <input type="text" class="form-control" id="edit-file_path" name="file_path" placeholder="e.g., /uploads/my_document.pdf">
                <div class="form-text">Provide either a URL or a File Path, not both.</div>
              </div>
              <div class="form-group">
                <label for="edit-resource_type" class="form-label">Resource Type</label>
                <select class="form-select" id="edit-resource_type" name="resource_type" required>
                  <option value="" disabled>Select Type</option>
                  <option value="PDF">PDF</option>
                  <option value="Video">Video</option>
                  <option value="Link">Link</option>
                  <option value="Article">Article</option>
                </select>
              </div>
              <div class="modal-buttons">
                <button type="button" class="btn btn-secondary close-button" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary">Save changes</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

<script>
    function openEditModal(resource) {
        document.getElementById('edit-id').value = resource.id;
        document.getElementById('edit-title').value = resource.title;
        document.getElementById('edit-description').value = resource.description;
        document.getElementById('edit-url').value = resource.url;
        document.getElementById('edit-file_path').value = resource.file_path;
        document.getElementById('edit-resource_type').value = resource.resource_type;
        // Manually show the modal as data-bs-toggle/target might not work directly with dynamic content
        var editModal = new bootstrap.Modal(document.getElementById('editResourceModal'));
        editModal.show();
    }

    // Generic function to close modals via close-button or backdrop click if needed
    document.querySelectorAll('.close-button').forEach(button => {
        button.addEventListener('click', function() {
            var modalElement = this.closest('.modal');
            var modalInstance = bootstrap.Modal.getInstance(modalElement);
            if (modalInstance) {
                modalInstance.hide();
            }
        });
    });

    document.getElementById('editResourceForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('<?php echo BASE_URL; ?>/backend/php/admin-resource-handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Resource updated successfully!');
                var editModal = bootstrap.Modal.getInstance(document.getElementById('editResourceModal'));
                editModal.hide();
                location.reload(); // Reload page to show updated list
            } else {
                alert('Error updating resource: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating the resource.');
        });
    });
</script>

<script src="<?php echo BASE_URL; ?>/frontend/js/admin_resources.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
</body>
</html>