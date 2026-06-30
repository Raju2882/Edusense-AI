<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$page_title = 'Complex Problem Resources';
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h1 class="text-center text-warning mb-4">Breaking Down Complex Problems</h1>
            <p class="text-center text-muted mb-5">Strategies to handle difficult academic questions effectively.</p>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card h-100 border-warning mb-3">
                        <div class="card-header bg-warning text-dark fw-bold">The Feynman Technique</div>
                        <div class="card-body">
                            <p class="card-text">The best way to learn something is to explain it. If you can't explain a concept simply, you don't understand it well enough.</p>
                            <ol class="small">
                                <li>Choose a concept.</li>
                                <li>Teach it to a child (simplify).</li>
                                <li>Identify gaps in your explanation.</li>
                                <li>Review and simplify.</li>
                            </ol>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 border-info mb-3">
                        <div class="card-header bg-info text-white fw-bold">First Principles Thinking</div>
                        <div class="card-body">
                            <p class="card-text">Break a problem down to its most basic truths (the "first principles") and build up from there, rather than reasoning by analogy.</p>
                            <p class="small">Ask "What do we absolutely know is true?" and discard assumptions.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 border-success mb-3">
                        <div class="card-header bg-success text-white fw-bold">Divide and Conquer</div>
                        <div class="card-body">
                            <p class="card-text">Break a large, complex problem into smaller, manageable sub-problems. Solve each sub-problem individually and combine the solutions.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 border-danger mb-3">
                        <div class="card-header bg-danger text-white fw-bold">The 5 Whys</div>
                        <div class="card-body">
                            <p class="card-text">Ask "Why?" five times to get to the root cause of a problem. This helps in understanding the fundamental issue rather than just treating symptoms.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="<?php echo BASE_URL; ?>/solver.php" class="btn btn-secondary">Back to Problem Solver</a>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>