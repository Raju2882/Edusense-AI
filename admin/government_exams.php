<?php
require_once '../backend/php/config.php';
require_once BASE_PATH . '/backend/php/functions.php';

// Check if the user is logged in as an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../admin_login.php');
    exit();
}

$exams = [];
$db_error = null;
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT * FROM government_exams ORDER BY exam_date ASC");
    $exams = $stmt->fetchAll();
} catch (PDOException $e) {
    $db_error = "Database Error: " . $e->getMessage() . ". Please ensure the database schema is correct. You may need to run a migration or fix script.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Government Exams - EduSense AI</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar Placeholder (Assuming standard admin sidebar structure) -->
        <div class="bg-dark text-white p-3" style="min-height: 100vh; width: 250px;">
            <h4>Admin Panel</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a href="../admin_dashboard.php" class="nav-link text-white">Dashboard</a></li>
                <li class="nav-item"><a href="government_exams.php" class="nav-link text-white active">Govt Exams</a></li>
                <!-- Add other links as needed -->
            </ul>
        </div>

        <div class="flex-grow-1 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manage Government Exams</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#examModal" onclick="resetForm()">
                    <i class="fas fa-plus"></i> Add New Exam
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
                                    <th>ID</th>
                                    <th>Exam Name</th>
                                    <th>Exam Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($exams) && !$db_error): ?>
                                    <tr><td colspan="5" class="text-center">No exams found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($exams as $exam): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($exam['id'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($exam['exam_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo date('d M Y', strtotime($exam['exam_date'] ?? '')); ?></td>
                                            <td>
                                                <?php
                                                    $status = $exam['status'] ?? 'unknown';
                                                    $badge_class = 'secondary';
                                                    if ($status === 'active') $badge_class = 'success';
                                                    elseif ($status === 'upcoming') $badge_class = 'info';
                                                ?>
                                                <span class="badge bg-<?php echo $badge_class; ?>">
                                                    <?php echo ucfirst($status); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-warning" onclick='editExam(<?php echo json_encode($exam); ?>)'>
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form action="../backend/php/admin_government_exams_handler.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this exam?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo $exam['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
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
    <div class="modal fade" id="examModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="../backend/php/admin_government_exams_handler.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Add New Exam</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="id" id="examId">

                        <div class="mb-3">
                            <label class="form-label">Exam Name</label>
                            <input type="text" class="form-control" name="exam_name" id="examName" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Exam Date</label>
                                <input type="date" class="form-control" name="exam_date" id="examDate" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" id="examStatus">
                                    <option value="upcoming">Upcoming</option>
                                    <option value="active">Active</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Application Start Date</label>
                                <input type="date" class="form-control" name="application_start_date" id="appStartDate">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Application End Date</label>
                                <input type="date" class="form-control" name="application_end_date" id="appEndDate">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Official Website URL</label>
                            <input type="url" class="form-control" name="official_website_url" id="websiteUrl">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Eligibility Criteria</label>
                            <textarea class="form-control" name="eligibility_criteria" id="eligibility" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Exam</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetForm() {
            document.getElementById('modalTitle').innerText = 'Add New Exam';
            document.getElementById('formAction').value = 'create';
            document.getElementById('examId').value = '';
            document.getElementById('examName').value = '';
            document.getElementById('examDate').value = '';
            document.getElementById('examStatus').value = 'upcoming';
            document.getElementById('appStartDate').value = '';
            document.getElementById('appEndDate').value = '';
            document.getElementById('websiteUrl').value = '';
            document.getElementById('description').value = '';
            document.getElementById('eligibility').value = '';
        }

        function editExam(exam) {
            document.getElementById('modalTitle').innerText = 'Edit Exam';
            document.getElementById('formAction').value = 'update';
            document.getElementById('examId').value = exam.id || '';
            document.getElementById('examName').value = exam.exam_name || '';
            document.getElementById('examDate').value = exam.exam_date || '';
            document.getElementById('examStatus').value = exam.status || 'upcoming';
            document.getElementById('appStartDate').value = exam.application_start_date || '';
            document.getElementById('appEndDate').value = exam.application_end_date || '';
            document.getElementById('websiteUrl').value = exam.official_website_url || '';
            document.getElementById('description').value = exam.description || '';
            document.getElementById('eligibility').value = exam.eligibility_criteria || '';
            
            var myModal = new bootstrap.Modal(document.getElementById('examModal'));
            myModal.show();
        }
    </script>
</body>
</html>