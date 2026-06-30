<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$page_title = 'AI Tools Explorer';
include 'frontend/includes/header.php';

$tools = [
    ['name' => 'Wolfram Alpha', 'desc' => 'Computational intelligence for Math, Science, and more.', 'link' => 'https://www.wolframalpha.com/', 'icon' => 'fa-square-root-alt', 'color' => 'danger'],
    ['name' => 'Desmos', 'desc' => 'Advanced graphing calculator for visualizing functions.', 'link' => 'https://www.desmos.com/', 'icon' => 'fa-chart-line', 'color' => 'success'],
    ['name' => 'Symbolab', 'desc' => 'Step-by-step equation solver for Algebra and Calculus.', 'link' => 'https://www.symbolab.com/', 'icon' => 'fa-calculator', 'color' => 'danger'],
    ['name' => 'Grammarly', 'desc' => 'AI writing assistant for grammar and tone.', 'link' => 'https://www.grammarly.com/', 'icon' => 'fa-spell-check', 'color' => 'success'],
    ['name' => 'ChatGPT', 'desc' => 'General purpose AI for brainstorming and explanations.', 'link' => 'https://chat.openai.com/', 'icon' => 'fa-robot', 'color' => 'primary'],
    ['name' => 'Replit', 'desc' => 'Online coding IDE with AI assistance.', 'link' => 'https://replit.com/', 'icon' => 'fa-code', 'color' => 'warning'],
];
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h1 class="text-center text-success mb-4">Interactive AI Tools</h1>
            <p class="text-center text-muted mb-5">Select a tool to help you solve specific academic problems.</p>
            
            <div class="row g-4">
                <?php foreach ($tools as $tool): ?>
                    <div class="col-md-4">
                        <div class="card h-100 shadow-sm text-center p-3">
                            <div class="card-body">
                                <i class="fas <?php echo $tool['icon']; ?> fa-3x text-<?php echo $tool['color']; ?> mb-3"></i>
                                <h5 class="card-title"><?php echo $tool['name']; ?></h5>
                                <p class="card-text text-muted small"><?php echo $tool['desc']; ?></p>
                                <a href="<?php echo $tool['link']; ?>" target="_blank" class="btn btn-outline-<?php echo $tool['color']; ?> btn-sm">Open Tool</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5">
                <a href="<?php echo BASE_URL; ?>/solver.php" class="btn btn-secondary">Back to Problem Solver</a>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>