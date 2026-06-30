<?php
ini_set('display_errors', 0); // Do not display errors to the browser
ini_set('log_errors', 1);     // Log errors to a file
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); // Report all errors except notices and warnings
ob_start(); // Start output buffering
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$pdo = getDBConnection();

// --- ROBUST ONE-TIME DATABASE FIX for study_plans ---
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM `study_plans`");
    $existing_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $columns_to_add = [
        'exam_type' => "ADD COLUMN `exam_type` VARCHAR(50) NULL AFTER `student_id`",
        'exam_name' => "ADD COLUMN `exam_name` VARCHAR(255) NULL AFTER `exam_type`",
        'exam_date' => "ADD COLUMN `exam_date` DATE NULL AFTER `exam_name`",
        'daily_study_hours' => "ADD COLUMN `daily_study_hours` INT NULL AFTER `exam_date`",
        'syllabus_path' => "ADD COLUMN `syllabus_path` VARCHAR(255) NULL AFTER `daily_study_hours`",
        'due_date' => "ADD COLUMN `due_date` DATE NULL AFTER `syllabus_path`"
    ];

    foreach ($columns_to_add as $column_name => $alter_sql_fragment) {
        if (!in_array($column_name, $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE `study_plans` " . $alter_sql_fragment);
            } catch (PDOException $e) {
                // Ignore if adding fails, might be dependency issue handled in next loop
            }
        }
    }
} catch (PDOException $e) {
    error_log("SCHEMA_MIGRATE_FAIL: Could not migrate 'study_plans' table. Error: " . $e->getMessage());
}

// --- ROBUST ONE-TIME DATABASE FIX for daily_insights ---
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM `daily_insights`");
    $existing_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $columns_to_add = [
        'tasks_marked_completed_daily' => "ADD COLUMN `tasks_marked_completed_daily` INT DEFAULT 0 AFTER `tasks_missed`",
        'tasks_marked_uncompleted_daily' => "ADD COLUMN `tasks_marked_uncompleted_daily` INT DEFAULT 0 AFTER `tasks_marked_completed_daily`"
    ];

    foreach ($columns_to_add as $column_name => $alter_sql_fragment) {
        if (!in_array($column_name, $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE `daily_insights` " . $alter_sql_fragment);
            } catch (PDOException $e) {
                // Ignore if adding fails
            }
        }
    }
} catch (PDOException $e) {
    error_log("SCHEMA_MIGRATE_FAIL: Could not migrate 'daily_insights' table. Error: " . $e->getMessage());
}

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['user_name'];
$student_email_address = $_SESSION['user_email']; // Fetch student's email

// Initialize learning style variables with defaults
$learning_style_name = 'N/A';
$learning_style_description = 'No learning style set.';

