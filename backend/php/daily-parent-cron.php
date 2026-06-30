require_once dirname(__FILE__) . '/config.php';
require_once dirname(__FILE__) . '/notification_functions.php'; // Using the new centralized functions

// Log cron execution start
file_put_contents(__DIR__ . '/cron_log.txt', '[' . date('Y-m-d H:i:s') . '] Daily parent cron started.' . PHP_EOL, FILE_APPEND);

try {
    $pdo = getDBConnection();
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    // --- 1. Get all students linked to a parent ---
    $stmt = $pdo->query("SELECT DISTINCT student_id FROM parent_student_link");
    $student_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($student_ids as $student_id) {
        $parent_ids = getParentsForStudent($pdo, $student_id);

        if (empty($parent_ids)) {
            continue; // No approved parent linked, skip
        }

        // --- 2. Fetch student activity for today ---
        $stmt_activity = $pdo->prepare("SELECT planned_study_minutes, total_focus_minutes FROM student_activity WHERE student_id = ? AND activity_date = ?");
        $stmt_activity->execute([$student_id, $today]);
        $activity_today = $stmt_activity->fetch(PDO::FETCH_ASSOC);

        $student_name = getStudentName($pdo, $student_id);

        // --- 3. Check for Missed Study (for today) ---
        if ($activity_today && $activity_today['planned_study_minutes'] > 0 && $activity_today['total_focus_minutes'] < $activity_today['planned_study_minutes']) {
            foreach ($parent_ids as $parent_id) {
                createNotification($pdo, $parent_id, $student_id, 'missed_study', "Your child, {$student_name}, missed their study goal today. Encourage them gently.");
                file_put_contents(__DIR__ . '/cron_log.txt', '[' . date('Y-m-d H:i:s') . "] Notification: Missed Study for student $student_id, parent $parent_id" . PHP_EOL, FILE_APPEND);
            }
        }

        // --- 4. Check for Low Focus Time (for today) ---
        $LOW_FOCUS_THRESHOLD_MINUTES = 30; // Example threshold
        if ($activity_today && $activity_today['planned_study_minutes'] > 0 && $activity_today['total_focus_minutes'] < $LOW_FOCUS_THRESHOLD_MINUTES) {
             foreach ($parent_ids as $parent_id) {
                createNotification($pdo, $parent_id, $student_id, 'low_focus', "Your child, {$student_name}, had low focus time today. Consider helping them find a quieter environment.");
                file_put_contents(__DIR__ . '/cron_log.txt', '[' . date('Y-m-d H:i:s') . "] Notification: Low Focus for student $student_id, parent $parent_id" . PHP_EOL, FILE_APPEND);
            }
        }

        // --- 5. Check for Streak Breaks (compare yesterday's completion with today's lack of activity) ---
        $stmt_streak = $pdo->prepare("SELECT current_streak, last_completed_date FROM study_streaks WHERE student_id = ?");
        $stmt_streak->execute([$student_id]);
        $streak_data = $stmt_streak->fetch(PDO::FETCH_ASSOC);

        if ($streak_data) {
            $did_study_today = ($activity_today && $activity_today['total_focus_minutes'] > 0);

            if (!$did_study_today && $streak_data['last_completed_date'] === $yesterday && $streak_data['current_streak'] > 0) {
                foreach ($parent_ids as $parent_id) {
                    createNotification($pdo, $parent_id, $student_id, 'streak_break', "Your child, {$student_name},'s study streak seems to have ended today. A little encouragement can help them restart!");
                    file_put_contents(__DIR__ . '/cron_log.txt', '[' . date('Y-m-d H:i:s') . "] Notification: Streak Break for student $student_id, parent $parent_id" . PHP_EOL, FILE_APPEND);
                }
            }
        }

        // --- 6. Check Student Mood (for today) ---
        $stmt_mood = $pdo->prepare("SELECT mood FROM student_mood_logs WHERE student_id = ? AND log_date = ? ORDER BY created_at DESC LIMIT 1");
        $stmt_mood->execute([$student_id, $today]);
        $mood_data = $stmt_mood->fetch(PDO::FETCH_ASSOC);

        $sad_moods = ['sad', 'stressed', 'tired'];
        if ($mood_data && in_array(strtolower($mood_data['mood']), $sad_moods)) {
            foreach ($parent_ids as $parent_id) {
                createNotification($pdo, $parent_id, $student_id, 'mood_alert', "Your child, {$student_name}, reported their mood as '{$mood_data['mood']}' today. Consider talking to them gently.");
                file_put_contents(__DIR__ . '/cron_log.txt', '[' . date('Y-m-d H:i:s') . "] Notification: Mood Alert for student $student_id (Mood: {$mood_data['mood']})" . PHP_EOL, FILE_APPEND);
            }
        }
    }

} catch (PDOException $e) {
    file_put_contents(__DIR__ . '/cron_log.txt', '[' . date('Y-m-d H:i:s') . '] DB Error in daily-parent-cron: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    exit();
} catch (Exception $e) {
    file_put_contents(__DIR__ . '/cron_log.txt', '[' . date('Y-m-d H:i:s') . '] General Error in daily-parent-cron: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    exit();
}

file_put_contents(__DIR__ . '/cron_log.txt', '[' . date('Y-m-d H:i:s') . '] Daily parent cron finished.' . PHP_EOL, FILE_APPEND);