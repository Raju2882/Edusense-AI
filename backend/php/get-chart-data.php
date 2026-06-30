<?php
// backend/php/get-chart-data.php

require_once 'config.php';

// Set header for JSON response
header('Content-Type: application/json');

// --- AUTHENTICATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$student_id = $_SESSION['user_id'];

// --- FETCH DATA ---
try {
    $pdo = getDBConnection();

    // Fetch last 7 days of daily insights
    $stmt = $pdo->prepare(
        "SELECT insight_date, total_study_minutes, tasks_completed, tasks_missed 
         FROM daily_insights 
         WHERE student_id = ? AND insight_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         ORDER BY insight_date ASC"
    );
    $stmt->execute([$student_id]);
    $insights = $stmt->fetchAll();

    // Prepare data for Chart.js
    $labels = [];
    $study_minutes_data = [];
    $tasks_completed_data = [];
    $tasks_missed_data = [];

    // Initialize arrays with 0 for the last 7 days to ensure all days are present
    $date_array = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('M d', strtotime($date)); // Format for display
        $date_array[$date] = [
            'total_study_minutes' => 0,
            'tasks_completed' => 0,
            'tasks_missed' => 0
        ];
    }

    foreach ($insights as $insight) {
        $date_array[$insight['insight_date']] = [
            'total_study_minutes' => (int)$insight['total_study_minutes'],
            'tasks_completed' => (int)$insight['tasks_completed'],
            'tasks_missed' => (int)$insight['tasks_missed']
        ];
    }

    foreach ($date_array as $data) {
        $study_minutes_data[] = $data['total_study_minutes'];
        $tasks_completed_data[] = $data['tasks_completed'];
        $tasks_missed_data[] = $data['tasks_missed'];
    }

    echo json_encode([
        'status' => 'success',
        'data' => [
            'labels' => $labels,
            'study_minutes' => $study_minutes_data,
            'tasks_completed' => $tasks_completed_data,
            'tasks_missed' => $tasks_missed_data
        ]
    ]);

} catch (PDOException $e) {
    // error_log("Database error fetching chart data: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error', 'details' => $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'An unexpected error occurred', 'details' => $e->getMessage()]);
}
