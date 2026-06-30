<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$page_title = 'Critical Thinking Tips';
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-9">
            <h1 class="text-center text-primary mb-4">Critical Thinking Skills</h1>
            <p class="text-center text-muted mb-5">Enhance your ability to analyze and evaluate information.</p>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h4 class="card-title text-dark"><i class="fas fa-question-circle text-primary me-2"></i> 1. Question Assumptions</h4>
                    <p class="card-text">Don't take information at face value. Ask yourself: "Is this always true?" or "What evidence supports this?"</p>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h4 class="card-title text-dark"><i class="fas fa-brain text-warning me-2"></i> 2. Reason Through Logic</h4>
                    <p class="card-text">Ensure your arguments follow a logical flow. If A implies B, and B implies C, then A implies C. Watch out for logical fallacies.</p>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h4 class="card-title text-dark"><i class="fas fa-comments text-success me-2"></i> 3. Diversify Thought</h4>
                    <p class="card-text">Seek out opposing viewpoints. Understanding the counter-argument strengthens your own understanding and reveals blind spots.</p>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h4 class="card-title text-dark"><i class="fas fa-search text-danger me-2"></i> 4. Evaluate Evidence</h4>
                    <p class="card-text">Check the source of your information. Is it credible? Is it biased? Is it up to date?</p>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="<?php echo BASE_URL; ?>/solver.php" class="btn btn-secondary">Back to Problem Solver</a>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>