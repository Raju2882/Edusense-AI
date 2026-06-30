<?php
require_once 'frontend/includes/header.php';

// Helper function to determine the destination URL based on login status
function get_card_url($target_page) {
    return isset($_SESSION['user_id']) ? $target_page : 'login.php';
}
?>

<style>
    /* Add hover effect for cards on the home page */
    .feature-card:hover, .card:hover {
        background-color: #f5f5f5 !important; /* A light gray color, !important to override other styles */
        transition: background-color 0.3s ease; /* Smooth transition */
    }
</style>

<!-- HERO SECTION -->
<section class="hero-section py-5">
    <div class="container">
        <h1 class="display-3 fw-bold mb-3">Your Personal AI Study Mentor</h1>
        <p class="lead fs-3 mb-5">Smarter Learning. Better Habits. Real Progress.</p>
        <div class="cta-actions">
            <a href="register.php" class="btn btn-primary-green btn-lg px-5 py-3 rounded-pill shadow">
                <i class="fas fa-magic me-2"></i> Create My Plan
            </a>
        </div>
    </div>
</section>




<!-- SMART STUDY ADVISER SECTION -->
<section id="smartStudyAdviserSection" class="smart-study-adviser py-5">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold smart-study-adviser-title">Smart Study Adviser</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card card h-100 shadow-sm border-0 rounded-4 p-4" onclick="window.location.href='<?php echo get_card_url('smart_adviser.php'); ?>';" style="cursor: pointer;">
                    <div class="card-body text-center">
                        <img src="https://img.icons8.com/color/96/artificial-intelligence.png" alt="AI Study Adviser Icon" class="feature-icon mb-3">
                        <h5 class="card-title fw-bold">AI Study Adviser</h5>
                        <p class="text-muted">AI-powered personalized learning assistant that provides study suggestions, learning-style insights, motivation, and daily performance guidance.</p>
                        <p class="text-info mt-2"><small>Click to explore.</small></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card card h-100 shadow-sm border-0 rounded-4 p-4" onclick="window.location.href='<?php echo get_card_url('websites_page.php'); ?>';" style="cursor: pointer;">
                    <div class="card-body text-center">
                        <img src="https://img.icons8.com/color/96/web.png" alt="Website Resource Hub Icon" class="feature-icon mb-3">
                        <h5 class="card-title fw-bold">Website Resource Hub</h5>
                        <p class="text-muted">A curated library of useful websites for exams, skills, productivity, coding, and academic growth.</p>
                        <p class="text-info mt-2"><small>Click to explore.</small></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card card h-100 shadow-sm border-0 rounded-4 p-4" onclick="window.location.href='<?php echo get_card_url('government_exam_prep.php'); ?>';" style="cursor: pointer;">
                    <div class="card-body text-center">
                        <img src="https://img.icons8.com/color/96/e-learning.png" alt="Government Exam Icon" class="feature-icon mb-3">
                        <h5 class="card-title fw-bold">Government Exam Preparation</h5>
                        <p class="text-muted">AI-powered assistant to generate study plans and recommendations for government exams.</p>
                        <p class="text-info mt-2"><small>Click to explore.</small></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card card h-100 shadow-sm border-0 rounded-4 p-4" onclick="window.location.href='<?php echo get_card_url('skill_insight_search.php'); ?>';" style="cursor: pointer;">
                    <div class="card-body text-center">
                        <img src="https://img.icons8.com/color/96/source-code.png" alt="Tech Insight Search Icon" class="feature-icon mb-3">
                        <h5 class="card-title fw-bold">Tech Insight Search</h5>
                        <p class="text-muted">Explore detailed insights into various programming languages, technologies, and IT skills.</p>
                        <p class="text-info mt-2"><small>Click to explore.</small></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card card h-100 shadow-sm border-0 rounded-4 p-4" onclick="window.location.href='<?php echo get_card_url('scholarships.php'); ?>';" style="cursor: pointer;">
                    <div class="card-body text-center">
                        <img src="https://img.icons8.com/color/96/scholarship.png" alt="Scholarships Icon" class="feature-icon mb-3">
                        <h5 class="card-title fw-bold">Scholarships</h5>
                        <p class="text-muted">Find and apply for scholarships based on your eligibility and academic profile.</p>
                        <p class="text-info mt-2"><small>Click to explore scholarships.</small></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card card h-100 shadow-sm border-0 rounded-4 p-4" onclick="window.location.href='<?php echo get_card_url('news.php'); ?>';" style="cursor: pointer;">
                    <div class="card-body text-center">
                        <img src="https://img.icons8.com/color/96/news.png" alt="News Icon" class="feature-icon mb-3">
                        <h5 class="card-title fw-bold">News Hub</h5>
                        <p class="text-muted">Stay updated with the latest news in education, technology, jobs, and more.</p>
                        <p class="text-info mt-2"><small>Click to read the news.</small></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- FEATURES SECTION -->
<div class="container my-5 py-5">
    <h2 class="text-center mb-5 fw-bold">Why Choose EduSense AI?</h2>

    <div class="row g-4">

        <!-- CARD TEMPLATE EXAMPLE -->
        <?php
        $features = [
            ["img" => "brain.png", "title" => "AI-Powered Study Plan", "link" => "plan_input.php",
             "desc" => "Automatically creates daily and weekly study schedules tailored to each student."],

            ["img" => "doctor-male.png", "title" => "Adaptive Learning Doctor", "link" => "questionnaire.php",
             "desc" => "Analyzes learning patterns and recommends customized strategies."],

            ["img" => "family-tree.png", "title" => "Parent Monitoring System", "link" => "parent_dashboard.php",
             "desc" => "Parents track progress and receive alerts when study is missed."],

            ["img" => "timer.png", "title" => "Focus Timer & Streak Builder", "link" => "student_dashboard.php",
             "desc" => "Pomodoro timer + streak tracking to improve discipline."],

            ["img" => "sun.png", "title" => "Motivation & Mood Tracking", "link" => "student_dashboard.php",
             "desc" => "AI-based motivation based on emotional state."],

            ["img" => "combo-chart.png", "title" => "Daily Insights & Productivity Graphs", "link" => "student_dashboard.php",
             "desc" => "Visual summaries of study time, tasks, and performance."],

            ["img" => "no-cell-phone.png", "title" => "Distraction & Discipline Tracker", "link" => "student_dashboard.php",
             "desc" => "Tracks distractions and suggests improvements."],

            ["img" => "graduation-cap.png", "title" => "Scholarships", "link" => "scholarships.php",
             "desc" => "Find and apply for scholarships based on your eligibility and academic profile."],

            ["img" => "news.png", "title" => "News & Study Resources", "link" => "news.php",
             "desc" => "Educational news, exam updates, PDFs, and videos."]
        ];

        foreach ($features as $f): ?>
            <div class="col-md-3">
                <div class="card h-100 shadow-sm border-0 rounded-4" onclick="window.location.href='<?php echo get_card_url($f['link']); ?>';" style="cursor: pointer;">
                    <div class="card-body text-center p-4">
                        <img src="https://img.icons8.com/ios/50/000000/<?php echo $f['img']; ?>" class="mb-3"
                             style="filter: invert(40%) sepia(70%) saturate(600%) hue-rotate(180deg);">
                        <h5 class="card-title fw-bold"><?php echo $f['title']; ?></h5>
                        <p class="text-muted"><?php echo $f['desc']; ?></p>
                        <p class="text-info mt-2"><small>Click to explore.</small></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>