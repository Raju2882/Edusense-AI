<?php
session_start();
require_once 'config.php';
require_once 'functions.php';



header('Content-Type: application/json');

try {
    // Original code below is currently bypassed.
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Student not logged in']);
        exit;
    }

    $student_id = $_SESSION['user_id'];
    $pdo = getDBConnection();

    // Fetch student's first name and learning style
    $stmt_student_info = $pdo->prepare("
        SELECT s.name, lsm.name as learning_style_name, lsm.description as learning_style_description
        FROM students s
        LEFT JOIN learning_styles_map lsm ON s.learning_style_id = lsm.id
        WHERE s.id = ?
    ");
    $stmt_student_info->execute([$student_id]);
    $student_info = $stmt_student_info->fetch(PDO::FETCH_ASSOC);
    $student_name = $student_info ? explode(' ', $student_info['name'])[0] : 'Student';
    $learning_style_name = $student_info['learning_style_name'] ?? 'N/A';
    $learning_style_description = $student_info['learning_style_description'] ?? 'No learning style set.';

    // Get the start and end of the current week (Monday to Sunday)
    $start_of_week = date('Y-m-d', strtotime('monday this week'));
    $end_of_week = date('Y-m-d', strtotime('sunday this week'));
    $today = date('Y-m-d');

    // Fetch tasks for the current week
    $stmt_weekly_tasks = $pdo->prepare("
        SELECT
            COUNT(spt.id) as total_tasks,
            SUM(CASE WHEN spt.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
        FROM study_plan_tasks spt
        JOIN study_plans sp ON spt.plan_id = sp.id
        WHERE sp.student_id = ? AND spt.due_date BETWEEN ? AND ?
    ");
    $stmt_weekly_tasks->execute([$student_id, $start_of_week, $end_of_week]);
    $task_summary = $stmt_weekly_tasks->fetch(PDO::FETCH_ASSOC);

    $total_weekly_tasks = $task_summary['total_tasks'] ?? 0;
    $completed_weekly_tasks = $task_summary['completed_tasks'] ?? 0;

    $weekly_progress = 0;
    if ($total_weekly_tasks > 0) {
        $weekly_progress = ($completed_weekly_tasks / $total_weekly_tasks) * 100;
    }

    // 1. Fetch Today's Study Plan
    $today_study_plan = [];
    $stmt_today_plan = $pdo->prepare("
        SELECT sp.id as plan_id, sp.title, sp.description, sp.status as plan_status, spt.id as task_id, spt.title as task_title, spt.description as task_description, spt.status as task_status
        FROM study_plans sp
        LEFT JOIN study_plan_tasks spt ON sp.id = spt.plan_id
        WHERE sp.student_id = ? AND spt.due_date = ?
        ORDER BY spt.id
    ");
    $stmt_today_plan->execute([$student_id, $today]);
    $plan_data = $stmt_today_plan->fetchAll(PDO::FETCH_ASSOC);

    if ($plan_data) {
        $today_study_plan['plan_title'] = $plan_data[0]['title'];
        $today_study_plan['plan_description'] = $plan_data[0]['description'];
        $today_study_plan['plan_status'] = $plan_data[0]['plan_status'];
        $today_study_plan['tasks'] = [];
        foreach ($plan_data as $task) {
            $today_study_plan['tasks'][] = [
                'task_id' => $task['task_id'],
                'title' => $task['task_title'],
                'description' => $task['task_description'],
                'status' => $task['task_status']
            ];
        }
    }

    // 2. Fetch Today's Focus Timer Statistics
    $focus_stats = [
        'total_focus_minutes' => 0,
        'num_sessions' => 0,
        'total_distractions' => 0
    ];
    $stmt_focus_stats = $pdo->prepare("
        SELECT SUM(duration_minutes) as total_focus_minutes, COUNT(*) as num_sessions, SUM(distractions_logged) as total_distractions
        FROM focus_sessions
        WHERE student_id = ? AND DATE(end_time) = ?
    ");
    $stmt_focus_stats->execute([$student_id, $today]);
    $focus_data = $stmt_focus_stats->fetch(PDO::FETCH_ASSOC);
    if ($focus_data) {
        $focus_stats['total_focus_minutes'] = $focus_data['total_focus_minutes'] ?? 0;
        $focus_stats['num_sessions'] = $focus_data['num_sessions'] ?? 0;
        $focus_stats['total_distractions'] = $focus_data['total_distractions'] ?? 0;
    }

    // 3. Fetch Daily Insight Summary for today
    $daily_insight_summary = [];
    $stmt_daily_insight = $pdo->prepare("
        SELECT total_study_minutes, tasks_completed, tasks_missed, focus_score, distraction_score
        FROM daily_insights
        WHERE student_id = ? AND insight_date = ?
    ");
    $stmt_daily_insight->execute([$student_id, $today]);
    $daily_insight_summary = $stmt_daily_insight->fetch(PDO::FETCH_ASSOC);
    // Ensure default values if no insight found for today
    if (!$daily_insight_summary) {
        $daily_insight_summary = [
            'total_study_minutes' => 0,
            'tasks_completed' => 0,
            'tasks_missed' => 0,
            'focus_score' => 0.00,
            'distraction_score' => 0.00,
            'study_streak_count' => 0,
            'overall_productivity_score' => 0.00
        ];
    }


    // 4. Fetch Upcoming Government Exam Study Plans
    $upcoming_exam_plans = [];
    $stmt_gov_exam_plans = $pdo->prepare("
        SELECT plan_id as id, exam_name, exam_date
        FROM student_generated_study_plans
        WHERE student_id = ? AND exam_date >= CURDATE()
        ORDER BY exam_date ASC
        LIMIT 3
    ");
    $stmt_gov_exam_plans->execute([$student_id]);
    $gov_exam_plans_data = $stmt_gov_exam_plans->fetchAll(PDO::FETCH_ASSOC);

    foreach ($gov_exam_plans_data as $plan) {
        $exam_date = new DateTime($plan['exam_date']);
        $today_dt = new DateTime();
        $interval = $today_dt->diff($exam_date);
        $days_remaining = $interval->days;

        $upcoming_exam_plans[] = [
            'plan_id' => $plan['id'],
            'exam_name' => $plan['exam_name'],
            'exam_date' => $exam_date->format('Y-m-d'),
            'days_remaining' => $days_remaining
        ];
    }

    $response = [
        'student_name' => $student_name,
        'weekly_progress' => round($weekly_progress),
        'total_weekly_tasks' => $total_weekly_tasks,
        'completed_weekly_tasks' => $completed_weekly_tasks,
        'dynamic_message' => 'You’re making great progress. Keep it up!',
        'today_study_plan' => $today_study_plan,
        'focus_timer_stats' => $focus_stats,
        'daily_insight_summary' => $daily_insight_summary,
        'learning_style' => [
            'name' => $learning_style_name,
            'description' => $learning_style_description
        ],
        'upcoming_exam_plans' => $upcoming_exam_plans,
    ];

    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database Error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server Error: ' . $e->getMessage()]);
}

exit;
?>
