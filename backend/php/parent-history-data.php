<?php
// backend/php/parent-history-data.php

require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.', 'data' => []];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit();
}

try {
    // Ensure parent is logged in
    if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
        $response['message'] = 'Authentication required.';
        http_response_code(401);
        echo json_encode($response);
        exit();
    }

    $parent_id = $_SESSION['user_id'];
    $student_id = $_SESSION['viewing_student_id'] ?? null;

    if (!$student_id) {
        $response['message'] = 'No student is currently being viewed.';
        $response['success'] = false; // Explicitly set success to false
        echo json_encode($response);
        exit();
    }

    $pdo = getDBConnection();

    // --- Input Validation for Period ---
    $period = $_GET['period'] ?? 'weekly'; // Default to weekly
    $valid_periods = ['weekly', 'monthly'];
    if (!in_array($period, $valid_periods)) {
        $response['message'] = 'Invalid period specified.';
        http_response_code(400);
        echo json_encode($response);
        exit();
    }

    $end_date = new DateTime();
    $start_date = new DateTime();

    if ($period === 'weekly') {
        $start_date->modify('-6 days'); // Last 7 days including today
    } elseif ($period === 'monthly') {
        $start_date->modify('-29 days'); // Last 30 days including today
    }

    $start_date_str = $start_date->format('Y-m-d');
    $end_date_str = $end_date->format('Y-m-d');

    // --- Fetch Daily Insights Data ---
    // This query fetches all relevant daily data for the specified period
    $stmt_insights = $pdo->prepare("
        SELECT
            insight_date,
            total_study_minutes,
            tasks_completed,
            tasks_missed,
            focus_score,
            distraction_score
        FROM daily_insights
        WHERE student_id = :student_id AND insight_date BETWEEN :start_date AND :end_date
        ORDER BY insight_date ASC
    ");
    $stmt_insights->execute([
        ':student_id' => $student_id,
        ':start_date' => $start_date_str,
        ':end_date' => $end_date_str
    ]);
    $daily_insights = $stmt_insights->fetchAll(PDO::FETCH_ASSOC);

    // --- Process Data for Charts and Summaries ---
    $history_data = [
        'labels' => [],
        'total_study_time' => [], // in hours
        'completed_tasks' => [],
        'missed_tasks' => [],
        'focus_scores' => [],
        'distraction_scores' => [],
        'overall_summary' => [
            'total_study_hours' => 0,
            'total_completed_tasks' => 0,
            'total_missed_tasks' => 0,
            'average_focus_score' => 0,
            'average_distraction_score' => 0,
            'tasks_completion_percentage' => 0,
        ]
    ];

    $total_study_minutes_sum = 0;
    $total_completed_tasks_sum = 0;
    $total_missed_tasks_sum = 0;
    $total_focus_score = 0;
    $total_distraction_score = 0;
    $days_with_data = 0;

    // Populate all dates in the range, filling with zeros if no data for a day
    $current_loop_date = clone $start_date;
    while ($current_loop_date <= $end_date) {
        $date_str = $current_loop_date->format('Y-m-d');
        $history_data['labels'][] = $current_loop_date->format('M d'); // e.g., Jan 01

        $insight_for_day = array_values(array_filter($daily_insights, fn($insight) => $insight['insight_date'] === $date_str));
        $insight_for_day = $insight_for_day[0] ?? null; // Get the first (only) match

        if ($insight_for_day) {
            $study_minutes = $insight_for_day['total_study_minutes'];
            $completed_tasks = $insight_for_day['tasks_completed'];
            $missed_tasks = $insight_for_day['tasks_missed'];
            $focus_score = $insight_for_day['focus_score'];
            $distraction_score = $insight_for_day['distraction_score'];

            $total_study_minutes_sum += $study_minutes;
            $total_completed_tasks_sum += $completed_tasks;
            $total_missed_tasks_sum += $missed_tasks;
            $total_focus_score += $focus_score;
            $total_distraction_score += $distraction_score;
            $days_with_data++;
        } else {
            $study_minutes = 0;
            $completed_tasks = 0;
            $missed_tasks = 0;
            $focus_score = 0;
            $distraction_score = 0;
        }

        $history_data['total_study_time'][] = round($study_minutes / 60, 1);
        $history_data['completed_tasks'][] = $completed_tasks;
        $history_data['missed_tasks'][] = $missed_tasks;
        $history_data['focus_scores'][] = $focus_score;
        $history_data['distraction_scores'][] = $distraction_score;
        
        $current_loop_date->modify('+1 day');
    }

    // Calculate overall summary
    $history_data['overall_summary']['total_study_hours'] = round($total_study_minutes_sum / 60, 1);
    $history_data['overall_summary']['total_completed_tasks'] = $total_completed_tasks_sum;
    $history_data['overall_summary']['total_missed_tasks'] = $total_missed_tasks_sum;
    if ($days_with_data > 0) {
        $history_data['overall_summary']['average_focus_score'] = round($total_focus_score / $days_with_data, 1);
        $history_data['overall_summary']['average_distraction_score'] = round($total_distraction_score / $days_with_data, 1);
    }
    $total_tasks_overall = $total_completed_tasks_sum + $total_missed_tasks_sum;
    if ($total_tasks_overall > 0) {
        $history_data['overall_summary']['tasks_completion_percentage'] = round(($total_completed_tasks_sum / $total_tasks_overall) * 100, 1);
    }


    $response['success'] = true;
    $response['message'] = 'Study history fetched successfully.';
    $response['data'] = $history_data;
    http_response_code(200);

} catch (PDOException $e) {
    $response['message'] = 'Database Error: ' . $e->getMessage();
    http_response_code(500);
    error_log("Parent History Data PDO Error: " . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    http_response_code(500);
    error_log("Parent History Data General Error: " . $e->getMessage());
}

echo json_encode($response);
?>
