<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Ensure parent is logged in
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect('login.php');
}

$parent_id = $_SESSION['user_id'];
$pdo = getDBConnection();

// Fetch all linked students for this parent
$stmt_students = $pdo->prepare(
    "SELECT s.id, s.name 
     FROM students s
     JOIN parent_student_link psl ON s.id = psl.student_id
     WHERE psl.parent_id = ? AND psl.status = 'linked'"
);
$stmt_students->execute([$parent_id]);
$linked_students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);

$current_student_id = null;
$student_name = "N/A";

// Determine the current student to display insights for
if (!empty($linked_students)) {
    if (isset($_GET['student_id'])) {
        $requested_student_id = (int)$_GET['student_id'];
        foreach ($linked_students as $student) {
            if ($student['id'] === $requested_student_id) {
                $current_student_id = $requested_student_id;
                $student_name = htmlspecialchars($student['name']);
                break;
            }
        }
    }
    // If no valid student in URL or not set, default to the first one
    if ($current_student_id === null) {
        $current_student_id = $linked_students[0]['id'];
        $student_name = htmlspecialchars($linked_students[0]['name']);
    }
}

// Store the selected student ID in the session for backend data handlers
$_SESSION['viewing_student_id'] = $current_student_id;

include 'frontend/includes/header.php';
?>
<link rel="stylesheet" href="frontend/css/parent_dashboard.css">
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="parent-dashboard-container">
    <div class="dashboard-header mb-4">
        <h2><i class="fas fa-chart-line"></i> Academic Insights for <?php echo $student_name; ?></h2>
        <?php if (!empty($linked_students)): ?>
            <form action="parent_child_insights.php" method="GET" id="studentSelectorForm" class="d-inline-block ms-3">
                <select name="student_id" id="studentSelect" class="form-select">
                    <option value="">Select a student</option>
                    <?php foreach ($linked_students as $student): ?>
                        <option value="<?php echo $student['id']; ?>" <?php if ($student['id'] === $current_student_id) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($student['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php else: ?>
            <p class="text-muted mt-2">No students linked. Please link a student to view insights.</p>
        <?php endif; ?>
    </div>

    <?php if ($current_student_id): // Only show dashboard grid if a student is selected and linked ?>
    <div class="dashboard-grid" data-studentid="<?php echo $current_student_id; ?>">
        <!-- Today Study Summary (Top Card) -->
        <div class="card summary-card" id="today-study-summary">
            <h3>Today's Study Summary</h3>
            <p>Planned: <span id="plannedStudyHours">0</span> hrs</p>
            <p>Completed: <span id="completedStudyTime">0</span> hrs</p>
            <p>Tasks: <span id="tasksDone">0</span> / <span id="totalTasks">0</span></p>
            <p class="status" id="studyStatus">Loading...</p>
        </div>

        <!-- Small Insight Cards -->
        <div class="insight-cards-container">
            <div class="insight-card">
                <i class="fas fa-check-circle study-completion-icon"></i>
                <p>Yesterday's Activity</p>
                <span id="activitiesCompletedYesterday">0</span>
            </div>
            <div class="insight-card">
                <i class="fas fa-stopwatch focus-minutes-icon"></i>
                <p>Distraction Score</p>
                <span id="distractionScore">0</span>
            </div>
            <div class="insight-card">
                <i class="fas fa-fire-alt streak-icon"></i>
                <p>Streak Count</p>
                <span id="currentStreak">0</span> days
            </div>
            <div class="insight-card">
                <i class="far fa-smile mood-icon"></i>
                <p>Mood Indicator</p>
                <span id="moodIndicator">Neutral</span>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="card chart-card">
            <h3>Weekly Study Time (Hours)</h3>
            <canvas id="weeklyStudyChart"></canvas>
        </div>
        <div class="card chart-card">
            <h3>Focus Score Trend</h3>
            <canvas id="focusScoreChart"></canvas>
        </div>

        <!-- Missed-Study Alerts Box -->
        <div class="card alerts-card">
            <h3><i class="fas fa-bell"></i> Recent Alerts</h3>
            <ul id="recent-alerts-list" class="list-group list-group-flush">
                <li class="list-group-item">No recent alerts.</li>
            </ul>
        </div>

        <!-- Weekly Summary Card -->
        <div class="card weekly-summary-card">
            <h3>Weekly Summary</h3>
            <p>Total Study: <span id="weeklyTotalMinutes">0</span> min</p>
            <p>Best Day: <span id="weeklyBestDay">N/A</span></p>
            <p>Weakest Day: <span id="weeklyWeakestDay">N/A</span></p>
            <p>Current Streak: <span id="weeklyCurrentStreak">0</span> days</p>
            <p>Motivation Level: <span id="weeklyMotivationLevel">N/A</span></p>
            <p>Top Topic: <span id="weeklyTopTopic">N/A</span></p>
        </div>

        <!-- AI Behaviour Insights Section -->
        <div class="card ai-insights-card shadow-sm mb-4">
            <h5 class="card-title"><i class="fas fa-brain text-purple"></i> AI Insights & Suggestions</h5>
            <div id="aiInsightsContent">
                <p>Loading AI insights...</p>
            </div>
        </div>

        <!-- Parent Suggestion Box -->
        <div class="card suggestions-card">
            <h3><i class="fas fa-lightbulb"></i> Suggestions for You</h3>
            <ul id="parent-suggestions-list">
                <li>Loading suggestions...</li>
            </ul>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-info" role="alert">
            Please link a student account to view their academic insights. You can do this from your <a href="parent_dashboard.php">dashboard</a>.
        </div>
    <?php endif; ?>
</div>

<!-- Custom JS for Parent Dashboard -->
<script src="frontend/js/parent_dashboard.js"></script>

<?php
include 'frontend/includes/footer.php';
?>