// Fetch student's first name and learning style
$stmt_student_info = $pdo->prepare("
    SELECT s.name, lsm.name as learning_style_name, lsm.description as learning_style_description
    FROM students s
    LEFT JOIN learning_styles_map lsm ON s.learning_style_id = lsm.id
    WHERE s.id = ?
");
$stmt_student_info->execute([$student_id]);
$student_info = $stmt_student_info->fetch(PDO::FETCH_ASSOC);

if ($student_info) {
    // Update student_name to first name from DB if available, else retain original $student_name from session
    $student_name_parts = explode(' ', $student_info['name']);
    $student_name = $student_name_parts[0] ?? $student_name; // Fallback to current $student_name (from session)

    // Update learning style if available
    if (isset($student_info['learning_style_name'])) {
        $learning_style_name = $student_info['learning_style_name'];
    }
    if (isset($student_info['learning_style_description'])) {
        $learning_style_description = $student_info['learning_style_description'];
    }
}


// Fetch student's points for gamification
$stmt_points = $pdo->prepare("SELECT points FROM students WHERE id = ?");
$stmt_points->execute([$student_id]);
$student_points = $stmt_points->fetchColumn();


// Fetch study streak
$stmt_streak = $pdo->prepare("SELECT current_streak, max_streak FROM study_streaks WHERE student_id = ?");
$stmt_streak->execute([$student_id]);
$streak_data = $stmt_streak->fetch();


$current_streak = $streak_data['current_streak'] ?? 0;
$max_streak = $streak_data['max_streak'] ?? 0;

// Fetch pending parent link requests
$parent_requests = [];
$stmt_parent_requests = $pdo->prepare(
    "SELECT psl.id as parent_approval_id, p.name as parent_name, p.email as parent_email 
     FROM parent_student_link psl
     JOIN parents p ON psl.parent_id = p.id
     WHERE psl.student_id = ? AND psl.status = 'pending'"
);
$stmt_parent_requests->execute([$student_id]);
$parent_requests = $stmt_parent_requests->fetchAll(PDO::FETCH_ASSOC);


// Fetch connected parents
$connected_parents = [];
$stmt_connected_parents = $pdo->prepare(
    "SELECT psl.id as link_id, p.name as parent_name, p.email as parent_email 
     FROM parent_student_link psl
     JOIN parents p ON psl.parent_id = p.id
     WHERE psl.student_id = ? AND psl.status = 'approved'"
);
$stmt_connected_parents->execute([$student_id]);
$connected_parents = $stmt_connected_parents->fetchAll(PDO::FETCH_ASSOC);


// Fetch motivation quote
$stmt_quote = $pdo->query("SELECT quote, author FROM motivation_quotes ORDER BY RAND() LIMIT 1");
$motivation_quote = $stmt_quote->fetch();


// Fetch today's study plan tasks
$today = date('Y-m-d');
$stmt_plan = $pdo->prepare(
    "SELECT spt.id, spt.title, spt.description, spt.status 
     FROM study_plan_tasks spt
     JOIN study_plans sp ON spt.plan_id = sp.id
     WHERE sp.student_id = ? AND DATE(spt.due_date) = ? 
     ORDER BY sp.created_at ASC"
);
$stmt_plan->execute([$student_id, $today]);
$todays_plan = $stmt_plan->fetchAll();




// Fetch recent study plans for the "My Study Plan" card
$stmt_recent_plans = $pdo->prepare(
    "SELECT sp.id, sp.exam_name, sp.exam_date, sp.created_at, sp.status,
            (SELECT COUNT(*) FROM study_plan_tasks WHERE plan_id = sp.id) as total_tasks,
            (SELECT COUNT(*) FROM study_plan_tasks WHERE plan_id = sp.id AND status = 'completed') as completed_tasks
     FROM study_plans sp
     WHERE sp.student_id = ?
     ORDER BY sp.created_at DESC
     LIMIT 3"
);
$stmt_recent_plans->execute([$student_id]);
$recent_study_plans = $stmt_recent_plans->fetchAll();


// Fetch weekly goals completion (placeholder for now, needs more complex logic)
$weekly_goals_completed = 75; // Example value



    

// Fetch daily insights for the chart, including new task activity metrics
$stmt_insights = $pdo->prepare("SELECT insight_date, total_study_minutes, tasks_marked_completed_daily, tasks_marked_uncompleted_daily FROM daily_insights WHERE student_id = ? AND insight_date >= CURDATE() - INTERVAL 6 DAY ORDER BY insight_date ASC");
$stmt_insights->execute([$student_id]);
$daily_insights_data = $stmt_insights->fetchAll();


// Prepare data for Chart.js and extract new task metrics
$full_chart_labels = [];
$full_chart_data = [];
$daily_completed_tasks_metrics = [];
$daily_uncompleted_tasks_metrics = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_label = date('D', strtotime($date));
    $full_chart_labels[] = $day_label;
    
    $found = false;
    foreach ($daily_insights_data as $insight) {
        if ($insight['insight_date'] === $date) {
            $full_chart_data[] = $insight['total_study_minutes'] / 60; // Convert minutes to hours
            $daily_completed_tasks_metrics[] = $insight['tasks_marked_completed_daily'];
            $daily_uncompleted_tasks_metrics[] = $insight['tasks_marked_uncompleted_daily'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $full_chart_data[] = 0; // No data for this day
        $daily_completed_tasks_metrics[] = 0;
        $daily_uncompleted_tasks_metrics[] = 0;
    }
}

// Get yesterday's daily task activity for display in a card
$yesterday_index = 5; // Corresponds to yesterday in our 7-day array (0-6)
$yesterdays_daily_completed_tasks = $daily_completed_tasks_metrics[$yesterday_index] ?? 0;
$yesterdays_daily_uncompleted_tasks = $daily_uncompleted_tasks_metrics[$yesterday_index] ?? 0;


// Calculate weekly tasks completion
$startOfWeek = date('Y-m-d', strtotime('monday this week'));
$endOfWeek = date('Y-m-d', strtotime('sunday this week'));

$stmt_weekly_tasks = $pdo->prepare(
    "SELECT spt.id, spt.status
     FROM study_plan_tasks spt
     JOIN study_plans sp ON spt.plan_id = sp.id
     WHERE sp.student_id = ?
       AND spt.due_date BETWEEN ? AND ?
     ORDER BY spt.due_date ASC"
);
$stmt_weekly_tasks->execute([$student_id, $startOfWeek, $endOfWeek]);
$weekly_tasks = $stmt_weekly_tasks->fetchAll(PDO::FETCH_ASSOC);

$total_weekly_tasks = count($weekly_tasks);
$completed_weekly_tasks = 0;
foreach ($weekly_tasks as $task) {
    if ($task['status'] === 'completed') {
        $completed_weekly_tasks++;
    }
}

$weekly_completion_percentage = ($total_weekly_tasks > 0) ? round(($completed_weekly_tasks / $total_weekly_tasks) * 100) : 0;


$page_title = 'Student Dashboard';
include 'frontend/includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - EduSynch</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <!-- FontAwesome for icons, or similar icon library -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Left Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>EduSynch</h3>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="<?php echo BASE_URL; ?>/student_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/my_study_plan.php"><i class="fas fa-book"></i> My Study Plan</a></li>
                    <!-- <li><a href="<?php echo BASE_URL; ?>/focus_timer.php"><i class="fas fa-clock"></i> Focus Timer</a></li> -->
                    <!-- <li><a href="<?php echo BASE_URL; ?>/daily_insights.php"><i class="fas fa-chart-line"></i> Daily Insights</a></li> -->
                    <li><a href="http://localhost/edusynch/questionnaire.php"><i class="fas fa-brain"></i> Learning Style Report</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/solver.php"><i class="fas fa-lightbulb"></i> Problem Solver</a></li>
                    <!-- <li><a href="#"><i class="fas fa-file-alt"></i> Doubt Solver</a></li> -->
                    <li><a href="http://localhost/edusynch/news.php"><i class="fas fa-bullhorn"></i> News & Updates</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/parent_link_requests_page.php"><i class="fas fa-user-friends"></i> Parent Sync</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/connected_parents_page.php"><i class="fas fa-users"></i> My Parents</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/student_profile.php"><i class="fas fa-user-circle"></i> My Profile</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="main-content-wrapper">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-search">
                    <input type="text" placeholder="Search...">
                    <i class="fas fa-search"></i>
                </div>
                <div class="header-actions">
                    <i class="fas fa-bell"></i>
                    <a href="<?php echo BASE_URL; ?>/student_profile.php" class="text-decoration-none text-dark">
                        <i class="fas fa-user-circle"></i>
                    </a>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="main-content">
                <div class="dashboard-grid">
                    <!-- Welcome Banner -->
                    <div class="card welcome-banner">
                        <div class="welcome-text">
                            <h3 id="welcome-message">Welcome back, <?php echo htmlspecialchars($student_name); ?>!</h3>
                            <p id="dynamic-message">Let's make today productive! Start a study session or review your tasks.</p>
                            
                            <span id="study-session-status-message" class="text-success mt-2 d-block"></span>
                            <button class="btn btn-success" id="start-study-session-btn"><i class="fas fa-play-circle"></i> Start Session</button>
                        </div>
                    </div>

                    <!-- Recent Study Plans Card -->
                    <div class="card recent-study-plans-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3 class="mb-0">Recent Study Plans</h3>
                            <a href="my_study_plan.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        
                        <?php if (empty($recent_study_plans)): ?>
                            <p class="text-muted">No study plans found. <a href="my_study_plan.php">Create one now!</a></p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recent_study_plans as $plan): ?>
                                    <?php 
                                        $total_tasks = $plan['total_tasks'] ?? 0;
                                        $completed_tasks = $plan['completed_tasks'] ?? 0;
                                        $progress = ($total_tasks > 0) ? round(($completed_tasks / $total_tasks) * 100) : 0;
                                    ?>
                                    <div class="list-group-item px-0">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="mb-0 text-truncate" style="max-width: 70%;" title="<?php echo htmlspecialchars($plan['exam_name']); ?>">
                                                <?php echo htmlspecialchars($plan['exam_name']); ?>
                                            </h6>
                                            <small class="text-muted"><?php echo date('M d', strtotime($plan['exam_date'])); ?></small>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar" role="progressbar" style="width: <?php echo $progress; ?>%;" aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-1">
                                            <small class="text-muted"><?php echo $progress; ?>% Done</small>
                                            <a href="view_plan_details.php?plan_id=<?php echo $plan['id']; ?>" class="small text-primary text-decoration-none">View</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                   

                    

                    



                    <!-- Focus Timer module -->
                    <div class="card focus-timer-module">
                        <h3>Focus Timer</h3>
                        <div class="timer-display">25:00</div>

                        <div class="custom-timer-setup mt-3 mb-3">
                            <label for="custom-focus-minutes" class="form-label">Set Custom Timer:</label>
                            <div class="d-flex justify-content-center align-items-center gap-2">
                                <input type="number" id="custom-focus-minutes" class="form-control w-25 text-center" placeholder="Min" min="1" max="360">
                                <span>:</span>
                                <input type="number" id="custom-focus-seconds" class="form-control w-25 text-center" placeholder="Sec" min="0" max="59" value="0">
                                <button id="set-custom-focus-btn" class="btn btn-outline-primary">Set</button>
                            </div>
                        </div>
                        
                        <div class="timer-controls">
                            <button class="btn btn-secondary" id="start-focus-timer-btn"><i class="fas fa-play"></i> Start</button>
                            <button class="btn btn-secondary" id="pause-focus-timer-btn"><i class="fas fa-pause"></i> Pause</button>
                            <button class="btn btn-secondary" id="stop-focus-timer-btn"><i class="fas fa-stop"></i> Stop</button>
                        </div>                    </div>

                    <!-- My Government Exam Plans Card -->
                    <div class="card my-ai-study-plans-card">
                        <h3><i class="fas fa-robot me-2"></i>My Government Exam Plans</h3>
                        <div id="governmentExamPlansList" class="list-group list-group-flush">
                            <!-- AI Generated plans will be loaded here by JavaScript -->
                            <p class="text-center text-muted p-3">Loading AI study plans...</p>
                        </div>
                        <div class="card-footer text-center">
                            <a href="<?php echo BASE_URL; ?>/government_exam_prep.php" class="btn btn-link">Generate New Plan</a>
                        </div>
                    </div>

                    <!-- Morning Habits Booster panel -->
                    <div class="card mood-motivation-panel">
                        <h3>Morning Habits</h3>
                        <p>How are you feeling today?</p>
                       
                        <?php if ($motivation_quote): ?>
                            <p class="motivation-quote">"<?php echo htmlspecialchars($motivation_quote['quote']); ?>" - <?php echo htmlspecialchars($motivation_quote['author']); ?></p>
                        <?php else: ?>
                            <p class="motivation_quote">"The only way to do great work is to love what you do."</p>
                        <?php endif; ?>
                        <p>Start your day right with positive habits!</p>
                        <div class="mt-3 text-center">
                            <a href="<?php echo BASE_URL; ?>/morning_habit_booster.php" class="btn btn-primary">View Morning Habits</a>
                        </div>
                    </div>

               

                    <!-- Daily Task Summary Card -->
                    <div class="card daily-task-summary-card">
                        <h3>Yesterday's Summary</h3>
                        <div class="summary-item">
                            <p class="big-number text-success">
                                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($yesterdays_daily_completed_tasks); ?>
                            </p>
                            <p class="text-muted">Tasks Marked Completed</p>
                        </div>
                        <div class="summary-item mt-3">
                            <p class="big-number text-warning">
                                <i class="fas fa-undo-alt"></i> <?php echo htmlspecialchars($yesterdays_daily_uncompleted_tasks); ?>
                            </p>
                            <p class="text-muted">Tasks Marked Uncompleted</p>
                        </div>
                        <p class="small-text mt-3">Based on activity logged yesterday.</p>
                    </div>

                    <div class="card learning-style-shortcut">
                        <h3><i class="fas fa-brain"></i> Learning Style Report</h3>
                        <?php if ($learning_style_name && $learning_style_name !== 'N/A'): ?>
                            <p class="mb-2">Your style: <strong><?php echo htmlspecialchars($learning_style_name); ?></strong></p>
                            <p class="small-text text-muted"><?php echo htmlspecialchars($learning_style_description); ?></p>
                            <a href="learning_style_report.php" class="btn btn-tertiary mt-3">View Full Report</a>
                        <?php else: ?>
                            <p>Discover your optimal learning methods!</p>
                            <a href="questionnaire.php" class="btn btn-primary mt-3">Take Learning Style Quiz</a>
                        <?php endif; ?>
                    </div>

                    <div class="card parent-connections-card">
                        <h3>Parent Connections</h3>
                        <?php if (!empty($parent_requests)): ?>
                            <p>You have pending parent link requests:</p>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($parent_requests as $request): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($request['parent_name']); ?>
                                        <a href="<?php echo BASE_URL; ?>/parent_link_requests_page.php" class="btn btn-sm btn-info">Review</a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="card-footer text-center">
                                <a href="<?php echo BASE_URL; ?>/parent_link_requests_page.php" class="btn btn-link">Manage Requests</a>
                            </div>
                        <?php elseif (!empty($connected_parents)): ?>
                            <p>You are connected with <?php echo count($connected_parents); ?> parent(s).</p>
                            <p>They can view your summarized progress.</p>
                            <div class="card-footer text-center">
                                <a href="<?php echo BASE_URL; ?>/connected_parents_page.php" class="btn btn-link">View Connected Parents</a>
                            </div>
                        <?php else: ?>
                            <p>Connect with a parent to share your academic journey!</p>
                            <div class="card-footer text-center">
                                <a href="<?php echo BASE_URL; ?>/parent_student_link.php" class="btn btn-primary">Link a Parent</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Streak & Discipline section -->
                    <div class="card streak-discipline-section">
                        <h3>Streak & Discipline</h3>
                        <div class="streak-data">
                            <p class="big-number">🔥 <?php echo htmlspecialchars($current_streak); ?></p>
                            <p class="text-muted">Current Study Streak (Days)</p>
                        </div>
                        <div class="streak-data">
                            <p class="big-number">🏆 <?php echo htmlspecialchars($max_streak); ?></p>
                            <p class="text-muted">Longest Study Streak (Days)</p>
                        </div>
                        <div class="points-data mt-3">
                            <p class="big-number">✨ <?php echo htmlspecialchars($student_points); ?></p>
                            <p class="text-muted">Total Earned Points</p>
                            <p class="small-text">Keep up the great work to earn more rewards!</p>
                        </div>
                    </div>

                    

                    
                </div>
            </main>
        </div>
    </div>

    <!-- Admin Notifications Modal -->
    <div class="modal fade" id="adminNotificationModal" tabindex="-1" aria-labelledby="adminNotificationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="adminNotificationModalLabel">Admin Notifications</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group" id="notificationList">
                        <!-- Notifications will be loaded here via JavaScript -->
                        <div class="text-center py-3">Loading notifications...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo BASE_URL; ?>/frontend/js/main.js"></script>
    <script>
        const BASE_URL = "<?php echo BASE_URL; ?>";
    </script>
    <script src="<?php echo BASE_URL; ?>/frontend/js/student_dashboard.js?v=<?php echo time(); ?>"></script>
    <!-- Chart.js for graphs if used -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Daily Insights Chart
        const ctx = document.getElementById('dailyInsightsChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($full_chart_labels); ?>,
                    datasets: [{
                        label: 'Study Hours',
                        data: <?php echo json_encode($full_chart_data); ?>,
                        backgroundColor: 'rgba(75, 192, 192, 0.6)',
                        borderColor: 'rgba(75, 192, 192, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Hours'
                            }
                        }
                    }
                }
            });
        }

        // Focus Timer Logic (Refactored)
        const timerDisplay = document.querySelector('.timer-display');
        const focusTimerStartBtn = document.querySelector('.focus-timer-module #start-focus-timer-btn');
        const focusTimerPauseBtn = document.querySelector('.focus-timer-module #pause-focus-timer-btn');
        const focusTimerStopBtn = document.querySelector('.focus-timer-module #stop-focus-timer-btn');
        
        // Custom timer elements
        const customMinutesInput = document.getElementById('custom-focus-minutes');
        const customSecondsInput = document.getElementById('custom-focus-seconds');
        const setCustomBtn = document.getElementById('set-custom-focus-btn');
        
        // Welcome banner "Start Study Session" button
        const startStudySessionBtn = document.getElementById('start-study-session-btn');
        const studySessionStatusMessage = document.getElementById('study-session-status-message');

        let timer;
        let isRunning = false;
        let timeLeft = 25 * 60; // Default to 25 minutes (in seconds)
        let initialTime = 25 * 60;
        
        let sessionStartTime = null; // The absolute start time of the entire session
        let lapStartTime = null; // The start time of the current running interval
        let accumulatedElapsedSeconds = 0; // Total time elapsed, excluding pauses

        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = Math.floor(seconds % 60);
            return `${minutes < 10 ? '0' : ''}${minutes}:${remainingSeconds < 10 ? '0' : ''}${remainingSeconds}`;
        }

        function updateTimerDisplay() {
            if(timerDisplay) timerDisplay.textContent = formatTime(timeLeft);
        }

        function startTimer() {
            if (isRunning) return;
            isRunning = true;

            if (!sessionStartTime) {
                sessionStartTime = new Date();
            }
            lapStartTime = new Date(); // Start of the current "lap"

            if(studySessionStatusMessage) {
                studySessionStatusMessage.textContent = 'Study session started!';
                studySessionStatusMessage.className = 'study-session-status-message text-success mt-2 d-block';
            }

            timer = setInterval(() => {
                if (timeLeft > 0) {
                    timeLeft--;
                    updateTimerDisplay();
                } else {
                    stopTimer(true); // Auto-stop when timer runs out
                    alert('Focus session completed!');
                }
            }, 1000);
        }

        function pauseTimer() {
            if (!isRunning) return;
            isRunning = false;
            clearInterval(timer);

            // Add the just-completed lap's time to the accumulator
            const elapsed = (new Date() - lapStartTime) / 1000;
            accumulatedElapsedSeconds += elapsed;
            
            if(studySessionStatusMessage) {
                studySessionStatusMessage.textContent = 'Study session paused.';
                studySessionStatusMessage.className = 'study-session-status-message text-warning mt-2 d-block';
            }
        }

        function stopTimer(completed = false) {
            if (!sessionStartTime) {
                // If the timer was never started, just reset the display.
                timeLeft = initialTime;
                updateTimerDisplay();
                return;
            }

            if (isRunning) {
                pauseTimer(); // This will clear interval and add the final lap time
            }
            
            const total_duration_minutes = Math.round(accumulatedElapsedSeconds / 60);
            const endTime = new Date();

            if (total_duration_minutes > 0) {
                const formData = new FormData();
                formData.append('start_time', sessionStartTime.toISOString().slice(0, 19).replace('T', ' '));
                formData.append('end_time', endTime.toISOString().slice(0, 19).replace('T', ' '));
                formData.append('duration_minutes', total_duration_minutes);
                formData.append('productivity_score', 4.0); // Dummy score for now
                // Future: add distractions logged
                // formData.append('distractions_logged', distractionsLogged);

                fetch('<?php echo BASE_URL; ?>/backend/php/save-focus-session.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Focus session saved:', data.message, 'Points earned:', data.points_earned);
                        alert('Focus session saved! You earned ' + data.points_earned + ' points.');
                    } else {
                        console.error('Error saving focus session:', data.message);
                        alert('Error saving focus session: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Network error:', error);
                    alert('An error occurred while saving the focus session.');
                });
            }

            // Reset all state for a new session
            timeLeft = initialTime;
            accumulatedElapsedSeconds = 0;
            sessionStartTime = null;
            lapStartTime = null;
            isRunning = false;
            updateTimerDisplay();
            
            if(studySessionStatusMessage) {
                const message = completed ? 'Study session completed!' : 'Study session stopped.';
                studySessionStatusMessage.textContent = message;
                studySessionStatusMessage.className = `study-session-status-message mt-2 d-block ${completed ? 'text-info' : 'text-danger'}`;
            }
        }

        // Event listener for setting custom timer
        if (setCustomBtn) {
            setCustomBtn.addEventListener('click', () => {
                if(isRunning) {
                    alert("Cannot set a new timer while one is running. Please stop the current session first.");
                    return;
                }
                let minutes = parseInt(customMinutesInput.value, 10);
                let seconds = parseInt(customSecondsInput.value, 10) || 0;

                if (isNaN(minutes) || minutes < 0 || minutes > 360 || isNaN(seconds) || seconds < 0 || seconds > 59) {
                    alert('Please enter a valid duration (0-360 minutes, 0-59 seconds).');
                    return;
                }
                if (minutes === 0 && seconds === 0) {
                    alert('Timer duration cannot be zero.');
                    return;
                }

                initialTime = (minutes * 60) + seconds;
                timeLeft = initialTime;
                updateTimerDisplay();
                alert('Timer set to ' + formatTime(initialTime) + '!');
            });
        }

        // Event Listeners for the Focus Timer buttons
        if (focusTimerStartBtn) {
            focusTimerStartBtn.addEventListener('click', startTimer);
        }
        if (focusTimerPauseBtn) {
            focusTimerPauseBtn.addEventListener('click', pauseTimer);
        }
        if (focusTimerStopBtn) {
            focusTimerStopBtn.addEventListener('click', () => stopTimer(false)); // Manual stop
        }

        // Event listener for the "Start Study Session" button in the welcome banner
        if (startStudySessionBtn) {
            startStudySessionBtn.addEventListener('click', () => {
                startTimer();
                const timerModule = document.querySelector('.focus-timer-module');
                if (timerModule) {
                    timerModule.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
        
        updateTimerDisplay(); // Initial display

        // Mark as Complete button logic
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('mark-complete-btn')) {
                const button = event.target;
                const taskId = button.dataset.taskId;

                const formData = new FormData();
                formData.append('task_id', taskId);

                fetch('<?php echo BASE_URL; ?>/backend/php/update-task-status.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const planCard = button.closest('.plan-card');
                        if (planCard) {
                            planCard.classList.add('completed-task');
                        }
                        button.remove(); // Remove the button
                        const completedSpan = document.createElement('span');
                        completedSpan.classList.add('badge', 'bg-success');
                        completedSpan.textContent = 'Completed';
                        if (planCard) {
                            planCard.appendChild(completedSpan);
                        }
                        alert('Task marked as complete!');
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error marking task as complete:', error);
                    alert('An error occurred while marking the task as complete.');
                });
            }
        });

        // Notification Bell Icon Click Handler
        const notificationBell = document.querySelector('.header-actions .fa-bell');
        const notificationModal = new bootstrap.Modal(document.getElementById('adminNotificationModal'));
        const notificationList = document.getElementById('notificationList');

        if (notificationBell) {
            notificationBell.addEventListener('click', async () => {
                // Clear previous notifications
                notificationList.innerHTML = '<div class="text-center py-3">Loading notifications...</div>';

                try {
                    const response = await fetch('<?php echo BASE_URL; ?>/backend/php/fetch_admin_notifications_for_student.php');
                    const data = await response.json();

                    if (data.success) {
                        notificationList.innerHTML = ''; // Clear loading message
                        if (data.data.length > 0) {
                            data.data.forEach(notification => {
                                const notificationItem = document.createElement('a');
                                notificationItem.href = '#'; // Or a link to a detailed notification page
                                notificationItem.classList.add('list-group-item', 'list-group-item-action', 'flex-column', 'align-items-start');
                                if (!notification.is_read) {
                                    notificationItem.classList.add('bg-light'); // Highlight unread
                                }
                                notificationItem.innerHTML = `
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1">${notification.subject}</h5>
                                        <small>${new Date(notification.created_at).toLocaleString()}</small>
                                    </div>
                                    <p class="mb-1">${notification.message}</p>
                                    <small class="text-muted">Type: ${notification.notification_type || 'General'}</small>
                                `;
                                notificationItem.addEventListener('click', (e) => {
                                    e.preventDefault();
                                    markNotificationAsRead(notification.id, notificationItem);
                                    // Optionally open detailed view or redirect
                                });
                                notificationList.appendChild(notificationItem);
                            });
                        } else {
                            notificationList.innerHTML = '<div class="text-center py-3 text-muted">No new notifications.</div>';
                        }
                    } else {
                        notificationList.innerHTML = `<div class="alert alert-danger">Error fetching notifications: ${data.message}</div>`;
                        console.error('Error fetching notifications:', data.message);
                    }
                } catch (error) {
                    notificationList.innerHTML = `<div class="alert alert-danger">Network error: ${error.message}</div>`;
                    console.error('Network error fetching notifications:', error);
                }

                notificationModal.show();
            });
        }

        async function markNotificationAsRead(notificationId, notificationElement) {
            try {
                const formData = new FormData();
                formData.append('action', 'mark_read');
                formData.append('notification_id', notificationId);

                const response = await fetch('<?php echo BASE_URL; ?>/backend/php/fetch_admin_notifications_for_student.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    notificationElement.classList.remove('bg-light'); // Remove highlight
                    console.log('Notification marked as read:', notificationId);
                } else {
                    console.error('Error marking notification as read:', data.message);
                }
            } catch (error) {
                console.error('Network error marking notification as read:', error);
            }
        }
    </script>
</body>
</html>
<?php ob_end_flush(); ?>