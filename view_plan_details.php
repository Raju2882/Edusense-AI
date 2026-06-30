<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// 1. Authentication: Ensure the user is a logged-in student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$student_id = $_SESSION['user_id'];

// 2. Input Validation: Get and validate the plan_id from the URL
$plan_id = filter_input(INPUT_GET, 'plan_id', FILTER_VALIDATE_INT);
if (!$plan_id) {
    $_SESSION['plan_message'] = ['type' => 'danger', 'text' => 'Invalid study plan ID.'];
    redirect('my_study_plan.php');
}

$pdo = getDBConnection();

// 3. Authorization & Data Fetching: Get plan details and verify ownership
$stmt_plan = $pdo->prepare(
    "SELECT * FROM study_plans WHERE id = ? AND student_id = ?"
);
$stmt_plan->execute([$plan_id, $student_id]);
$plan = $stmt_plan->fetch();

if (!$plan) {
    // Plan not found or it doesn't belong to this student
    $_SESSION['plan_message'] = ['type' => 'danger', 'text' => 'Study plan not found or you do not have permission to view it.'];
    redirect('my_study_plan.php');
}

// 4. Fetch associated tasks for this plan
$stmt_tasks = $pdo->prepare(
    "SELECT * FROM study_plan_tasks WHERE plan_id = ? ORDER BY id ASC"
);
$stmt_tasks->execute([$plan_id]);
$tasks = $stmt_tasks->fetchAll();

$page_title = 'Study Plan Details';
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-12">
            <!-- Plan Header -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h1 class="card-title"><?php echo htmlspecialchars($plan['exam_name']); ?></h1>
                    <p class="text-muted">
                        <strong>Exam Date:</strong> <?php echo date('d M, Y', strtotime($plan['exam_date'])); ?> |
                        <strong>Daily Hours:</strong> <?php echo htmlspecialchars($plan['daily_study_hours']); ?>
                    </p>
                    <a href="my_study_plan.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to All Plans
                    </a>
                </div>
            </div>

            <!-- Tasks List -->
            <div class="card shadow-sm">
                <div class="card-header">
                    <h4 class="mb-0">Plan Tasks</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($tasks)): ?>
                        <p class="text-center text-muted">No tasks have been generated for this plan yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th>Task Title</th>
                                        <th>Description</th>
                                        <th style="width: 15%;">Status</th>
                                        <th style="width: 15%;" class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $index => $task): ?>
                                        <tr id="task-row-<?php echo $task['id']; ?>">
                                            <td><?php echo $index + 1; ?></td>
                                            <td><?php echo htmlspecialchars($task['title']); ?></td>
                                            <td><?php echo htmlspecialchars($task['description']); ?></td>
                                            <td class="status-cell">
                                                <span class="badge bg-<?php echo $task['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($task['status']); ?>
                                                </span>
                                            </td>
                                            <td class="action-cell text-center">
                                                <?php if ($task['status'] !== 'completed'): ?>
                                                    <button class="btn btn-sm btn-success mark-complete-btn" data-task-id="<?php echo $task['id']; ?>">Mark Complete</button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>

<script>
document.addEventListener('click', function(event) {
    if (event.target.classList.contains('mark-complete-btn')) {
        const button = event.target;
        const taskId = button.dataset.taskId;

        const formData = new FormData();
        formData.append('task_id', taskId);

        fetch('<?php echo BASE_URL; ?>/backend/php/update-task-status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const row = document.getElementById('task-row-' + taskId);
                if (row) {
                    // Update status badge
                    const statusCell = row.querySelector('.status-cell');
                    statusCell.innerHTML = '<span class="badge bg-success">Completed</span>';

                    // Remove the button
                    const actionCell = row.querySelector('.action-cell');
                    actionCell.innerHTML = '';
                }
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error marking task as complete:', error);
            alert('An error occurred. Please try again.');
        });
    }
});
</script>