<?php require_once 'frontend/includes/header.php'; ?>
<link rel="stylesheet" href="frontend/css/exam_prep.css">

<div class="government-exam-prep-container" style="padding: 2rem 0;">
    <div class="container">
        <!-- Page Header -->
        <div class="text-center mb-5">
            <h1 class="page-title fw-bold">Government Exam Preparation</h1>
            <p class="lead text-muted">A smart dashboard to generate your personalized AI-powered study plan.</p>
        </div>

        <div class="row">
            <!-- Left Column: Main Input Dashboard -->
            <div class="col-lg-8">
                <div class="card rounded-4 shadow-sm p-4 mb-4">
                    <div class="card-body">
                        <!-- Step 1: Exam Selection -->
                        <h4 class="card-title mb-4 border-bottom pb-2">Step 1: Select Your Exam</h4>
                        <div class="mb-3">
                            <label for="examSearchInput" class="form-label">Search for your exam:</label>
                            <input type="text" class="form-control" id="examSearchInput" placeholder="e.g., UPSC, Banking, SSC CGL...">
                        </div>
                        <form id="examInputForm">
                            <div class="mb-3">
                                <label for="examType" class="form-label">Or select from the list:</label>
                                <select class="form-select" id="examType" name="examType">
                                    <option value="">-- Select Exam --</option>
                                    <option value="UPSC">UPSC</option>
                                    <option value="SSC CGL">SSC CGL</option>
                                    <option value="Banking (IBPS PO, SBI PO)">Banking (IBPS PO, SBI PO)</option>
                                    <option value="Railway RRB">Railway RRB</option>
                                    <option value="Police Constable / SI">Police Constable / SI</option>
                                    <option value="KPSC / State PSC">KPSC / State PSC</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="mb-3" id="customExamNameDiv" style="display: none;">
                                <label for="customExamName" class="form-label">Custom Exam Name:</label>
                                <input type="text" class="form-control" id="customExamName" name="customExamName" placeholder="Enter your exam name...">
                            </div>
                        </form>

                        <!-- Step 2: Exam Date -->
                        <h4 class="card-title mt-5 mb-4 border-bottom pb-2">Step 2: Set Your Exam Date</h4>
                        <form id="examDateForm">
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label for="examYear" class="form-label">Year</label>
                                    <select class="form-select" id="examYear" name="examYear">
                                        <?php for ($y = 2024; $y <= 2030; $y++): ?>
                                            <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="examMonth" class="form-label">Month</label>
                                    <select class="form-select" id="examMonth" name="examMonth">
                                        <?php
                                        $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];
                                        foreach ($months as $num => $name): ?>
                                            <option value="<?php echo $num; ?>"><?php echo $name; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="examDay" class="form-label">Day</label>
                                    <select class="form-select" id="examDay" name="examDay"></select>
                                </div>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="notSureExactDay">
                                <label class="form-check-label" for="notSureExactDay">I'm not sure of the exact day (use end of month).</label>
                            </div>
                        </form>

                        <!-- Step 3: Additional Inputs & Syllabus -->
                        <h4 class="card-title mt-5 mb-4 border-bottom pb-2">Step 3: Personalize Your Plan</h4>
                        <form id="additionalInputsForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="studyHours" class="form-label">Study Hours Per Day</label>
                                        <input type="number" class="form-control" id="studyHours" name="studyHours" min="1" max="16" value="4">
                                    </div>
                                    <div class="mb-3">
                                        <label for="weakSubjects" class="form-label">Weak Subjects (comma separated)</label>
                                        <input type="text" class="form-control" id="weakSubjects" name="weakSubjects" placeholder="e.g., Math, History">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label d-block">Perceived Difficulty</label>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="difficultyLevel" id="difficultyEasy" value="Easy">
                                            <label class="form-check-label" for="difficultyEasy">Easy</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="difficultyLevel" id="difficultyMedium" value="Medium" checked>
                                            <label class="form-check-label" for="difficultyMedium">Medium</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="difficultyLevel" id="difficultyHard" value="Hard">
                                            <label class="form-check-label" for="difficultyHard">Hard</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Upload Syllabus PDFs (Subject-wise)</label>
                                    <div id="subjectSyllabusContainer" class="p-3 bg-light rounded-3" style="min-height: 150px;">
                                        <!-- Dynamic inputs here -->
                                    </div>
                                </div>
                            </div>
                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill shadow-sm" id="generatePlanBtn"><i class="fas fa-magic me-2"></i>Generate AI Study Plan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column: Instructions and Exam Info -->
            <div class="col-lg-4">
                <div class="card rounded-4 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h5 class="card-title text-center mb-3">Instructions & Tips</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i>Start by selecting your exam.</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i>Subjects will appear automatically.</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i>Upload PDF syllabus for each subject for best results.</li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i>Our AI uses your inputs to create a highly tailored plan.</li>
                        </ul>
                    </div>
                </div>
                <div class="card rounded-4 shadow-sm">
                    <div class="card-body p-4 text-center">
                        <h5 class="card-title mb-3">Not Sure About an Exam?</h5>
                        <p class="text-muted">Get detailed information about any exam before you start.</p>
                        <button class="btn btn-info-blue rounded-pill shadow-sm" id="knowAboutExamBtn"><i class="fas fa-info-circle me-2"></i>Know About Exam</button>
                    </div>
                </div>
                 <div id="examDateDisplay" class="alert alert-info mt-4" style="display: none;">
                    Exam Selected: <span id="displayExamSelected"></span><br>
                    Exam Date: <span id="displayExamDate"></span><br>
                    Days Remaining: <span id="displayDaysRemaining"></span> days
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION 4: AI-GENERATED STUDY PLAN (OUTPUT TABLE) -->
    <section class="study-plan-output-section card-container" style="display: none;">
        <div class="card rounded-4 shadow-sm p-4 mb-4">
            <h2 class="card-title text-center mb-4">AI-Generated Study Plan</h2>
            <div id="studyPlanTableContainer" class="table-responsive">
                <!-- Study plan table will be generated here -->
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Subject</th>
                            <th>Topic</th>
                            <th>Minutes</th>
                            <th>Status</th>
                            <th>Action</th> <!-- New column header -->
                        </tr>
                    </thead>
                    <tbody>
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
    <section class="website-recommendations-section card-container" style="display: none;">
        <div class="card rounded-4 shadow-sm p-4 mb-4">
            <h2 class="card-title text-center mb-4">Recommended Websites for This Exam</h2>
            <div id="websiteRecommendationsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <!-- Website recommendation cards will be generated here -->
            </div>
        </div>
    </section>

    <!-- SECTION 6: AI TOOL RECOMMENDATION CARDS -->
    <section class="ai-tool-recommendations-section card-container" style="display: none;">
        <div class="card rounded-4 shadow-sm p-4 mb-4">
            <h2 class="card-title text-center mb-4">AI Tools to Support Your Exam Preparation</h2>
            <div id="aiToolRecommendationsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <!-- AI tool recommendation cards will be generated here -->
            </div>
        </div>
    </section>

    <!-- SECTION 7: SUCCESS & FAILURE ANALYSIS -->
    <section class="success-failure-analysis-section card-container" style="display: none;">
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
    <section class="exam-benefits-section card-container" style="display: none;">
        <div class="card rounded-4 shadow-sm p-4 mb-4">
            <h2 class="card-title text-center mb-4">Benefits of This Exam</h2>
            <div id="benefitsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <!-- Benefit cards will be generated here -->
            </div>
        </div>
    </section>

    <!-- SECTION 9: AI STUDY STRATEGY TIPS -->
    <section class="ai-study-tips-section card-container" style="display: none;">
        <div class="card rounded-4 shadow-sm p-4 mb-4">
            <h2 class="card-title text-center mb-4">⭐ Smart AI Study Suggestions</h2>
            <div id="studyTipsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <!-- Study tip cards will be generated here -->
            </div>
        </div>
    </section>
