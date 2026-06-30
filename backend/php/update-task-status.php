<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task_id = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);
    $student_id = $_SESSION['user_id'];

    if (!$task_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid task ID']);
        exit;
    }

    $pdo = getDBConnection();

    try {
        // Verify the task belongs to the student by joining study_plan_tasks with study_plans
        $stmt = $pdo->prepare("
            SELECT spt.id
            FROM study_plan_tasks spt
            JOIN study_plans sp ON spt.plan_id = sp.id
            WHERE spt.id = ? AND sp.student_id = ?
        ");
        $stmt->execute([$task_id, $student_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Task not found or does not belong to this student.']);
            exit;
        }

        // Update task status in study_plan_tasks table
        $stmt = $pdo->prepare("UPDATE study_plan_tasks SET status = 'completed' WHERE id = ?");
        $stmt->execute([$task_id]);

        if ($stmt->rowCount()) {
            // Optionally, add points for completing a task
            define('POINTS_FOR_TASK_COMPLETION', 10);
            update_student_points($pdo, $student_id, POINTS_FOR_TASK_COMPLETION);

            // Log the activity
            logStudentActivity(
                $student_id,
                'task_completed',
                ['task_id' => $task_id, 'points_earned' => POINTS_FOR_TASK_COMPLETION]
            );

            // --- New logic to update parent study plan status ---
            // 1. Get the plan_id for the completed task
            $stmt_get_plan_id = $pdo->prepare("SELECT plan_id FROM study_plan_tasks WHERE id = ?");
            $stmt_get_plan_id->execute([$task_id]);
            $plan_id = $stmt_get_plan_id->fetchColumn();

            if ($plan_id) {
                // 2. Check if all tasks for this plan_id are completed
                $stmt_all_tasks_completed = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM study_plan_tasks
                    WHERE plan_id = ? AND status != 'completed'
                ");
                $stmt_all_tasks_completed->execute([$plan_id]);
                $remaining_incomplete_tasks = $stmt_all_tasks_completed->fetchColumn();

                if ($remaining_incomplete_tasks == 0) {
                    // 3. If all tasks are completed, update the study_plans.status
                    $stmt_update_plan_status = $pdo->prepare("UPDATE study_plans SET status = 'Completed', completion_date = CURDATE() WHERE id = ?");
                    $stmt_update_plan_status->execute([$plan_id]);
                    error_log("Study Plan ID {$plan_id} status updated to 'Completed' as all tasks are done.");
                }
            }
            // --- End new logic ---

            echo json_encode(['success' => true, 'message' => 'Task marked as completed.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to mark task as completed. Task might already be completed.']);
        }

    } catch (PDOException $e) {
        error_log("Database error in update-task-status.php: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>