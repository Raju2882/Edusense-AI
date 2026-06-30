<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$pdo = getDBConnection();
$student_id = $_SESSION['user_id'];

// Fetch connected parents
$stmt_connected_parents = $pdo->prepare(
    "SELECT p.id AS parent_id, p.name AS parent_name, p.email AS parent_email
     FROM parent_student_link psl
     JOIN parents p ON psl.parent_id = p.id
     WHERE psl.student_id = ? AND psl.status = 'linked'"
);
$stmt_connected_parents->execute([$student_id]);
$connected_parents = $stmt_connected_parents->fetchAll();

$page_title = 'Connected Parents';
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-lg p-4">
                <h1 class="text-center text-primary mb-4">My Connected Parents</h1>

                <?php if (!empty($connected_parents)): ?>
                    <p class="text-center text-muted mb-4">Here are the parents currently linked to your account.</p>
                    <ul class="list-group list-group-flush mb-4">
                        <?php foreach ($connected_parents as $parent): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <span><i class="fas fa-user-check me-2 text-success"></i> <strong><?php echo htmlspecialchars($parent['parent_name']); ?></strong></span><br>
                                    <small class="text-muted">ID: <?php echo htmlspecialchars($parent['parent_id']); ?></small><br>
                                    <small class="text-muted">Email: <?php echo htmlspecialchars($parent['parent_email']); ?></small>
                                </div>
                                <a href="<?php echo BASE_URL; ?>/parent_child_insights.php?parent_id=<?php echo $parent['parent_id']; ?>" class="btn btn-sm btn-outline-info">View Insights</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-center text-muted mb-4">You currently have no parents linked to your account.</p>
                    <p class="text-center text-muted">Parents can send a link request from their dashboard.</p>
                <?php endif; ?>
                
                <div class="text-center mt-4">
                    <a href="<?php echo BASE_URL; ?>/student_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>