</div>


<!-- SECTION 10: YEARLY GOVERNMENT EXAM RECOMMENDATIONS -->
<section id="yearlyExamRecommendationsSection" class="card-container container mt-5">
    <div class="card rounded-4 shadow-sm p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h2 class="card-title mb-0 me-3">Government Exams – Yearly Recommendations</h2>
            <div class="col-md-3 col-12 mt-3 mt-md-0">
                <label for="examYearSelector" class="form-label fw-bold visually-hidden">Select Year</label>
                <select id="examYearSelector" class="form-select form-select-lg">
                    <?php
                    $currentYear = date('Y');
                    for ($y = $currentYear - 1; $y <= $currentYear + 2; $y++) { // Display current year, one past, two future
                        $selected = ($y == $currentYear) ? 'selected' : '';
                        echo "<option value=\"{$y}\" {$selected}>{$y}</option>";
                    }
                    ?>
                </select>
            </div>
        </div>
        <div id="examRecommendationsGrid" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <!-- Exam recommendation cards will be dynamically inserted here -->
        </div>
        <div id="noExamsMessage" class="text-center text-muted mt-4" style="display: none;">
            No exams found for the selected year.
        </div>
    </div>
</section>



<!-- Exam Details Modal -->
<div class="modal fade" id="examDetailsModal" tabindex="-1" aria-labelledby="examDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title text-center w-100" id="examDetailsModalLabel">Detailed Exam Information</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-5">
                <div id="examDetailsContent" class="row row-cols-1 row-cols-md-2 g-4">
                    <!-- Exam details cards will be loaded here dynamically -->
                    <p class="text-center text-muted w-100">Please select an exam to view details.</p>
                </div>
            </div>
            <div class="modal-footer justify-content-center border-0 pt-0">
                <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>
<script src="frontend/js/exam_prep_script.js"></script>