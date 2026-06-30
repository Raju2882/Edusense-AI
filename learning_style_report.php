<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$student_id = $_SESSION['user_id'];
$pdo = getDBConnection();

// Handle re-diagnosis request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['diagnose'])) {
    // Execute the Python script
    // NOTE: Ensure your web server has permissions and Python is in its PATH.
    // The path to the script is relative to this file's location.
    $command = 'python ' . realpath('backend/python/diagnose_style.py') . ' ' . escapeshellarg($student_id);
    $output = shell_exec($command);
    
    // Redirect with a message
    $_SESSION['flash_message'] = 'Your learning style is being re-analyzed. The result will be updated shortly.';
    redirect('learning_style_report.php');
}


// Fetch student's learning style
$stmt = $pdo->prepare(
    "SELECT s.learning_style_id, lsm.name, lsm.description 
     FROM students s
     LEFT JOIN learning_styles_map lsm ON s.learning_style_id = lsm.id
     WHERE s.id = ?"
);
$stmt->execute([$student_id]);
$learning_style = $stmt->fetch(PDO::FETCH_ASSOC);

$style_name = $learning_style['name'] ?? 'Not yet diagnosed';
$style_description = $learning_style['description'] ?? 'We don\'t have enough data to determine your learning style yet. Complete some study plans and focus sessions, and then try diagnosing your style.';

$page_title = 'Learning Style Report';
include 'frontend/includes/header.php';
?>

<div class="container mt-5">
    <div class="card">
        <div class="card-body text-center">
            <h1 class="card-title mb-4">Your Learning Style Report</h1>
            
            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="alert alert-info"><?php echo $_SESSION['flash_message']; unset($_SESSION['flash_message']); ?></div>
            <?php endif; ?>

            <div class="my-5">
                <?php
                $icon = 'fa-question-circle';
                if ($style_name === 'Visual') $icon = 'fa-eye';
                if ($style_name === 'Reading') $icon = 'fa-book-open';
                if ($style_name === 'Practice') $icon = 'fa-fist-raised';
                if ($style_name === 'Mixed') $icon = 'fa-users';
                ?>
                <i class="fas <?php echo $icon; ?> fa-5x text-primary mb-4"></i>
                <h2><?php echo htmlspecialchars($style_name); ?></h2>
                <p class="lead"><?php echo htmlspecialchars($style_description); ?></p>
            </div>

            <p class="text-muted">This diagnosis is based on your recent activity, including the types of tasks you complete and resources you use.</p>

            <form method="POST" action="learning_style_report.php">
                <button type="submit" name="diagnose" class="btn btn-primary btn-lg mt-3">
                    <i class="fas fa-sync-alt"></i> Re-diagnose My Style
                </button>
            </form>
            
            <a href="student_dashboard.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>
