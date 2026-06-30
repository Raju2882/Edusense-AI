<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// 1. Ensure parent is logged in
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect('login.php');
}

$parent_id = $_SESSION['user_id'];
$pdo = getDBConnection();

// 2. Fetch all linked students for this parent

$stmt_students = $pdo->prepare(

        "SELECT s.id, s.name, psl.status AS link_status, psl.notified_parent, psl.id AS link_id

         FROM students s

         JOIN parent_student_link psl ON s.id = psl.student_id

         WHERE psl.parent_id = ? AND (psl.status = 'linked' OR psl.status = 'pending')"

);

$stmt_students->execute([$parent_id]);

$linked_students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);



// Check for newly approved links and notify parent

foreach ($linked_students as $index => $student) {

    if ($student['link_status'] === 'linked' && $student['notified_parent'] == 0) {

                $_SESSION['parent_flash_message'] = [

                    'type' => 'success',

                    'text' => 'Your child ' . htmlspecialchars($student['name']) . ' has successfully approved your link request! You can now view their activities and insights.'

                ];



        // Update notified_parent flag in the database

        $stmt_update_notification = $pdo->prepare("UPDATE parent_student_link SET notified_parent = TRUE WHERE id = ?");

        $stmt_update_notification->execute([$student['link_id']]);



        // Redirect to self to display message and clear post data

        header('Location: ' . BASE_URL . '/parent_dashboard.php');

        exit(); // Important to exit after header redirect

    }

}



error_log("Parent Dashboard - Linked Students for parent_id " . $parent_id . ": " . print_r($linked_students, true));

// 3. Determine the current student to display
$current_student_id = null;
$student_details = null;
$current_student_link_status = null;
$first_approved_student_id = null; // Initialize this variable

if (!empty($linked_students)) {
    // Prioritize student_id from URL
    if (isset($_GET['student_id'])) {
        $requested_student_id = (int)$_GET['student_id'];
        // Ensure the requested student is actually linked to this parent and get their status
        foreach ($linked_students as $student) {
            if ($student['id'] === $requested_student_id) {
                $current_student_id = $requested_student_id;
                $current_student_link_status = $student['link_status'];
                break;
            }
        }
    }

    // If no valid student in URL, or the requested one is not found/invalid,
    // try to find the first LINKED student to default to.
    if ($current_student_id === null || $current_student_link_status !== 'linked') {
        foreach ($linked_students as $student) {
            if ($student['link_status'] === 'linked') {
                $current_student_id = $student['id'];
                $current_student_link_status = $student['link_status'];
                $first_approved_student_id = $student['id']; // Capture the ID of the first linked student
                break;
            }
        }
    } else {
        // If the current student from URL is linked, set first_approved_student_id to it
        $first_approved_student_id = $current_student_id;
    }

    // If still no linked student found, but there are pending students,
    // we might want to default to the first pending student for initial display on selection view
    // but ensure detail view is not shown. This logic will handle it by keeping $current_student_id as null
    // if no linked student is found to default to.

    // 4. Fetch details for the current student ONLY IF it's a linked student
    if ($current_student_id !== null && $current_student_link_status === 'linked') {
        $stmt_student_details = $pdo->prepare(
            "SELECT s.name, s.email, lsm.name AS learning_style_name
             FROM students s
             LEFT JOIN learning_styles_map lsm ON s.learning_style_id = lsm.id
             WHERE s.id = ?"
        );
        $stmt_student_details->execute([$current_student_id]);
        $student_details = $stmt_student_details->fetch(PDO::FETCH_ASSOC);
    }
}

// Store the selected student ID in the session for the backend data handler to use
// Only store if it's a linked student for detail view, otherwise keep it null for the backend data handler
if ($current_student_id !== null && $current_student_link_status === 'linked') {
    $_SESSION['viewing_student_id'] = $current_student_id;
} else {
    unset($_SESSION['viewing_student_id']); // Ensure backend doesn't try to fetch for a non-approved student
}


