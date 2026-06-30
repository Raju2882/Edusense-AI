<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json');

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$student_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? 'status';

$pdo = getDBConnection();

// Find the current active (running or paused) session for the student
$stmt = $pdo->prepare("SELECT * FROM focus_sessions WHERE student_id = ? AND status IN ('running', 'paused') ORDER BY id DESC LIMIT 1");
$stmt->execute([$student_id]);
$active_session = $stmt->fetch();

$now = new DateTime();

switch ($action) {
    case 'start':
        if ($active_session) {
            // An active session already exists, just return its status
            send_status($active_session, $now);
            exit();
        }
        $duration = filter_input(INPUT_POST, 'duration', FILTER_VALIDATE_INT);
        if (!$duration || !in_array($duration, [25, 50, 90])) {
            echo json_encode(['success' => false, 'message' => 'Invalid session duration.']);
            exit();
        }
        $stmt = $pdo->prepare("INSERT INTO focus_sessions (student_id, start_time, status, session_goal_minutes) VALUES (?, ?, 'running', ?)");
        $stmt->execute([$student_id, $now->format('Y-m-d H:i:s'), $duration]);
        $new_session_id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("SELECT * FROM focus_sessions WHERE id = ?");
        $stmt->execute([$new_session_id]);
        send_status($stmt->fetch(), $now);
        break;

    case 'pause':
        if (!$active_session || $active_session['status'] !== 'running') {
            echo json_encode(['success' => false, 'message' => 'No running session to pause.']);
            exit();
        }
        $start_time = new DateTime($active_session['start_time']);
        $duration_so_far = $now->getTimestamp() - $start_time->getTimestamp();
        $new_duration = $active_session['duration_minutes'] + floor($duration_so_far / 60);

        $stmt = $pdo->prepare("UPDATE focus_sessions SET status = 'paused', duration_minutes = ? WHERE id = ?");
        $stmt->execute([$new_duration, $active_session['id']]);
        
        $active_session['status'] = 'paused';
        send_status($active_session, $now);
        break;

    case 'resume':
        if (!$active_session || $active_session['status'] !== 'paused') {
            echo json_encode(['success' => false, 'message' => 'No paused session to resume.']);
            exit();
        }
        // The new "start time" for this running segment is now.
        $stmt = $pdo->prepare("UPDATE focus_sessions SET status = 'running', start_time = ? WHERE id = ?");
        $stmt->execute([$now->format('Y-m-d H:i:s'), $active_session['id']]);
        
        $active_session['status'] = 'running';
        send_status($active_session, $now);
        break;

    case 'stop':
    case 'complete':
        if (!$active_session) {
            echo json_encode(['success' => false, 'message' => 'No active session to stop/complete.']);
            exit();
        }
        $new_status = ($action === 'complete') ? 'completed' : 'stopped';
        $new_duration = $active_session['duration_minutes'];

        if ($active_session['status'] === 'running') {
            $start_time = new DateTime($active_session['start_time']);
            $duration_so_far = $now->getTimestamp() - $start_time->getTimestamp();
            $new_duration += floor($duration_so_far / 60);
        }

        $stmt = $pdo->prepare("UPDATE focus_sessions SET status = ?, end_time = ?, duration_minutes = ? WHERE id = ?");
        $stmt->execute([$new_status, $now->format('Y-m-d H:i:s'), $new_duration, $active_session['id']]);
        
        // Update daily insights
        update_daily_insights($pdo, $student_id, $new_duration);

        $active_session['status'] = $new_status;
        send_status($active_session, $now);
        break;

    case 'status':
    default:
        send_status($active_session, $now);
        break;
}

function send_status($session, $now) {
    if (!$session) {
        echo json_encode(['success' => true, 'state' => ['status' => 'ready', 'time_left' => 25 * 60]]);
        return;
    }

    $goal_seconds = $session['session_goal_minutes'] * 60;
    $elapsed_seconds = $session['duration_minutes'] * 60;

    if ($session['status'] === 'running') {
        $start_time = new DateTime($session['start_time']);
        $elapsed_seconds += $now->getTimestamp() - $start_time->getTimestamp();
    }

    $time_left = max(0, $goal_seconds - $elapsed_seconds);

    echo json_encode(['success' => true, 'state' => ['status' => $session['status'], 'time_left' => $time_left]]);
}

function update_daily_insights($pdo, $student_id, $minutes_to_add) {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT id FROM daily_insights WHERE student_id = ? AND insight_date = ?");
    $stmt->execute([$student_id, $today]);
    
    if ($stmt->fetch()) {
        // Update existing record
        $stmt_update = $pdo->prepare("UPDATE daily_insights SET total_study_minutes = total_study_minutes + ? WHERE student_id = ? AND insight_date = ?");
        $stmt_update->execute([$minutes_to_add, $student_id, $today]);
    } else {
        // Insert new record
        $stmt_insert = $pdo->prepare("INSERT INTO daily_insights (student_id, insight_date, total_study_minutes) VALUES (?, ?, ?)");
        $stmt_insert->execute([$student_id, $today, $minutes_to_add]);
    }
}
?>