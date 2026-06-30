<?php
require_once '../backend/php/config.php';
require_once BASE_PATH . '/backend/php/functions.php';

// Admin auth check
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../admin_login.php');
    exit();
}

$scholarships = [];
$db_error = null;
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT * FROM scholarships ORDER BY deadline ASC");
    $scholarships = $stmt->fetchAll();
} catch (PDOException $e) {
    // If the table doesn't exist, we'll show an error message on the page.
    $db_error = "Database error: " . $e->getMessage() . ". Please ensure the 'scholarships' table exists by running the migration script.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Scholarships - Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="bg-dark text-white p-3" style="min-height: 100vh; width: 250px;">
            <h4>Admin Panel</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a href="../admin_dashboard.php" class="nav-link text-white">Dashboard</a></li>
                <li class="nav-item"><a href="government_exams.php" class="nav-link text-white">Govt Exams</a></li>
                <li class="nav-item"><a href="scholarships.php" class="nav-link text-white active">Scholarships</a></li>
                <!-- Add other links as needed -->
            </ul>
        </div>

        <div class="flex-grow-1 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manage Scholarships</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scholarshipModal" onclick="resetForm()">
                    <i class="fas fa-plus"></i> Add New Scholarship
                </button>
            </div>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>
            <?php if ($db_error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($db_error); ?></div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Provider</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($scholarships)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center p-4">
                                            <p class="mb-1 fw-bold">No scholarships have been added yet.</p>
                                            <p class="text-muted mb-0">Click the "Add New Scholarship" button above to get started.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($scholarships as $scholarship): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($scholarship['scholarship_name']); ?></td>
                                            <td><?php echo htmlspecialchars($scholarship['provider'] ?? 'N/A'); ?></td>
                                            <td><?php echo $scholarship['deadline'] ? date('d M Y', strtotime($scholarship['deadline'])) : 'N/A'; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $scholarship['is_active'] ? 'success' : 'secondary'; ?>">
                                                    <?php echo $scholarship['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-info" onclick='viewScholarship(<?php echo json_encode($scholarship); ?>)'>
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                                <button class="btn btn-sm btn-warning" onclick='editScholarship(<?php echo json_encode($scholarship); ?>)'>
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <form action="../backend/php/admin_scholarships_handler.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo $scholarship['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="scholarshipModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="../backend/php/admin_scholarships_handler.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Add New Scholarship</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="id" id="scholarshipId">

                        <div class="mb-3"><label class="form-label">Scholarship Name</label><input type="text" class="form-control" name="scholarship_name" id="scholarshipName" required></div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Provider</label><input type="text" class="form-control" name="provider" id="provider"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Amount</label><input type="text" class="form-control" name="amount" id="amount" placeholder="e.g., INR 50,000"></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Deadline</label><input type="date" class="form-control" name="deadline" id="deadline"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Status</label><select class="form-select" name="is_active" id="isActive"><option value="1">Active</option><option value="0">Inactive</option></select></div>
                        </div>
                        <div class="mb-3"><label class="form-label">Official Website URL</label><input type="url" class="form-control" name="official_website_url" id="websiteUrl"></div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" id="description" rows="3"></textarea></div>
                        <div class="mb-3"><label class="form-label">Eligibility Criteria</label><textarea class="form-control" name="eligibility_criteria" id="eligibility" rows="3"></textarea></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Scholarship</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Modal -->
    <div class="modal fade" id="viewScholarshipModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewScholarshipName">Scholarship Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Provider:</strong> <span id="viewProvider"></span></p>
                    <p><strong>Amount:</strong> <span id="viewAmount"></span></p>
                    <p><strong>Deadline:</strong> <span id="viewDeadline"></span></p>
                    <p><strong>Status:</strong> <span id="viewIsActive"></span></p>
                    <p><strong>Website:</strong> <a id="viewWebsiteUrl" href="#" target="_blank"></a></p>
                    <hr>
                    <h6>Description</h6>
                    <p id="viewDescription" style="white-space: pre-wrap;"></p>
                    <hr>
                    <h6>Eligibility Criteria</h6>
                    <p id="viewEligibility" style="white-space: pre-wrap;"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetForm() {
            document.getElementById('modalTitle').innerText = 'Add New Scholarship';
            document.getElementById('formAction').value = 'create';
            document.getElementById('scholarshipId').value = '';
            document.getElementById('scholarshipName').value = '';
            document.getElementById('provider').value = '';
            document.getElementById('amount').value = '';
            document.getElementById('deadline').value = '';
            document.getElementById('isActive').value = '1';
            document.getElementById('websiteUrl').value = '';
            document.getElementById('description').value = '';
            document.getElementById('eligibility').value = '';
        }

        function editScholarship(scholarship) {
            document.getElementById('modalTitle').innerText = 'Edit Scholarship';
            document.getElementById('formAction').value = 'update';
            document.getElementById('scholarshipId').value = scholarship.id;
            document.getElementById('scholarshipName').value = scholarship.scholarship_name;
            document.getElementById('provider').value = scholarship.provider;
            document.getElementById('amount').value = scholarship.amount;
            document.getElementById('deadline').value = scholarship.deadline;
            document.getElementById('isActive').value = scholarship.is_active;
            document.getElementById('websiteUrl').value = scholarship.official_website_url;
            document.getElementById('description').value = scholarship.description;
            document.getElementById('eligibility').value = scholarship.eligibility_criteria;
            
            var myModal = new bootstrap.Modal(document.getElementById('scholarshipModal'));
            myModal.show();
        }

        function viewScholarship(scholarship) {
            document.getElementById('viewScholarshipName').textContent = scholarship.scholarship_name;
            document.getElementById('viewProvider').textContent = scholarship.provider || 'N/A';
            document.getElementById('viewAmount').textContent = scholarship.amount || 'N/A';
            document.getElementById('viewDeadline').textContent = scholarship.deadline ? new Date(scholarship.deadline + 'T00:00:00').toLocaleDateString() : 'N/A';
            document.getElementById('viewIsActive').innerHTML = scholarship.is_active == 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';
            
            const websiteLink = document.getElementById('viewWebsiteUrl');
            const websiteP = websiteLink.parentElement;
            if(scholarship.official_website_url) {
                websiteLink.href = scholarship.official_website_url;
                websiteLink.textContent = scholarship.official_website_url;
                websiteP.style.display = 'block';
            } else {
                websiteP.style.display = 'none';
            }

            document.getElementById('viewDescription').textContent = scholarship.description || 'No description provided.';
            document.getElementById('viewEligibility').textContent = scholarship.eligibility_criteria || 'No eligibility criteria provided.';
            
            var viewModal = new bootstrap.Modal(document.getElementById('viewScholarshipModal'));
            viewModal.show();
        }
    </script>
</body>
</html>