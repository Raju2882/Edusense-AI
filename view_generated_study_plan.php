<?php require_once 'frontend/includes/header.php'; ?>
<link rel="stylesheet" href="frontend/css/exam_prep.css"> <!-- Re-use CSS for consistency -->
<style>
    .study-plan-output-section,
    .website-recommendations-section,
    .ai-tool-recommendations-section,
    .success-failure-analysis-section,
    .exam-benefits-section,
    .ai-study-tips-section {
        display: block !important; /* Ensure sections are visible */
    }
</style>

<div class="government-exam-prep-container" style="padding: 2rem 0;">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="page-title fw-bold">Detailed AI-Generated Study Plan</h1>
            <p class="lead text-muted" id="planOverview">Loading plan details...</p>
        </div>

        <div class="row">
            <div class="col-12">
                <!-- Placeholder for plan details loading -->
                <div id="loadingMessage" class="text-center p-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading your study plan...</p>
                </div>

                <div id="errorMessage" class="alert alert-danger text-center" style="display: none;">
                    Failed to load study plan. Please try again.
                </div>

                <div id="planContent" style="display: none;">
                    <!-- SECTION 4: AI-GENERATED STUDY PLAN (OUTPUT TABLE) -->
                    <section class="study-plan-output-section card-container">
                        <div class="card rounded-4 shadow-sm p-4 mb-4">
                            <h2 class="card-title text-center mb-4">Study Tasks</h2>
                            <div id="studyPlanTableContainer" class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Day</th>
                                            <th>Subject</th>
                                            <th>Topic</th>
                                            <th>Minutes</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="studyPlanTableBody">
                                        <!-- Plan rows -->
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-4">
                                <h5>Weekly Progress:</h5>
                                <div class="progress">
                                    <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                                </div>
                                <p class="mt-2">Summary of study hours: <span id="summaryStudyHours">0</span></p>
                                <p>Number of topics covered per day: <span id="summaryTopicsCovered">0</span></p>
                            </div>
                        </div>
                    </section>

                    <!-- SECTION 5: WEBSITE RECOMMENDATION CARDS -->
                    <section class="website-recommendations-section card-container mt-4">
                        <div class="card rounded-4 shadow-sm p-4 mb-4">
                            <h2 class="card-title text-center mb-4">Recommended Websites for This Exam</h2>
                            <div id="websiteRecommendationsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                                <!-- Website recommendation cards will be generated here -->
                            </div>
                        </div>
                    </section>

                    <!-- SECTION 6: AI TOOL RECOMMENDATION CARDS -->
                    <section class="ai-tool-recommendations-section card-container mt-4">
                        <div class="card rounded-4 shadow-sm p-4 mb-4">
                            <h2 class="card-title text-center mb-4">AI Tools to Support Your Exam Preparation</h2>
                            <div id="aiToolRecommendationsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                                <!-- AI tool recommendation cards will be generated here -->
                            </div>
                        </div>
                    </section>

                    <!-- SECTION 7: SUCCESS & FAILURE ANALYSIS -->
                    <section class="success-failure-analysis-section card-container mt-4">
                        <div class="card rounded-4 shadow-sm p-4 mb-4">
                            <h2 class="card-title text-center mb-4">Success & Failure Analysis for This Exam</h2>
                            <div id="analysisContent">
                                <p><strong>Competition Level:</strong> <span id="competitionLevel"></span></p>
                                <p><strong>Approx Applicants:</strong> <span id="approxApplicants"></span></p>
                                <p><strong>Approx Seats:</strong> <span id="approxSeats"></span></p>
                                <p><strong>Estimated Success Rate:</strong> <span id="successRate"></span></p>
                                <p><strong>Why Failure Rate is High:</strong></p>
                                <ul id="failureReasons"></ul>
                            </div>
                        </div>
                    </section>

                    <!-- SECTION 8: WHY CHOOSE THIS EXAM? (BENEFITS SECTION) -->
                    <section class="exam-benefits-section card-container mt-4">
                        <div class="card rounded-4 shadow-sm p-4 mb-4">
                            <h2 class="card-title text-center mb-4">Benefits of This Exam</h2>
                            <div id="benefitsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                                <!-- Benefit cards will be generated here -->
                            </div>
                        </div>
                    </section>

                    <!-- SECTION 9: AI STUDY STRATEGY TIPS -->
                    <section class="ai-study-tips-section card-container mt-4">
                        <div class="card rounded-4 shadow-sm p-4 mb-4">
                            <h2 class="card-title text-center mb-4">⭐ Smart AI Study Suggestions</h2>
                            <div id="studyTipsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                                <!-- Study tip cards will be generated here -->
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const planId = urlParams.get('plan_id');

        const loadingMessage = document.getElementById('loadingMessage');
        const errorMessage = document.getElementById('errorMessage');
        const planContent = document.getElementById('planContent');
        const planOverview = document.getElementById('planOverview');

        if (!planId) {
            loadingMessage.style.display = 'none';
            errorMessage.textContent = 'No study plan ID provided.';
            errorMessage.style.display = 'block';
            return;
        }

        fetch(`backend/php/fetch_generated_study_plan_details.php?plan_id=${planId}`)
            .then(response => response.json())
            .then(data => {
                loadingMessage.style.display = 'none';
                if (data.success && data.plan_details) {
                    const result = data.plan_details;
                    planOverview.textContent = `Plan for ${result.examSelected}, exam on ${result.examDate}.`;
                    planContent.style.display = 'block';

                    const studyPlanTableBody = document.getElementById('studyPlanTableBody');
                    const weeklyProgressBar = document.querySelector('#planContent .progress-bar');
                    const summaryStudyHours = document.getElementById('summaryStudyHours');
                    const summaryTopicsCovered = document.getElementById('summaryTopicsCovered');
                    const websiteRecommendationsGrid = document.getElementById('websiteRecommendationsGrid');
                    const aiToolRecommendationsGrid = document.getElementById('aiToolRecommendationsGrid');
                    const competitionLevelSpan = document.getElementById('competitionLevel');
                    const approxApplicantsSpan = document.getElementById('approxApplicants');
                    const approxSeatsSpan = document.getElementById('approxSeats');
                    const successRateSpan = document.getElementById('successRate');
                    const failureReasonsList = document.getElementById('failureReasons');
                    const benefitsGrid = document.getElementById('benefitsGrid');
                    const studyTipsGrid = document.getElementById('studyTipsGrid');

                    // Populate Study Plan Table
                    studyPlanTableBody.innerHTML = '';
                    let totalMinutes = 0;
                    let topicsCoveredCount = 0;
                    result.studyPlan.forEach((item, index) => {
                        const row = studyPlanTableBody.insertRow();
                        row.insertCell().textContent = item.day;
                        row.insertCell().textContent = item.subject;
                        row.insertCell().textContent = item.topic;
                        row.insertCell().textContent = item.minutes;
                        
                        const statusCell = row.insertCell();
                        statusCell.textContent = item.status;
                        statusCell.id = `status-${index}`; // Add an ID to easily update status
                        
                        const actionCell = row.insertCell();
                        const button = document.createElement('button');
                        button.classList.add('btn', 'btn-sm', 'btn-success', 'mark-completed-btn');
                        button.dataset.index = index; // Store index for later use
                        button.innerHTML = `<i class="fas fa-check-circle me-1"></i>Mark Completed`;

                        // Add event listener to the button
                        button.addEventListener('click', function() {
                            statusCell.textContent = 'Completed';
                            statusCell.classList.remove('text-danger', 'text-warning'); // Remove other status styles
                            statusCell.classList.add('text-success', 'fw-bold'); // Optional: style completed status
                            button.disabled = true; // Disable button after marking completed
                            button.textContent = 'Completed';
                            button.classList.remove('btn-success');
                            button.classList.add('btn-secondary');
                            // In a real app, you'd send an AJAX request to update the backend
                            console.log(`Task ${item.topic} for ${item.subject} marked as completed.`);
                        });
                        actionCell.appendChild(button);

                        totalMinutes += item.minutes;
                        topicsCoveredCount++;
                    });
                    
                    // Update Summary
                    weeklyProgressBar.style.width = '0%'; // Reset for now, would be calculated if status update was tracked
                    weeklyProgressBar.setAttribute('aria-valuenow', 0);
                    weeklyProgressBar.textContent = '0%';
                    summaryStudyHours.textContent = `${(totalMinutes / 60).toFixed(1)} hours`;
                    summaryTopicsCovered.textContent = topicsCoveredCount;

                    // Populate Website Recommendations
                    websiteRecommendationsGrid.innerHTML = '';
                    if(result.websiteRecommendations) {
                        result.websiteRecommendations.forEach(rec => {
                            const col = document.createElement('div');
                            col.classList.add('col');
                            col.innerHTML = `<div class="recommendation-card"><img src="${rec.icon}" alt="${rec.title} icon" class="icon mb-3"><h5>${rec.title}</h5><p>${rec.description}</p><a href="${rec.link}" class="btn btn-primary-blue btn-sm" target="_blank">Visit</a></div>`;
                            websiteRecommendationsGrid.appendChild(col);
                        });
                    }

                    // Populate AI Tool Recommendations
                    aiToolRecommendationsGrid.innerHTML = '';
                    if(result.aiToolRecommendations) {
                        result.aiToolRecommendations.forEach(tool => {
                            const col = document.createElement('div');
                            col.classList.add('col');
                            col.innerHTML = `<div class="recommendation-card"><img src="${tool.icon}" alt="${tool.title} icon" class="icon mb-3"><h5>${tool.title}</h5><p>${tool.explanation}</p></div>`;
                            aiToolRecommendationsGrid.appendChild(col);
                        });
                    }
                    
                    // Populate Success & Failure Analysis
                    if(result.successFailureAnalysis) {
                        competitionLevelSpan.textContent = result.successFailureAnalysis.competitionLevel;
                        approxApplicantsSpan.textContent = result.successFailureAnalysis.approxApplicants;
                        approxSeatsSpan.textContent = result.successFailureAnalysis.approxSeats;
                        successRateSpan.textContent = result.successFailureAnalysis.estimatedSuccessRate;
                        failureReasonsList.innerHTML = '';
                        result.successFailureAnalysis.whyFailureRateHigh.forEach(reason => {
                            const li = document.createElement('li');
                            li.textContent = reason;
                            failureReasonsList.appendChild(li);
                        });
                    }

                    // Populate Exam Benefits
                    benefitsGrid.innerHTML = '';
                    if(result.examBenefits) {
                        result.examBenefits.forEach(benefit => {
                            const col = document.createElement('div');
                            col.classList.add('col');
                            col.innerHTML = `<div class="recommendation-card"><img src="${benefit.icon}" alt="${benefit.title} icon" class="icon mb-3"><h5>${benefit.title}</h5><p>${benefit.description}</p></div>`;
                            benefitsGrid.appendChild(col);
                        });
                    }

                    // Populate AI Study Strategy Tips
                    studyTipsGrid.innerHTML = '';
                    if(result.aiStudyTips) {
                        result.aiStudyTips.forEach(tip => {
                            const col = document.createElement('div');
                            col.classList.add('col');
                            col.innerHTML = `<div class="recommendation-card"><img src="${tip.icon}" alt="${tip.title} icon" class="icon mb-3"><h5>${tip.title}</h5><p>${tip.description}</p></div>`;
                            studyTipsGrid.appendChild(col);
                        });
                    }

                } else {
                    errorMessage.textContent = data.message || 'Error loading plan details.';
                    errorMessage.style.display = 'block';
                }
            })
            .catch(error => {
                loadingMessage.style.display = 'none';
                errorMessage.textContent = 'Network error: Could not fetch plan details.';
                errorMessage.style.display = 'block';
                console.error('Fetch error:', error);
            });
    });
</script>