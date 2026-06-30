<?php
// backend/php/habit-tracker-handler.php
require_once 'config.php';
require_once 'notification_functions.php'; // Include notification helper functions

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$student_id = $_SESSION['user_id'];

header('Content-Type: application/json');

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        $pdo = getDBConnection();

        switch ($action) {
            case 'mark_habit_complete':
                $habit_id = $_POST['habit_id'] ?? null;
                $completion_date = $_POST['completion_date'] ?? date('Y-m-d');

                if (!$habit_id) {
                    http_response_code(400); // Bad Request
                    echo json_encode(['success' => false, 'message' => 'Habit ID is required.']);
                    exit();
                }

                // Insert or update habit completion status in student_daily_habits
                $stmt = $pdo->prepare(
                    "INSERT INTO student_daily_habits (student_id, habit_id, completion_date, is_completed)
                     VALUES (?, ?, ?, TRUE)
                     ON DUPLICATE KEY UPDATE is_completed = TRUE, updated_at = CURRENT_TIMESTAMP"
                );
                $stmt->execute([$student_id, $habit_id, $completion_date]);

                // Increment habits_completed_count in student_activity for today
                $stmt_activity_habits = $pdo->prepare(
                    "INSERT INTO student_activity (student_id, activity_date, habits_completed_count)
                     VALUES (?, ?, 1)
                     ON DUPLICATE KEY UPDATE habits_completed_count = habits_completed_count + 1, updated_at = CURRENT_TIMESTAMP"
                );
                $stmt_activity_habits->execute([$student_id, $completion_date]);

                echo json_encode(['success' => true, 'message' => 'Habit marked as complete.']);
                break;

            case 'log_mood':
                $mood = $_POST['mood'] ?? null;
                $log_date = $_POST['log_date'] ?? date('Y-m-d');

                if (!$mood) {
                    http_response_code(400); // Bad Request
                    echo json_encode(['success' => false, 'message' => 'Mood is required.']);
                    exit();
                }

                // Insert or update mood log in student_mood_logs
                $stmt = $pdo->prepare(
                    "INSERT INTO student_mood_logs (student_id, mood, log_date)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE mood = ?, updated_at = CURRENT_TIMESTAMP"
                );
                $stmt->execute([$student_id, $mood, $log_date, $mood]);

                // Also update student_activity table with the latest mood for the day
                $stmt_activity_mood = $pdo->prepare(
                    "INSERT INTO student_activity (student_id, activity_date, mood)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE mood = ?, updated_at = CURRENT_TIMESTAMP"
                );
                $stmt_activity_mood->execute([$student_id, $log_date, $mood, $mood]);

                // Check for low mood alert and create notification
                $low_moods = ['stressed', 'tired', 'low_energy'];
                if (in_array($mood, $low_moods)) {
                    $parents = getParentsForStudent($pdo, $student_id);
                    $student_name = getStudentName($pdo, $student_id);
                    foreach ($parents as $parent_id) {
                        createNotification(
                            $pdo,
                            $parent_id,
                            $student_id,
                            'mood_alert',
                            "Your child, {$student_name}, reported feeling {$mood} today. They may need support or a break."
                        );
                    }
                }

                echo json_encode(['success' => true, 'message' => 'Mood logged successfully and activity updated.']);
                break;

            default:
                http_response_code(400); // Bad Request
                echo json_encode(['success' => false, 'message' => 'Invalid action.']);
                break;
        }
    } catch (PDOException $e) {
        http_response_code(500); // Internal Server Error
        error_log("Habit Tracker Handler Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Handle GET requests (e.g., to fetch habit statuses, moods, etc.)
    $action = $_GET['action'] ?? '';

    try {
        $pdo = getDBConnection();
        $today = date('Y-m-d');

        switch ($action) {
            case 'get_habits_status':
                $stmt = $pdo->prepare(
                    "SELECT mh.id, mh.title, mh.description, mh.icon_class, mh.default_order,
                            COALESCE(sdh.is_completed, FALSE) as is_completed,
                            (SELECT COUNT(*) FROM student_daily_habits WHERE student_id = ? AND habit_id = mh.id AND is_completed = TRUE AND completion_date BETWEEN ? AND ?) as weekly_completed_count
                     FROM morning_habits mh
                     LEFT JOIN student_daily_habits sdh ON mh.id = sdh.habit_id AND sdh.student_id = ? AND sdh.completion_date = ?
                     ORDER BY mh.default_order"
                );
                // Calculate start of week (Monday)
                $dayOfWeek = date('N', strtotime($today)); // 1 for Monday, 7 for Sunday
                $startOfWeek = date('Y-m-d', strtotime('-' . ($dayOfWeek - 1) . ' days', strtotime($today)));
                $endOfWeek = date('Y-m-d', strtotime('+' . (7 - $dayOfWeek) . ' days', strtotime($today)));

                $stmt->execute([$student_id, $startOfWeek, $endOfWeek, $student_id, $today]);
                $habits = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'habits' => $habits]);
                break;

            case 'get_mood':
                $stmt = $pdo->prepare(
                    "SELECT mood FROM student_mood_logs WHERE student_id = ? AND log_date = ?"
                );
                $stmt->execute([$student_id, $today]);
                $mood = $stmt->fetch(PDO::FETCH_ASSOC);

                echo json_encode(['success' => true, 'mood' => $mood ? $mood['mood'] : null]);
                break;

            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid GET action.']);
                break;
        }
    } catch (PDOException $e) {
        http_response_code(500);
        error_log("Habit Tracker Handler Error (GET): " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
}
