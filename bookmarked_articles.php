<?php require_once 'frontend/includes/header.php'; ?>
<link rel="stylesheet" href="frontend/css/news_module.css">

<div class="container mt-5">
    <h1 class="page-title text-center fw-bold mb-5">My Bookmarked Articles</h1>

    <div id="bookmarksContainer" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <!-- Bookmarked articles will be loaded here -->
    </div>

    <div id="loadingSpinner" class="text-center mt-5" style="display: none;">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

    <div id="noBookmarksMessage" class="alert alert-info text-center mt-5" style="display: none;">
        You haven't bookmarked any articles yet. You can bookmark articles from the <a href="news.php">News Hub</a>.
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>
<script src="frontend/js/bookmarked_articles.js"></script>
