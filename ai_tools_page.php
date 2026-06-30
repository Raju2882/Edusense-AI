<?php
require_once 'frontend/includes/header.php';
?>
<div class="ai-tools-wrapper d-flex">
    <!-- AI Tools Sidebar -->
    <aside id="aiToolsSidebar" class="ai-tools-sidebar">
        <div class="sidebar-header">
            <h4>AI Tools Categories</h4>
        </div>
        <ul class="list-group list-group-flush" id="aiCategoryList">
            <!-- Categories will be dynamically loaded here by JavaScript -->
        </ul>
    </aside>

    <!-- Main Content Area -->
    <main class="ai-tools-main-content">
        <div class="container-fluid py-4">
            <h1 class="text-center mb-4 smart-adviser-heading">AI Tools for Enhanced Learning</h1>

            <div class="row justify-content-center mb-4">
                <div class="col-md-8">
                    <input type="text" id="aiSearchInput" class="form-control smart-adviser-search-bar" placeholder="Search AI tools (e.g., summarize, math, code)..." aria-label="Search AI tools">
                </div>
            </div>

            <div id="aiToolsDisplayArea">
                <!-- AI Tools will be dynamically loaded here by JavaScript -->
            </div>
            <div id="noAiResults" class="text-center text-muted mt-4" style="display: none;">No AI tools found for your search.</div>

        </div>
    </main>
</div>

<?php
require_once 'frontend/includes/footer.php';
?>
<script src="frontend/js/ai_tools_page.js"></script>
