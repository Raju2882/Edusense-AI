<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$page_title = 'External Resources';
include 'frontend/includes/header.php';

$resources = [
    ['name' => 'Khan Academy', 'url' => 'https://www.khanacademy.org', 'desc' => 'Free courses, lessons, and practice.'],
    ['name' => 'Coursera', 'url' => 'https://www.coursera.org', 'desc' => 'Degrees and certificates from top universities.'],
    ['name' => 'MIT OpenCourseWare', 'url' => 'https://ocw.mit.edu', 'desc' => 'Free web publication of MIT course materials.'],
    ['name' => 'EdX', 'url' => 'https://www.edx.org', 'desc' => 'Access 2000+ free online courses from 140 institutions.'],
    ['name' => 'GeeksforGeeks', 'url' => 'https://www.geeksforgeeks.org', 'desc' => 'A computer science portal for geeks.'],
    ['name' => 'Project Gutenberg', 'url' => 'https://www.gutenberg.org', 'desc' => 'Library of over 60,000 free eBooks.'],
];
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h1 class="text-center text-danger mb-4">External Learning Platforms</h1>
            <p class="text-center text-muted mb-5">Curated links to high-quality educational content.</p>

            <div class="list-group shadow-sm">
                <?php foreach ($resources as $res): ?>
                    <a href="<?php echo $res['url']; ?>" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3">
                        <div>
                            <h5 class="mb-1 text-primary"><?php echo $res['name']; ?></h5>
                            <small class="text-muted"><?php echo $res['desc']; ?></small>
                        </div>
                        <i class="fas fa-external-link-alt text-muted"></i>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5">
                <a href="<?php echo BASE_URL; ?>/solver.php" class="btn btn-secondary">Back to Problem Solver</a>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>