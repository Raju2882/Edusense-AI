<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$pdo = getDBConnection();
$student_id = $_SESSION['user_id'];

// Fetch pending parent link requests
$stmt_requests = $pdo->prepare(
    "SELECT psl.id AS link_id, p.name AS parent_name 
     FROM parent_student_link psl 
     JOIN parents p ON psl.parent_id = p.id 
     WHERE psl.student_id = ? AND psl.status = 'pending'"
);
$stmt_requests->execute([$student_id]);
$parent_requests = $stmt_requests->fetchAll();

$page_title = 'Parent Link Requests';
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-lg p-4">
                <h1 class="text-center text-primary mb-4">Parent Link Requests</h1>

                <?php if (!empty($parent_requests)): ?>
                    <p class="text-center text-muted mb-4">You have pending requests from parents who wish to link with your account. Please review them below.</p>
                    <?php foreach ($parent_requests as $request): ?>
                        <div class="request-item card mb-3 p-3 shadow-sm">
                            <p class="mb-2"><strong><?php echo htmlspecialchars($request['parent_name']); ?></strong> wants to link with your account.</p>
                            <form action="<?php echo BASE_URL; ?>/backend/php/update-link-request.php" method="POST" class="d-flex justify-content-end gap-2">
                                <input type="hidden" name="link_id" value="<?php echo $request['link_id']; ?>">
                                <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
                                <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">Reject</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center text-muted mb-4">You currently have no pending parent link requests.</p>
                <?php endif; ?>

                <hr class="my-4">

                <div class="card shadow-sm p-4 mb-4">
                    <h5 class="text-center mb-3">Approve Link with Code</h5>
                    <p class="text-muted text-center mb-3">If your parent has shared a unique link code, you can enter it below to approve the connection.</p>
                    <form action="<?php echo BASE_URL; ?>/backend/php/update-link-request.php" method="POST">
                        <div class="mb-3">
                            <label for="link_code_input" class="form-label visually-hidden">Enter Link Code</label>
                            <input type="text" class="form-control" id="link_code_input" name="link_code" placeholder="Enter the link code" required pattern="[a-fA-F0-9]{32}" title="Please enter a 32-character hexadecimal link code">
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="action" value="approve_by_code" class="btn btn-primary">Approve with Code</button>
                        </div>
                    </form>
                </div>

                <?php if (isset($_SESSION['link_update_message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['link_update_message']['type']; ?> mt-4">
                        <?php echo htmlspecialchars($_SESSION['link_update_message']['text']); ?>
                    </div>
                    <?php unset($_SESSION['link_update_message']); ?>
                <?php endif; ?>

                <div class="text-center mt-4">
                    <a href="<?php echo BASE_URL; ?>/student_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>