include 'frontend/includes/header.php';
?>
<link rel="stylesheet" href="frontend/css/parent_dashboard.css">
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="parent-dashboard-container">
            <div class="welcome-message">
                <p><i class="fas fa-hand-sparkles me-2"></i>Welcome, Parent! Stay connected with your child’s learning journey.</p>
            </div>

            <?php if (isset($_SESSION['parent_flash_message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['parent_flash_message']['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($_SESSION['parent_flash_message']['text']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['parent_flash_message']); ?>
            <?php endif; ?>

            <?php if ($current_student_id && $student_details): ?>
                
                <!-- Student Detail View -->
                <div class="student-selection mb-4">
                    <a href="parent_dashboard.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Back to All Students</a>
                </div>
                
                <h2><?php echo htmlspecialchars($student_details['name']); ?>'s Dashboard</h2>

                <div id="studentDashboardData" class="dashboard-data-section">
                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-calendar-day text-info"></i> Today's Study Summary</h5>
                                    <p class="card-text">Planned Hours: <strong id="plannedStudyHours">--</strong></p>
                                    <p class="card-text">Completed Time: <strong id="completedStudyTime">--</strong> hours</p>
                                    <p class="card-text">Tasks Done: <strong id="tasksDone">--</strong> / <span id="totalTasks">--</span></p>
                                    <p class="card-text">Status: <strong id="studyStatus">--</strong></p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-list-check text-success"></i> Yesterday's Activity</h5>
                                    <p class="card-text">Completed Activities: <strong id="activitiesCompletedYesterday">--</strong></p>
                                    <p class="card-text">Uncompleted Tasks: <strong id="tasksUncompletedYesterday">--</strong></p>
                                    <small class="text-muted">Includes tasks and habits.</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-fire text-warning"></i> Streak & Focus</h5>
                                    <p class="card-text">Current Streak: <strong id="currentStreak">--</strong> days</p>
                                    <p class="card-text">Last Mood: <strong id="moodIndicator">--</strong></p>
                                    <p class="card-text">Distraction Score: <strong id="distractionScore">--</strong></p>
                                </div>
                            </div>
                        </div>
                    </div> <!-- End of the first row containing the three data cards -->

                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-bell text-danger"></i> Recent Alerts</h5>
                                    <ul id="recent-alerts-list" class="list-group list-group-flush">
                                        <!-- Alerts will be dynamically loaded here by JavaScript -->
                                        <li class="list-group-item">No new alerts.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div> <!-- End of the new row for Recent Alerts -->

                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-calendar-week text-info"></i> Weekly Summary</h5>
                                    <p class="card-text">Total Study (mins): <strong id="weeklyTotalMinutes">--</strong></p>
                                    <p class="card-text">Best Study Day: <strong id="weeklyBestDay">--</strong></p>
                                    <p class="card-text">Weakest Day: <strong id="weeklyWeakestDay">--</strong></p>
                                    <p class="card-text">Current Streak: <strong id="weeklyCurrentStreak">--</strong> days</p>
                                    <p class="card-text">Motivation Level: <strong id="weeklyMotivationLevel">--</strong></p>
                                    <p class="card-text">Top Topic: <strong id="weeklyTopTopic">--</strong></p>
                                </div>
                            </div>
                        </div>
                    </div> <!-- End of new row for Weekly Summary -->

                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-brain text-purple"></i> AI Insights & Suggestions</h5>
                            <div id="aiInsightsContent">
                                <p>Loading AI insights...</p>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-tasks text-info"></i> Task Summary</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Completed Tasks</h6>
                                    <ul id="completed-tasks-list" class="list-group"></ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Incomplete Tasks</h6>
                                    <ul id="incomplete-tasks-list" class="list-group"></ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>

                <!-- Student Selection View -->
                <div class="row mt-4">
                    <?php if (!empty($linked_students)): ?>
                        <?php foreach ($linked_students as $student): ?>
                            <div class="col-md-6 mb-4">
                                <?php if ($student['link_status'] === 'linked'): ?>
                                    <div class="card dashboard-card h-100 shadow-sm" style="cursor: pointer;" onclick="location.href='parent_dashboard.php?student_id=<?php echo $student['id']; ?>';">
                                        <div class="card-body text-center">
                                            <i class="fas fa-user-graduate fa-3x mb-3 text-primary"></i>
                                            <h5 class="card-title">Know About <?php echo htmlspecialchars($student['name']); ?></h5>
                                            <p class="card-text text-muted">View <?php echo htmlspecialchars($student['name']); ?>'s progress and insights.</p>
                                            <a href="parent_dashboard.php?student_id=<?php echo $student['id']; ?>" class="btn btn-primary mt-3">View Dashboard</a>
                                        </div>
                                    </div>
                                <?php else: // status is pending or other non-approved status ?>
                                    <div class="card dashboard-card h-100 shadow-sm border-warning">
                                        <div class="card-body text-center">
                                            <i class="fas fa-hourglass-half fa-3x mb-3 text-warning"></i>
                                            <h5 class="card-title">Pending Approval: <?php echo htmlspecialchars($student['name']); ?></h5>
                                            <p class="card-text text-muted">Awaiting approval from <?php echo htmlspecialchars($student['name']); ?>.</p>
                                            <button class="btn btn-warning mt-3 disabled" disabled>Approval Pending</button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>



                    <div class="col-md-6 mb-4">
                        <div class="card dashboard-card h-100 shadow-sm" style="cursor: pointer;" onclick="location.href='parent_student_link.php';">
                            <div class="card-body text-center">
                                <i class="fas fa-plus-circle fa-3x mb-3 text-success"></i>
                                <h5 class="card-title">Link Another Child</h5>
                                <p class="card-text text-muted">Connect another child’s account to monitor their progress.</p>
                                <a href="parent_student_link.php" class="btn btn-success mt-3">Link Child Account</a>
                            </div>
                        </div>
                    </div>

                    <?php if ($first_approved_student_id !== null): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card dashboard-card h-100 shadow-sm" style="cursor: pointer;" onclick="location.href='parent_dashboard.php?student_id=<?php echo $first_approved_student_id; ?>';">
                            <div class="card-body text-center">
                                <i class="fas fa-chart-line fa-3x mb-3 text-primary"></i>
                                <h5 class="card-title">View Student Activities</h5>
                                <p class="card-text text-muted">Access the detailed activity dashboard for your primary child.</p>
                                <a href="parent_dashboard.php?student_id=<?php echo $first_approved_student_id; ?>" class="btn btn-primary mt-3">View Activities</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            <?php endif; ?>
        </div>

<script>
/**
 * Professional Auto-dismiss for Flash Messages
 * Dismisses Bootstrap alerts after 5 seconds
 */
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(function(alert) {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        });
    }, 5000);
});
</script>

<?php if (isset($current_student_id) && $current_student_id): ?>
<script src="frontend/js/parent_dashboard.js?v=<?php echo time(); ?>"></script>
<?php endif; ?>

<?php
include 'frontend/includes/footer.php';
?>