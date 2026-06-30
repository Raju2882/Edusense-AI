<?php
// backend/php/weekly-parent-cron.php
// This script is intended to be run weekly via a system cron job (e.g., every Sunday evening).

require_once dirname(__FILE__) . '/config.php';
require_once dirname(__FILE__) . '/functions.php';

// Log cron execution start
file_put_contents('cron_log.txt', "[" . date('Y-m-d H:i:s') . "] Weekly parent cron started.\n", FILE_APPEND);

$conn = get_db_connection();
if (!$conn) {
    file_put_contents('cron_log.txt', "[" . date('Y-m-d H:i:s') . "] Failed to connect to database.\n", FILE_APPEND);
    exit();
}

$today = date('Y-m-d');
$last_week_start = date('Y-m-d', strtotime('-7 days', strtotime($today))); // 7 days ago from today

// --- 1. Get all students linked to a parent ---
$stmt = $conn->prepare("SELECT DISTINCT student_id FROM parent_student_link");
$stmt->execute();
$result = $stmt->get_result();
$student_ids = [];
while ($row = $result->fetch_assoc()) {
    $student_ids[] = $row['student_id'];
}
$stmt->close();

foreach ($student_ids as $student_id) {
    // Fetch parent_id for this student
    $parent_stmt = $conn->prepare("SELECT parent_id FROM parent_student_link WHERE student_id = ?");
    $parent_stmt->bind_param("i", $student_id);
    $parent_stmt->execute();
    $parent_result = $parent_stmt->get_result();
    $parent_ids_for_student = [];
    while($row = $parent_result->fetch_assoc()) {
        $parent_ids_for_student[] = $row['parent_id'];
    }
    $parent_stmt->close();

    if (empty($parent_ids_for_student)) {
        continue; // No parent linked, skip
    }

    // --- Calculate Weekly Summary ---
    $stmt = $conn->prepare(" 
        SELECT 
            SUM(completed_study_minutes) AS total_minutes,
            AVG(focus_score) AS avg_focus_score,
            MAX(current_streak_days) AS max_streak_this_week,
            MAX(CASE WHEN completed_study_minutes = (SELECT MAX(completed_study_minutes) FROM student_activity WHERE student_id = ? AND activity_date BETWEEN ? AND ?) THEN activity_date ELSE NULL END) AS best_study_day,
            MIN(CASE WHEN completed_study_minutes = (SELECT MIN(completed_study_minutes) FROM student_activity WHERE student_id = ? AND activity_date BETWEEN ? AND ?) THEN activity_date ELSE NULL END) AS weakest_day
        FROM student_activity
        WHERE student_id = ? AND activity_date BETWEEN ? AND ?
    ");
    $stmt->bind_param("isssisss",
        $student_id, $last_week_start, $today,
        $student_id, $last_week_start, $today,
        $student_id, $last_week_start, $today
    );
    $stmt->execute();
    $weekly_summary_raw = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total_minutes = $weekly_summary_raw['total_minutes'] ?? 0;
    $avg_focus_score = round($weekly_summary_raw['avg_focus_score'] ?? 0, 1);
    $max_streak_this_week = $weekly_summary_raw['max_streak_this_week'] ?? 0;
    $best_day = $weekly_summary_raw['best_study_day'] ? date('D, M d', strtotime($weekly_summary_raw['best_study_day'])) : 'N/A';
    $weakest_day = $weekly_summary_raw['weakest_day'] ? date('D, M d', strtotime($weekly_summary_raw['weakest_day'])) : 'N/A';

    // Fetch current streak from study_streaks table as the weekly summary should reflect the current ongoing streak
    $streak_stmt = $conn->prepare("SELECT current_streak FROM study_streaks WHERE student_id = ?");
    $streak_stmt->bind_param("i", $student_id);
    $streak_stmt->execute();
    $current_streak_data = $streak_stmt->get_result()->fetch_assoc();
    $current_streak = $current_streak_data['current_streak'] ?? 0;
    $streak_stmt->close();


    $message = "Your child's weekly summary (" . date('M d', strtotime($last_week_start)) . " - " . date('M d', strtotime($today)) . "):\n" .
               "- Total study: " . round($total_minutes / 60, 1) . " hours\n" .
               "- Average focus score: {$avg_focus_score}\n" .
               "- Current streak: {$current_streak} days\n" .
               "- Best study day: {$best_day}\n" .
               "- Weakest day: {$weakest_day}\n" .
               "Keep encouraging their learning journey!";

    foreach ($parent_ids_for_student as $parent_id) {
        create_notification($conn, $parent_id, $student_id, 'weekly_summary', $message);
        file_put_contents('cron_log.txt', "[" . date('Y-m-d H:i:s') . "] Notification created: Weekly Summary for student_id: $student_id, parent_id: $parent_id\n", FILE_APPEND);
    }
}

$conn->close();
file_put_contents('cron_log.txt', "[" . date('Y-m-d H:i:s') . "] Weekly parent cron finished.\n", FILE_APPEND);
?>
