<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Ensure parent is logged in
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect('login.php');
}

// Ensure a student is selected to view
if (!isset($_SESSION['viewing_student_id'])) {
    // If no student is selected, redirect to parent dashboard or a page to select a student
    redirect('parent_dashboard.php?message=Please select a student to view their history.');
}

$page_title = 'Parent Study History';
include 'frontend/includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - EduSynch</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .history-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .summary-card {
            background-color: #f8f9fa;
            border-left: 5px solid #007bff;
        }
        .chart-card {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>

<div class="history-container">
    <h2 class="mb-4 text-center">Study History for <span id="studentNameDisplay">Your Student</span></h2>

    <div class="d-flex justify-content-between mb-4">
        <div class="filter-options">
            <label for="historyPeriod" class="form-label">Select Period:</label>
            <select id="historyPeriod" class="form-select">
                <option value="weekly" selected>Last 7 Days</option>
                <option value="monthly">Last 30 Days</option>
            </select>
        </div>
        <a href="parent_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card summary-card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="fas fa-clock"></i> Total Study Time</h5>
                    <p class="card-text fs-4" id="totalStudyTime">0 Hours</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card summary-card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="fas fa-check-circle"></i> Tasks Completed</h5>
                    <p class="card-text fs-4" id="tasksCompleted">0</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card summary-card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="fas fa-times-circle"></i> Tasks Missed</h5>
                    <p class="card-text fs-4" id="tasksMissed">0</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card summary-card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="fas fa-percentage"></i> Completion Rate</h5>
                    <p class="card-text fs-4" id="completionRate">0%</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card chart-card h-100">
                <div class="card-body">
                    <h5 class="card-title">Study Time Trend (Hours)</h5>
                    <canvas id="studyTimeChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card chart-card h-100">
                <div class="card-body">
                    <h5 class="card-title">Tasks Performance</h5>
                    <canvas id="tasksPerformanceChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card chart-card h-100">
                <div class="card-body">
                    <h5 class="card-title">Focus Score Trend</h5>
                    <canvas id="focusScoreChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card chart-card h-100">
                <div class="card-body">
                    <h5 class="card-title">Distraction Score Trend</h5>
                    <canvas id="distractionScoreChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS for Parent Study History -->
<script src="frontend/js/parent_study_history.js"></script>
</body>
</html>

<?php
include 'frontend/includes/footer.php';
?>
