<?php
include 'frontend/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/skill_insight.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<div class="skill-insight-container">
    <div class="search-section">
        <input type="text" id="skill-search-input" placeholder="Search for a skill (e.g., Python, AI, Cloud, React)">
        <div id="suggestions-container" class="suggestions-container"></div>
    </div>

    <div id="default-skill-cards">
        <div class="skill-cards-grid">
            <!-- Default skill cards will be dynamically inserted here -->
        </div>
    </div>

    <div id="skill-insight-results" class="skill-insight-results">
        <p class="no-results-message" style="display: none;">No results found. Please try another skill.</p>
    </div>
    <div id="download-container" class="text-center mt-4" style="display: none;">
        <button id="download-pdf-btn" class="btn btn-primary"><i class="fas fa-file-download me-2"></i> Download Insight PDF</button>
    </div>
</div>

<script>
    // Pass the base URL and the path to the JSON file to the JavaScript
    const SKILL_INSIGHTS_URL = "<?php echo BASE_URL; ?>/skill_insights.json";
</script>
<script src="frontend/js/skill_insight.js?v=<?php echo time(); ?>"></script>
<!-- HTML2PDF Library for Download Functionality -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const resultsContainer = document.getElementById('skill-insight-results');
        const downloadContainer = document.getElementById('download-container');
        const downloadBtn = document.getElementById('download-pdf-btn');

        // Watch for changes in the results container to show/hide the download button
        const observer = new MutationObserver((mutations) => {
            const noResultsMsg = resultsContainer.querySelector('.no-results-message');
            const isErrorVisible = noResultsMsg && noResultsMsg.style.display !== 'none';
            
            // If the container has content (children) and the error message is not the visible one
            if (resultsContainer.children.length > 0 && !isErrorVisible && resultsContainer.innerText.trim() !== "") {
                 downloadContainer.style.display = 'block';
            } else {
                 downloadContainer.style.display = 'none';
            }
        });

        observer.observe(resultsContainer, { childList: true, subtree: true, attributes: true });

        downloadBtn.addEventListener('click', () => {
            const element = document.getElementById('skill-insight-results');
            html2pdf().from(element).save('skill-insight.pdf');
        });
    });
</script>
<?php
include 'frontend/includes/footer.php';
?>
