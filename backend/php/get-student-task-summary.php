<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

// Check if a parent is logged in
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$parent_id = $_SESSION['user_id'];
$student_id = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);

if (!$student_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
    exit;
}

$pdo = getDBConnection();

try {
    // Verify that the parent is linked to the student and the link is approved
    $stmt = $pdo->prepare(
        "SELECT id
        FROM parent_student_link
        WHERE parent_id = ? AND student_id = ? AND status = 'approved'"
    );
    $stmt->execute([$parent_id, $student_id]);

    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You are not authorized to view this student\'s data.']);
        exit;
    }

    // Fetch all tasks for the student, categorizing them by status
    $stmt_tasks = $pdo->prepare(
        "SELECT spt.title, spt.description, spt.due_date, spt.status
        FROM study_plan_tasks spt
        JOIN study_plans sp ON spt.plan_id = sp.id
        WHERE sp.student_id = ?
        ORDER BY spt.due_date DESC"
    );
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

    echo json_encode([
        'success' => true,
        'completed_tasks' => $completed_tasks,
        'incomplete_tasks' => $incomplete_tasks
    ]);

} catch (PDOException $e) {
    error_log("Database error in get-student-task-summary.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
?>
