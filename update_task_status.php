<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

// 1. Authentication & Input Validation
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['task_id']) || !isset($_POST['new_status'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request or missing parameters.']);
    exit();
}

$student_id = $_SESSION['user_id'];
$task_id = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);
$new_status = filter_input(INPUT_POST, 'new_status', FILTER_SANITIZE_STRING);

// Validate new_status
$allowed_statuses = ['pending', 'in_progress', 'completed'];
if (!$task_id || !in_array($new_status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid task ID or status. Allowed statuses are: ' . implode(', ', $allowed_statuses) . '.']);
    exit();
}

$pdo = getDBConnection();

try {
    // 2. Authorization: Verify the student owns the task they are trying to update, and fetch current status and plan_id.
    $stmt_auth = $pdo->prepare(
        "SELECT spt.status, spt.plan_id FROM study_plan_tasks spt
         JOIN study_plans sp ON spt.plan_id = sp.id
         WHERE spt.id = ? AND sp.student_id = ?"
    );
    $stmt_auth->execute([$task_id, $student_id]);
    $task_info = $stmt_auth->fetch(PDO::FETCH_ASSOC);
    
    if (!$task_info) {
        echo json_encode(['success' => false, 'message' => 'You do not have permission to update this task or task not found.']);
        exit();
    }

    $old_status = $task_info['status'];
    $plan_id = $task_info['plan_id'];

    // If the status is not changing, no need to proceed
    if ($old_status === $new_status) {
        echo json_encode(['success' => true, 'message' => 'Task status is already ' . $new_status . '.']);
        exit();
    }

    // 3. Update the task status
    $stmt_update = $pdo->prepare("UPDATE study_plan_tasks SET status = ? WHERE id = ?");
    $stmt_update->execute([$new_status, $task_id]);

    // 4. Log the activity in student_activity_log
    $activity_details = json_encode([
        'task_id' => $task_id,
        'plan_id' => $plan_id,
        'old_status' => $old_status,
        'new_status' => $new_status
    ]);
    
    $stmt_log = $pdo->prepare(
        "INSERT INTO student_activity_log (student_id, activity_type, activity_details)
         VALUES (?, ?, ?)"
    );
    $stmt_log->execute([$student_id, 'task_status_update', $activity_details]);

    // 5. Update Study Streak (Only if task is completed)
    if ($new_status === 'completed') {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // Check if streak record exists
        $stmt_streak = $pdo->prepare("SELECT id, current_streak, max_streak, last_activity_date FROM study_streaks WHERE student_id = ?");
        $stmt_streak->execute([$student_id]);
        $streak = $stmt_streak->fetch(PDO::FETCH_ASSOC);

        if ($streak) {
            $last_activity = $streak['last_activity_date'];
            $current_streak = $streak['current_streak'];
            $max_streak = $streak['max_streak'];

            // Only update if activity hasn't been logged today
            if ($last_activity !== $today) {
                if ($last_activity === $yesterday) {
                    $current_streak++;
                } else {
                    $current_streak = 1; // Reset if missed a day
                }
                
                if ($current_streak > $max_streak) {
                    $max_streak = $current_streak;
                }

                $stmt_update_streak = $pdo->prepare("UPDATE study_streaks SET current_streak = ?, max_streak = ?, last_activity_date = ? WHERE id = ?");
                $stmt_update_streak->execute([$current_streak, $max_streak, $today, $streak['id']]);
            }
        } else {
            // Create new streak record
            $stmt_insert_streak = $pdo->prepare("INSERT INTO study_streaks (student_id, current_streak, max_streak, last_activity_date) VALUES (?, 1, 1, ?)");
            $stmt_insert_streak->execute([$student_id, $today]);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Task status updated to ' . $new_status . ' and activity logged!']);

} catch (PDOException $e) {
    error_log("Task update failed: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>