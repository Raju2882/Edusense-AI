<?php
header('Content-Type: application/json');
require_once 'config.php';
require_once 'functions.php';

$response = ['success' => false, 'message' => ''];

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    http_response_code(401);
    $response['message'] = 'Unauthorized access.';
    echo json_encode($response);
    exit();
}

$student_id = $_SESSION['user_id'];
$pdo = getDBConnection();

try {
    $report = [];
    $today = date('Y-m-d');
    $seven_days_ago = date('Y-m-d', strtotime('-7 days'));

    // --- 1. Task Completion ---
    // Tasks Completed Today
    $stmt = $pdo->prepare("SELECT COUNT(id) FROM student_activity_log WHERE student_id = ? AND activity_type = 'task_completed' AND DATE(timestamp) = ?");
    $stmt->execute([$student_id, $today]);
    $report['tasksCompletedToday'] = $stmt->fetchColumn();

    // Tasks Remaining Today (Requires joining study_plan_tasks and filtering)
    // This is a more complex query. Assuming tasks are only "Pending" or "Completed"
    $stmt = $pdo->prepare("
        SELECT COUNT(spt.id)
        FROM study_plan_tasks spt
        JOIN study_plans sp ON spt.plan_id = sp.id
        WHERE sp.student_id = ?
        AND DATE(spt.due_date) = ?
        AND spt.status = 'Pending'
    ");
    $stmt->execute([$student_id, $today]);
    $report['tasksRemainingToday'] = $stmt->fetchColumn();

    // Total Tasks Completed (Last 7 Days)
    $stmt = $pdo->prepare("SELECT COUNT(id) FROM student_activity_log WHERE student_id = ? AND activity_type = 'task_completed' AND DATE(timestamp) BETWEEN ? AND ?");
    $stmt->execute([$student_id, $seven_days_ago, $today]);
    $totalCompletedTasksLast7Days = $stmt->fetchColumn();
    $report['totalTasksCompletedLast7Days'] = $totalCompletedTasksLast7Days;

    // Calculate Overall Task Completion Rate for the last 7 days
    $stmt = $pdo->prepare("
        SELECT COUNT(spt.id)
        FROM study_plan_tasks spt
        JOIN study_plans sp ON spt.plan_id = sp.id
        WHERE sp.student_id = ?
        AND spt.due_date BETWEEN ? AND ?
    ");
    $stmt->execute([$student_id, $seven_days_ago, $today]);
    $totalAssignedTasksLast7Days = $stmt->fetchColumn();

    if ($totalAssignedTasksLast7Days > 0) {
        $report['overallCompletionRate'] = round(($totalCompletedTasksLast7Days / $totalAssignedTasksLast7Days) * 100, 1);
    } else {
        $report['overallCompletionRate'] = 0; // No tasks assigned in the period
    }

    // --- 2. Focus & Productivity ---
    // Total Focus Minutes Today
    $stmt = $pdo->prepare("SELECT SUM(JSON_EXTRACT(activity_details, '$.duration_minutes')) FROM student_activity_log WHERE student_id = ? AND activity_type = 'focus_session_completed' AND DATE(timestamp) = ?");
    $stmt->execute([$student_id, $today]);
    $report['totalFocusMinutesToday'] = (int)$stmt->fetchColumn();

    // Longest Focus Session Today
    $stmt = $pdo->prepare("SELECT MAX(JSON_EXTRACT(activity_details, '$.duration_minutes')) FROM student_activity_log WHERE student_id = ? AND activity_type = 'focus_session_completed' AND DATE(timestamp) = ?");
    $stmt->execute([$student_id, $today]);
    $report['longestFocusSessionToday'] = (int)$stmt->fetchColumn();

    // Average Productivity Score Today (assuming score is stored as number)
    $stmt = $pdo->prepare("SELECT AVG(JSON_EXTRACT(activity_details, '$.productivity_score')) FROM student_activity_log WHERE student_id = ? AND activity_type = 'focus_session_completed' AND DATE(timestamp) = ?");
    $stmt->execute([$student_id, $today]);
    $report['averageProductivityScore'] = round((float)$stmt->fetchColumn(), 1);

    // Distractions Logged Today
    $stmt = $pdo->prepare("SELECT SUM(JSON_EXTRACT(activity_details, '$.distractions_logged')) FROM student_activity_log WHERE student_id = ? AND activity_type = 'focus_session_completed' AND DATE(timestamp) = ?");
    $stmt->execute([$student_id, $today]);
    $report['distractionsLoggedToday'] = (int)$stmt->fetchColumn();

    // --- 3. Health & Well-being (Mood) ---
    // Today's Mood
    $stmt = $pdo->prepare("SELECT mood FROM student_mood_logs WHERE student_id = ? AND log_date = ? ORDER BY log_date DESC LIMIT 1");
    $stmt->execute([$student_id, $today]);
    $report['todaysMood'] = $stmt->fetchColumn() ?: 'Not logged';

    // Average Mood Last 7 Days
    // Mood to numerical mapping
    $mood_map = [
        'Very Happy' => 5,
        'Happy'      => 4,
        'Neutral'    => 3,
        'Sad'        => 2,
        'Very Sad'   => 1
    ];

    $stmt = $pdo->prepare("SELECT mood FROM student_mood_logs WHERE student_id = ? AND log_date BETWEEN ? AND ?");
    $stmt->execute([$student_id, $seven_days_ago, $today]);
    $moods = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $total_mood_score = 0;
    $mood_count = 0;
    foreach ($moods as $mood) {
        if (isset($mood_map[$mood])) {
            $total_mood_score += $mood_map[$mood];
            $mood_count++;
        }
    }

    if ($mood_count > 0) {
        $average_numerical_mood = $total_mood_score / $mood_count;
        // Convert numerical average back to a descriptive string
        if ($average_numerical_mood >= 4.5) {
            $report['averageMoodLast7Days'] = 'Generally Very Happy';
        } elseif ($average_numerical_mood >= 3.5) {
            $report['averageMoodLast7Days'] = 'Generally Happy';
        } elseif ($average_numerical_mood >= 2.5) {
            $report['averageMoodLast7Days'] = 'Generally Neutral';
        } elseif ($average_numerical_mood >= 1.5) {
            $report['averageMoodLast7Days'] = 'Generally Sad';
        } else {
            $report['averageMoodLast7Days'] = 'Generally Very Sad';
        }
    } else {
        $report['averageMoodLast7Days'] = 'N/A'; // No mood data for the period
    }

    // --- 4. Achievements ---
    // Points Earned Today
    // Need to sum points_earned from activity_details for task_completed and focus_session_completed
    $stmt = $pdo->prepare("
        SELECT SUM(COALESCE(JSON_EXTRACT(activity_details, '$.points_earned'), 0))
        FROM student_activity_log
        WHERE student_id = ? AND (activity_type = 'task_completed' OR activity_type = 'focus_session_completed')
        AND DATE(timestamp) = ?
    ");
    $stmt->execute([$student_id, $today]);
    $report['pointsEarnedToday'] = (int)$stmt->fetchColumn();

    // Study Plans Generated Today
    $stmt = $pdo->prepare("SELECT COUNT(id) FROM student_activity_log WHERE student_id = ? AND activity_type = 'study_plan_generated' AND DATE(timestamp) = ?");
    $stmt->execute([$student_id, $today]);
    $report['studyPlansGeneratedToday'] = (int)$stmt->fetchColumn();

    // Badges Earned (Last 7 Days) - requires student_badges table and logic
    $report['badgesEarnedLast7Days'] = 0; // Placeholder for now

    // --- 5. Recent Activities ---
    $stmt = $pdo->prepare("SELECT activity_type, activity_details, timestamp FROM student_activity_log WHERE student_id = ? ORDER BY timestamp DESC LIMIT 10");
    $stmt->execute([$student_id]);
    $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Decode JSON details for recent activities
    foreach ($recentActivities as &$activity) {
        if ($activity['activity_details']) {
            $activity['activity_details'] = json_decode($activity['activity_details'], true);
        } else {
            $activity['activity_details'] = [];
        }
    }
    $report['recentActivities'] = $recentActivities;


    $response['success'] = true;
    $response['report'] = $report;

} catch (PDOException $e) {
    error_log("Daily Insights Report Error: " . $e->getMessage());
    $response['message'] = 'Database error fetching report.';
    http_response_code(500);
} catch (Exception $e) {
    error_log("Daily Insights Report General Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
    http_response_code(500);
}

echo json_encode($response);
