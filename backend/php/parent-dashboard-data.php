<?php
require_once 'config.php';
require_once 'ai-insights-generator.php'; // For AI-powered insights and suggestions

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.', 'data' => []];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405); // Method Not Allowed
    echo json_encode($response);
    exit();
}

try {
    error_log("parent-dashboard-data.php: Script started. Session user_id: " . ($_SESSION['user_id'] ?? 'N/A') . ", user_type: " . ($_SESSION['user_type'] ?? 'N/A'));

    // Ensure parent is logged in and a student is being viewed
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'parent') {
        $response['message'] = 'Authentication required.';
        http_response_code(401);
        error_log("parent-dashboard-data.php: Authentication failed. Message: " . $response['message']);
        echo json_encode($response);
        exit();
    }
    error_log("parent-dashboard-data.php: Authentication successful. Parent ID: " . $_SESSION['user_id']);

    $parent_id = $_SESSION['user_id'];
    $student_id = null;
    if (isset($_GET['student_id'])) {
        $student_id = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
        if ($student_id) {
            $_SESSION['viewing_student_id'] = $student_id; // Update session with the viewed student
            error_log("parent-dashboard-data.php: Student ID from GET: " . $student_id);
        }
    } elseif (isset($_SESSION['viewing_student_id'])) {
        $student_id = $_SESSION['viewing_student_id'];
        error_log("parent-dashboard-data.php: Student ID from SESSION: " . $student_id);
    }

    if (!$student_id) {
        $response['message'] = 'No student is currently being viewed.';
        $response['success'] = false;
        $response['message'] = 'Please select a student to view their dashboard.';
        error_log("parent-dashboard-data.php: No student ID found. Message: " . $response['message']);
        echo json_encode($response);
        exit();
    }
    error_log("parent-dashboard-data.php: Viewing student ID: " . $student_id);

    $pdo = getDBConnection();
    error_log("parent-dashboard-data.php: Database connection established.");

    // Get total habits count
    $stmt_habits_total = $pdo->query("SELECT COUNT(*) FROM morning_habits");
    $total_habits = $stmt_habits_total->fetchColumn() ?: 0;

    // --- 1. Fetch Today's Study Summary ---
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT
            (SELECT SUM(duration_minutes) FROM focus_sessions WHERE student_id = ? AND DATE(start_time) = ?) as completed_study_minutes,
            (SELECT COUNT(*) FROM study_plans WHERE student_id = ? AND due_date = ? AND status = 'Completed') as tasks_completed_count,
            (SELECT COUNT(*) FROM study_plans WHERE student_id = ? AND due_date = ?) AS total_tasks_today,
            (SELECT COUNT(*) FROM student_daily_habits WHERE student_id = ? AND completion_date = ? AND is_completed = 1) as habits_completed_today
    ");
    $stmt->execute([$student_id, $today, $student_id, $today, $student_id, $today, $student_id, $today]);
    $today_summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $total_tasks = ($today_summary['total_tasks_today'] ?? 0) + $total_habits;
    $tasks_done = ($today_summary['tasks_completed_count'] ?? 0) + ($today_summary['habits_completed_today'] ?? 0);

    $planned_hours_stmt = $pdo->prepare("SELECT SUM(planned_hours) FROM study_plans WHERE student_id = ? AND due_date = ?");
    $planned_hours_stmt->execute([$student_id, $today]);
    $planned_hours = $planned_hours_stmt->fetchColumn() ?? 0;

    $status = 'No Plan';
    if ($total_tasks > 0) {
        if ($tasks_done >= $total_tasks) {
            $status = 'Completed';
        } elseif ($tasks_done > 0) {
            $status = 'In Progress';
        } else {
            $status = 'Pending';
        }
    }

    $response['data']['today_summary'] = [
        'planned_study_hours' => $planned_hours,
        'completed_study_time' => round(($today_summary['completed_study_minutes'] ?? 0) / 60, 1),
        'tasks_done' => $tasks_done,
        'total_tasks' => $total_tasks,
        'status' => $status,
    ];
    error_log("Completed Study Time for student {$student_id}: " . round(($today_summary['completed_study_minutes'] ?? 0) / 60, 1) . " hours.");

    // --- Fetch study streak ---
    $stmt_streak = $pdo->prepare("SELECT current_streak FROM study_streaks WHERE student_id = ?");
    $stmt_streak->execute([$student_id]);
    $streak_data = $stmt_streak->fetch(PDO::FETCH_ASSOC);
    if (!$streak_data) {
        $streak_data = ['current_streak' => 0]; // Default value if no streak data found
    }

    // --- 2. Fetch Small Insight Cards Data ---
    $yesterday = date('Y-m-d', strtotime('-1 day')); // Cron job runs for yesterday's data

    $stmt_activity_yesterday = $pdo->prepare("SELECT tasks_completed_count, habits_completed_count, mood FROM student_activity WHERE student_id = ? AND activity_date = ?");
    $stmt_activity_yesterday->execute([$student_id, $yesterday]);
    $activity_yesterday = $stmt_activity_yesterday->fetch(PDO::FETCH_ASSOC);

    $stmt_distraction = $pdo->prepare("SELECT distraction_score, tasks_marked_completed_daily, tasks_marked_uncompleted_daily FROM daily_insights WHERE student_id = ? AND insight_date = ?");
    $stmt_distraction->execute([$student_id, $yesterday]);
    $daily_insight_metrics = $stmt_distraction->fetch(PDO::FETCH_ASSOC);

    $distraction_score = $daily_insight_metrics['distraction_score'] ?? 0;
    $tasks_completed_yesterday_count = $daily_insight_metrics['tasks_marked_completed_daily'] ?? 0;
    $tasks_uncompleted_yesterday_count = $daily_insight_metrics['tasks_marked_uncompleted_daily'] ?? 0;
    $habits_completed_yesterday_count = $activity_yesterday['habits_completed_count'] ?? 0;

    $response['data']['insight_cards'] = [
        'study_completion' => $status,
        'focus_minutes' => $today_summary['completed_study_minutes'] ?? 0,
        'streak_count' => $streak_data['current_streak'] ?? 0,
        'mood_indicator' => $activity_yesterday['mood'] ?? 'Not Logged',
        'distraction_score' => round($distraction_score, 2),
        'tasks_completed_yesterday' => $tasks_completed_yesterday_count,
        'tasks_uncompleted_yesterday' => $tasks_uncompleted_yesterday_count,
        'habits_completed_yesterday' => $habits_completed_yesterday_count,
    ];

    // --- 3. Charts Data (Last 7 days) ---
    $chart_labels = [];
    $study_data = [];
    $focus_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $chart_labels[] = date('D', strtotime($date));

        $stmt_activity = $pdo->prepare("SELECT total_study_minutes, focus_score FROM daily_insights WHERE student_id = ? AND insight_date = ?");
        $stmt_activity->execute([$student_id, $date]);
        $daily_activity = $stmt_activity->fetch(PDO::FETCH_ASSOC);

        $study_data[] = round(($daily_activity['total_study_minutes'] ?? 0) / 60, 1);
        $focus_data[] = $daily_activity['focus_score'] ?? 0;
    }
    $response['data']['charts'] = [
        'weekly_study_time_labels' => $chart_labels,
        'weekly_study_time_data' => $study_data,
        'focus_score_trend_data' => $focus_data,
    ];

    // --- 4. Recent Alerts ---
    $stmt_alerts = $pdo->prepare("SELECT type, message, created_at FROM notifications WHERE student_id = ? AND parent_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
    $stmt_alerts->execute([$student_id, $parent_id]);
    $response['data']['missed_alerts'] = $stmt_alerts->fetchAll(PDO::FETCH_ASSOC);

    // --- 5a. Calculate Weekly Motivation and Top Topic ---
    $seven_days_ago = date('Y-m-d', strtotime('-6 days'));
    
    // Motivation Level Calculation
    $stmt_moods = $pdo->prepare(
        "SELECT mood FROM student_activity WHERE student_id = ? AND activity_date BETWEEN ? AND ? AND mood IS NOT NULL"
    );
    $stmt_moods->execute([$student_id, $seven_days_ago, $today]);
    $moods = $stmt_moods->fetchAll(PDO::FETCH_COLUMN);

    $motivation_level = 'Not Enough Data';
    if (!empty($moods)) {
        $mood_scores = ['stressed' => 1, 'tired' => 2, 'low_energy' => 2, 'neutral' => 3, 'good' => 4, 'excellent' => 5];
        $total_score = 0;
        $valid_moods = 0;
        foreach ($moods as $mood) {
            if (isset($mood_scores[$mood])) {
                $total_score += $mood_scores[$mood];
                $valid_moods++;
            }
        }
        if ($valid_moods > 0) {
            $avg_score = $total_score / $valid_moods;
            if ($avg_score >= 4.5) $motivation_level = 'Excellent';
            elseif ($avg_score >= 3.5) $motivation_level = 'Good';
            elseif ($avg_score >= 2.5) $motivation_level = 'Neutral';
            else $motivation_level = 'Low';
        }
    }

    // Top Practiced Topic Calculation
    $stmt_topics = $pdo->prepare(
        "SELECT spt.title 
         FROM study_plan_tasks spt
         JOIN study_plans sp ON spt.plan_id = sp.id
         WHERE sp.student_id = ? 
           AND spt.status = 'completed' 
           AND spt.due_date BETWEEN ? AND ?"
    );
    $stmt_topics->execute([$student_id, $seven_days_ago, $today]);
    $completed_tasks_titles = $stmt_topics->fetchAll(PDO::FETCH_COLUMN);

    $top_practiced_topic = 'N/A';
    if (!empty($completed_tasks_titles)) {
        $topic_counts = array_count_values(array_map('strtolower', $completed_tasks_titles));
        arsort($topic_counts);
        $top_practiced_topic = ucwords(key($topic_counts));
    }

    // --- 5. Weekly Summary Card ---
    $seven_days_ago = date('Y-m-d', strtotime('-6 days'));
    $stmt_weekly = $pdo->prepare("
        SELECT 
            SUM(total_study_minutes) AS total_minutes,
            AVG(focus_score) AS avg_focus,
            SUM(tasks_completed) AS total_tasks_completed
        FROM daily_insights 
        WHERE student_id = ? AND insight_date BETWEEN ? AND ?
    ");
    $stmt_weekly->execute([$student_id, $seven_days_ago, $today]);
    $weekly_summary_data = $stmt_weekly->fetch(PDO::FETCH_ASSOC);

    $stmt_best_day = $pdo->prepare("SELECT insight_date FROM daily_insights WHERE student_id = ? AND insight_date BETWEEN ? AND ? ORDER BY total_study_minutes DESC, insight_date DESC LIMIT 1");
    $stmt_best_day->execute([$student_id, $seven_days_ago, $today]);
    $best_day = $stmt_best_day->fetchColumn();

    $stmt_weakest_day = $pdo->prepare("SELECT insight_date FROM daily_insights WHERE student_id = ? AND insight_date BETWEEN ? AND ? ORDER BY total_study_minutes ASC, insight_date DESC LIMIT 1");
    $stmt_weakest_day->execute([$student_id, $seven_days_ago, $today]);
    $weakest_day = $stmt_weakest_day->fetchColumn();
    
    $response['data']['weekly_summary'] = [
        'total_minutes' => $weekly_summary_data['total_minutes'] ?? 0,
        'best_study_day' => $best_day ? date('l', strtotime($best_day)) : 'N/A',
        'weakest_day' => $weakest_day ? date('l', strtotime($weakest_day)) : 'N/A',
        'streak' => $streak_data['current_streak'] ?? 0,
        'motivation_level' => $motivation_level,
        'top_practiced_topic' => $top_practiced_topic
    ];

    // --- 6. AI Insights and Suggestions ---
    $historical_data_stmt = $pdo->prepare("SELECT * FROM daily_insights WHERE student_id = ? AND insight_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) ORDER BY insight_date DESC");
    $historical_data_stmt->execute([$student_id]);
    $student_history = $historical_data_stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['data']['ai_insights'] = generateAIInsights($student_history);
    $response['data']['parent_suggestions'] = generateParentSuggestions($student_history, $response['data']['weekly_summary']);


    // --- 7. Fetch Task Summary ---
    $stmt_tasks = $pdo->prepare("
        SELECT spt.title, spt.description, spt.due_date, spt.status
        FROM study_plan_tasks spt
        JOIN study_plans sp ON spt.plan_id = sp.id
        WHERE sp.student_id = ?
        ORDER BY spt.due_date DESC
    ");
    $stmt_tasks->execute([$student_id]);
    $tasks = $stmt_tasks->fetchAll(PDO::FETCH_ASSOC);

    $completed_tasks = [];
    $incomplete_tasks = [];

    foreach ($tasks as $task) {
        if ($task['status'] === 'completed') {
            $completed_tasks[] = $task;
        } else {
            $incomplete_tasks[] = $task;
        }
    }

    $response['data']['task_summary'] = [
        'completed' => $completed_tasks,
        'incomplete' => $incomplete_tasks,
    ];


    $response['success'] = true;
    $response['message'] = 'Dashboard data fetched successfully.';
    error_log("parent-dashboard-data.php: Successfully completed. Final response: " . json_encode($response));
    echo json_encode($response);

} catch (PDOException $e) {
    $response['message'] = 'Database Error: ' . $e->getMessage();
    http_response_code(500);
    error_log("Parent Dashboard PDO Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    echo json_encode($response);
} catch (Exception $e) {
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
    http_response_code(500);
    error_log("Parent Dashboard General Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    echo json_encode($response);
}
?>