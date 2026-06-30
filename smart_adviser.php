<?php require_once 'frontend/includes/header.php'; ?>

<style>
    .category-card:hover {
        background-color: #f5f5f5 !important; /* A light gray color */
        transition: background-color 0.3s ease;
        cursor: pointer; /* Indicate it's clickable */
    }
    #smart-adviser-login-prompt {
        display: none; /* Hidden by default, shown by JS if not logged in */
        text-align: center;
        margin-top: 30px;
        padding: 20px;
        background-color: #cac2a8;
        border: 1px solid #ffeeba;
        color: #856404;
        border-radius: .25rem;
    }
</style>

<div class="container my-5">
    <h1 class="text-center mb-4 smart-adviser-heading" style="color: black;">Smart Study Adviser</h1>

    <!-- Login Prompt -->
    <div id="smart-adviser-login-prompt" class="alert alert-warning" role="alert">
        Please <a href="<?php echo BASE_URL; ?>/login.php" class="alert-link">log in</a> to access the Smart Adviser tools.
    </div>

    <!-- Category Selection -->
    <div id="categorySelection" class="row justify-content-center mb-5">
        <div class="col-md-5 mb-3">
            <div id="aiCategoryCard" class="card category-card p-5 text-center shadow-sm rounded-4 h-100">
                <img src="https://img.icons8.com/color/96/artificial-intelligence.png" alt="AI Icon" class="mx-auto mb-3">
                <h3 class="card-title fw-bold">AI Tools</h3>
                <p class="text-muted">Discover powerful AI assistants for study.</p>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <div id="websitesCategoryCard" class="card category-card p-5 text-center shadow-sm rounded-4 h-100">
                <img src="https://img.icons8.com/color/96/web.png" alt="Websites Icon" class="mx-auto mb-3">
                <h3 class="card-title fw-bold">Useful Websites</h3>
                <p class="text-muted">Explore educational resources and platforms.</p>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <div id="govExamCategoryCard" class="card category-card p-5 text-center shadow-sm rounded-4 h-100">
                <img src="https://img.icons8.com/color/96/e-learning.png" alt="Gov Exam Icon" class="mx-auto mb-3">
                <h3 class="card-title fw-bold">Gov Exam Prep</h3>
                <p class="text-muted">Prepare for government competitive exams.</p>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <div id="techInsightCategoryCard" class="card category-card p-5 text-center shadow-sm rounded-4 h-100">
                <img src="https://img.icons8.com/color/96/source-code.png" alt="Tech Insight Icon" class="mx-auto mb-3">
                <h3 class="card-title fw-bold">Tech Insight Search</h3>
                <p class="text-muted">Explore details about programming languages & IT skills.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const smartAdviserLoginPrompt = document.getElementById('smart-adviser-login-prompt');
        const categorySelection = document.getElementById('categorySelection');

        const handleCardClick = (event, redirectUrl) => {
            if (!window.isLoggedIn) {
                event.preventDefault(); // Prevent navigation
                smartAdviserLoginPrompt.style.display = 'block'; // Show login prompt
                categorySelection.scrollIntoView({ behavior: 'smooth' }); // Scroll to prompt
                alert('Please log in to access this feature.'); // Also show an alert for immediate feedback
            } else {
                window.location.href = redirectUrl;
            }
        };

        document.getElementById('aiCategoryCard').addEventListener('click', (event) => {
            handleCardClick(event, 'ai_tools_page.php');
        });
        document.getElementById('websitesCategoryCard').addEventListener('click', (event) => {
            handleCardClick(event, 'websites_page.php');
        });
        document.getElementById('govExamCategoryCard').addEventListener('click', (event) => {
            handleCardClick(event, 'government_exam_prep.php');
        });
        document.getElementById('techInsightCategoryCard').addEventListener('click', (event) => {
            handleCardClick(event, 'skill_insight_search.php');
        });

        // Hide prompt if user is logged in on page load
        if (window.isLoggedIn) {
            smartAdviserLoginPrompt.style.display = 'none';
        }
    });

</script>