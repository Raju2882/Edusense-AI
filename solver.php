<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$page_title = 'Problem Solver'; // Set page title
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow-lg p-4">
                <h1 class="text-center text-primary mb-4">Academic Problem Solver</h1>
                <p class="text-center text-muted">
                    Welcome to the Academic Problem Solver! This section is designed to help you tackle challenging questions and develop effective problem-solving strategies.
                    Here you might find:
                </p>
                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="<?php echo BASE_URL; ?>/problem_guides.php" class="text-decoration-none text-dark d-flex align-items-center">
                            <i class="fas fa-book-open fa-lg text-info me-3"></i>
                            <span>Step-by-step Guides for Common Problem Types</span>
                        </a>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="<?php echo BASE_URL; ?>/ai_tools_explorer.php" class="text-decoration-none text-dark d-flex align-items-center">
                            <i class="fas fa-laptop-code fa-lg text-success me-3"></i>
                            <span>Interactive Tools for Specific Subjects (e.g., Math, Physics)</span>
                        </a>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="<?php echo BASE_URL; ?>/complex_problem_resources.php" class="text-decoration-none text-dark d-flex align-items-center">
                            <i class="fas fa-sitemap fa-lg text-warning me-3"></i>
                            <span>Resources for Breaking Down Complex Problems</span>
                        </a>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="<?php echo BASE_URL; ?>/external_resources.php" class="text-decoration-none text-dark d-flex align-items-center">
                            <i class="fas fa-external-link-alt fa-lg text-danger me-3"></i>
                            <span>Links to External Problem-Solving Platforms & Tutorials</span>
                        </a>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="<?php echo BASE_URL; ?>/critical_thinking_tips.php" class="text-decoration-none text-dark d-flex align-items-center">
                            <i class="fas fa-lightbulb fa-lg text-primary me-3"></i>
                            <span>Tips for Improving Critical Thinking Skills</span>
                        </a>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </li>
                </ul>
                <div class="text-center">
                    <p>
                        We are continuously working to enhance this feature. Stay tuned for exciting updates!
                    </p>
                    <a href="<?php echo BASE_URL; ?>/student_dashboard.php" class="btn btn-primary mt-3">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>
