<?php
header('Content-Type: application/json');
session_start(); // Ensure session is started for $_SESSION variables

require_once 'config.php';
require_once 'functions.php'; // Assuming functions.php is in the parent directory

$response = ['success' => false, 'message' => '', 'plans' => []];

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    $response['message'] = 'User not authenticated or not a student.';
    echo json_encode($response);
    exit;
}

$student_id = $_SESSION['user_id'];
$pdo = getDBConnection();

try {
    $stmt = $pdo->prepare("SELECT plan_id, exam_name, exam_date FROM student_generated_study_plans WHERE student_id = ? ORDER BY exam_date ASC");
    $stmt->execute([$student_id]);
    $plans_db = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $plans = [];
    $today = new DateTime();

    foreach ($plans_db as $plan_db) {
        $exam_date_obj = new DateTime($plan_db['exam_date']);
        $interval = $today->diff($exam_date_obj);
        $days_remaining = $interval->days;

        // Check if the exam date is in the past
        if ($exam_date_obj < $today && $exam_date_obj->format('Y-m-d') !== $today->format('Y-m-d')) {
            $days_remaining = -$days_remaining; // Indicate past date
        } else if ($exam_date_obj->format('Y-m-d') === $today->format('Y-m-d')) {
             $days_remaining = 0; // Today
        }

        $plans[] = [
            'plan_id' => $plan_db['plan_id'],
            'exam_name' => htmlspecialchars($plan_db['exam_name']),
            'exam_date' => $exam_date_obj->format('d M, Y'),
            'days_remaining' => $days_remaining
        ];
    }

    $response['success'] = true;
    $response['plans'] = $plans;

} catch (PDOException $e) {
    error_log("Error fetching student AI study plans: " . $e->getMessage());
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>
