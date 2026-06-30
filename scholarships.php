<?php require_once 'frontend/includes/header.php'; ?>

<style>
    /* Add hover effect for scholarship cards */
    #scholarship-cards-container .card:hover {
        background-color: #f5f5f5 !important; /* A light gray color */
        transition: background-color 0.3s ease;
    }
    #scholarship-login-prompt {
        display: none; /* Hidden by default, shown by JS if not logged in */
        text-align: center;
        margin-top: 30px;
        padding: 20px;
        background-color: #fff3cd;
        border: 1px solid #ffeeba;
        color: #856404;
        border-radius: .25rem;
    }
</style>

<!-- SCHOLARSHIPS SECTION -->
<section id="scholarships-section" class="py-5" style="background-color: #f0f8ff;">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold">Scholarships</h2>

        <!-- Login Prompt -->
        <div id="scholarship-login-prompt" class="alert alert-warning" role="alert">
            Please <a href="<?php echo BASE_URL; ?>/login.php" class="alert-link">log in</a> to filter scholarships and access full functionality.
        </div>

        <!-- Eligibility Filter Form -->
        <div id="scholarship-filter-section">
            <form id="scholarship-filter-form" class="row g-3 align-items-end bg-white p-4 rounded-3 shadow-sm mb-5">
                <div class="col-md">
                    <label for="education-level" class="form-label fw-bold">Education Level</label>
                    <select id="education-level" class="form-select">
                        <option value="">All</option>
                        <option value="10th">10th</option>
                        <option value="12th">12th</option>
                        <option value="Diploma">Diploma</option>
                        <option value="Undergraduate">Undergraduate</option>
                        <option value="Postgraduate">Postgraduate</option>
                    </select>
                </div>
                <div class="col-md">
                    <label for="category" class="form-label fw-bold">Category</label>
                    <select id="category" class="form-select">
                        <option value="">All</option>
                        <option value="General">General</option>
                        <option value="OBC">OBC</option>
                        <option value="SC">SC</option>
                        <option value="ST">ST</option>
                        <option value="EWS">EWS</option>
                        <option value="Minority">Minority</option>
                    </select>
                </div>
                <div class="col-md">
                    <label for="family-income" class="form-label fw-bold">Annual Family Income</label>
                    <select id="family-income" class="form-select">
                        <option value="">All</option>
                        <option value="Below 1 Lakh">Below 1 Lakh</option>
                        <option value="1-3 Lakh">1–3 Lakh</option>
                        <option value="3-5 Lakh">3–5 Lakh</option>
                        <option value="Above 5 Lakh">Above 5 Lakh</option>
                    </select>
                </div>
                <div class="col-md">
                    <label for="gender" class="form-label fw-bold">Gender</label>
                    <select id="gender" class="form-select">
                        <option value="">All</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="button" id="filter-btn" class="btn btn-primary-green w-100">Check Eligibility</button>
                </div>
            </form>
        </div>

        <!-- Scholarship Cards -->
        <div id="scholarship-cards-container" class="row g-4">
            <!-- Scholarship cards will be inserted here by JavaScript -->
        </div>
        <div id="no-scholarships-message" class="text-center" style="display: none;">
            <p class="lead text-muted">No scholarships found for the selected criteria.</p>
        </div>
    </div>
</section>

<script src="<?php echo BASE_URL; ?>/frontend/js/scholarship.js"></script>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/scholarship.css">

<?php require_once 'frontend/includes/footer.php'; ?>
