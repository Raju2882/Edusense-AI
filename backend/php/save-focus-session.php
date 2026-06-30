<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$student_id = $_SESSION['user_id'];

// Get POST data
$start_time = $_POST['start_time'] ?? null;
$end_time = $_POST['end_time'] ?? null;
$duration_minutes = isset($_POST['duration_minutes']) ? (int)$_POST['duration_minutes'] : 0;
$productivity_score = isset($_POST['productivity_score']) ? (float)$_POST['productivity_score'] : 0;

if (!$start_time || !$end_time || $duration_minutes <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid session data.']);
    exit();
}

$pdo = getDBConnection();

try {
    // 1. Save the focus session
    // Assuming 'focus_sessions' table exists.
    $stmt = $pdo->prepare("INSERT INTO focus_sessions (student_id, start_time, end_time, duration_minutes, productivity_score) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$student_id, $start_time, $end_time, $duration_minutes, $productivity_score]);

    // 2. Log activity
    $activity_details = json_encode([
        'duration_minutes' => $duration_minutes,
        'productivity_score' => $productivity_score
    ]);
    $stmt_log = $pdo->prepare("INSERT INTO student_activity_log (student_id, activity_type, activity_details) VALUES (?, 'focus_session', ?)");
    $stmt_log->execute([$student_id, $activity_details]);

    $points_earned = 0;
    $streak_updated = false;

    // 3. Update Streak if duration >= 20 minutes
    if ($duration_minutes >= 20) {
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
                $streak_updated = true;
            }
        } else {
            // Create new streak record
            $stmt_insert_streak = $pdo->prepare("INSERT INTO study_streaks (student_id, current_streak, max_streak, last_activity_date) VALUES (?, 1, 1, ?)");
            $stmt_insert_streak->execute([$student_id, $today]);
            $streak_updated = true;
        }

        // Award points for focus session (e.g., 1 point per minute)
        $points_earned = $duration_minutes;
        $stmt_points = $pdo->prepare("UPDATE students SET points = points + ? WHERE id = ?");
        $stmt_points->execute([$points_earned, $student_id]);
    }

    echo json_encode([
        'success' => true, 
        'message' => 'Focus session saved successfully.', 
        'points_earned' => $points_earned,
        'streak_updated' => $streak_updated
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>