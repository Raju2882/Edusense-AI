<?php require_once 'frontend/includes/header.php'; ?>
<link rel="stylesheet" href="frontend/css/news_module.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"> <!-- For star icon -->

<div class="news-module-container" style="background-color: #f0f8ff;">
    <h1 class="page-title text-center fw-bold mb-5">Daily Knowledge Hub – Live News Updates for Students</h1>

    <!-- Search Bar -->
    <div class="search-bar-container mb-4">
        <input type="text" id="newsSearchBar" class="form-control" placeholder="Search news… (ex: UPSC, AI, Sports, Karnataka, Jobs)">
        <i class="fas fa-search search-icon"></i>
    </div>

    <!-- News Categories -->
    <div class="news-categories-container mb-4">
        <div class="nav nav-pills nav-fill" id="newsCategoryTabs" role="tablist">
            <button class="nav-link active" id="general-tab" data-bs-toggle="pill" data-bs-target="#general" type="button" role="tab" aria-controls="general" aria-selected="true" data-category="general">General</button>
            <button class="nav-link" id="education-tab" data-bs-toggle="pill" data-bs-target="#education" type="button" role="tab" aria-controls="education" aria-selected="false" data-category="education">Education</button>
            <button class="nav-link" id="jobs-tab" data-bs-toggle="pill" data-bs-target="#jobs" type="button" role="tab" aria-controls="jobs" aria-selected="false" data-category="jobs">Jobs</button>
            <button class="nav-link" id="technology-tab" data-bs-toggle="pill" data-bs-target="#technology" type="button" role="tab" aria-controls="technology" aria-selected="false" data-category="technology">Technology</button>
            <button class="nav-link" id="sports-tab" data-bs-toggle="pill" data-bs-target="#sports" type="button" role="tab" aria-controls="sports" aria-selected="false" data-category="sports">Sports</button>
            <button class="nav-link" id="science-tab" data-bs-toggle="pill" data-bs-target="#science" type="button" role="tab" aria-controls="science" aria-selected="false" data-category="science">Science</button>
            <button class="nav-link" id="health-tab" data-bs-toggle="pill" data-bs-target="#health" type="button" role="tab" aria-controls="health" aria-selected="false" data-category="health">Health</button>
            <button class="nav-link" id="entertainment-tab" data-bs-toggle="pill" data-bs-target="#entertainment" type="button" role="tab" aria-controls="entertainment" aria-selected="false" data-category="entertainment">Entertainment</button>
        </div>
    </div>

    <!-- News Display Area -->
    <div class="tab-content" id="newsCategoryTabContent">
        <div class="tab-pane fade show active" id="general" role="tabpanel" aria-labelledby="general-tab">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 news-grid-container">
                <!-- General News Cards will be loaded here -->
            </div>
        </div>
        <div class="tab-pane fade" id="education" role="tabpanel" aria-labelledby="education-tab">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 news-grid-container">
                <!-- Education News Cards will be loaded here -->
            </div>
        </div>
        <div class="tab-pane fade" id="jobs" role="tabpanel" aria-labelledby="jobs-tab">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 news-grid-container">
                <!-- Jobs News Cards will be loaded here -->
            </div>
        </div>
        <div class="tab-pane fade" id="technology" role="tabpanel" aria-labelledby="technology-tab">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 news-grid-container">
                <!-- Technology News Cards will be loaded here -->
            </div>
        </div>
        <div class="tab-pane fade" id="sports" role="tabpanel" aria-labelledby="sports-tab">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 news-grid-container">
                <!-- Sports News Cards will be loaded here -->
            </div>
        </div>
        <div class="tab-pane fade" id="science" role="tabpanel" aria-labelledby="science-tab">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 news-grid-container">
                <!-- Science News Cards will be loaded here -->
            </div>
        </div>
        <div class="tab-pane fade" id="health" role="tabpanel" aria-labelledby="health-tab">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 news-grid-container">
                <!-- Health News Cards will be loaded here -->
            </div>
        </div>
        <div class="tab-pane fade" id="entertainment" role="tabpanel" aria-labelledby="entertainment-tab">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 news-grid-container">
                <!-- Entertainment News Cards will be loaded here -->
            </div>
        </div>
    </div>

    <div id="loadingSpinner" class="text-center mt-5" style="display: none;">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading news...</span>
        </div>
        <p class="mt-2 text-muted">Fetching the latest news...</p>
    </div>

    <div id="noResultsMessage" class="alert alert-warning text-center mt-5" style="display: none;">
        No news found for your query. Please try a different search term or category.
    </div>

</div>


<?php require_once 'frontend/includes/footer.php'; ?>
<script src="frontend/js/news_module.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script> <!-- Ensure Bootstrap JS is loaded for tabs -->