<?php
// backend/php/daily-notification-cron.php
// This script is intended to be run as a daily cron job, for example, at 9:30 PM.

// Include necessary files
require_once 'config.php';
require_once 'notification_functions.php'; // A new file for helper functions like createNotification()

echo "Starting daily aggregation and notification cron job...\n";

try {
    $pdo = getDBConnection();
    $yesterday = date('Y-m-d', strtotime('-1 day')); // Aggregate data for yesterday
    $today = date('Y-m-d'); // Current date for streak comparison and notifications

    // 1. Populate/Update daily_insights for yesterday for all students
    echo "Aggregating daily insights for $yesterday...\n";
    $stmt_students = $pdo->query("SELECT id FROM students");
    $students = $stmt_students->fetchAll(PDO::FETCH_COLUMN);

    foreach ($students as $student_id) {
        // Calculate total_study_minutes from focus_sessions
        $stmt_total_study = $pdo->prepare(
            "SELECT SUM(duration_minutes) FROM focus_sessions WHERE student_id = ? AND DATE(start_time) = ?"
        );
        $stmt_total_study->execute([$student_id, $yesterday]);
        $total_study_minutes = $stmt_total_study->fetchColumn() ?: 0;

        // Calculate tasks_completed from study_plans
        $stmt_tasks_completed = $pdo->prepare(
            "SELECT COUNT(*) FROM study_plans WHERE student_id = ? AND status = 'Completed' AND completion_date = ?"
        );
        $stmt_tasks_completed->execute([$student_id, $yesterday]);
        $tasks_completed = $stmt_tasks_completed->fetchColumn() ?: 0;

        // Calculate tasks_missed from study_plans
        $stmt_tasks_missed = $pdo->prepare(
            "SELECT COUNT(*) FROM study_plans WHERE student_id = ? AND status = 'Missed' AND due_date = ?"
        );
        $stmt_tasks_missed->execute([$student_id, $yesterday]);
        $tasks_missed = $stmt_tasks_missed->fetchColumn() ?: 0;

        // Calculate planned_study_minutes (to help with focus_score calculation)
        $stmt_planned_hours = $pdo->prepare(
            "SELECT SUM(planned_hours) FROM study_plans WHERE student_id = ? AND due_date = ?"
        );
        $stmt_planned_hours->execute([$student_id, $yesterday]);
        $planned_study_minutes = ($stmt_planned_hours->fetchColumn() ?: 0) * 60;

        // Calculate focus_score (simple proxy for now: percentage of actual vs planned study)
        $focus_score = 0.00;
        if ($planned_study_minutes > 0) {
            $focus_score = min(100.00, ($total_study_minutes / $planned_study_minutes) * 100.00);
        } elseif ($total_study_minutes > 0) {
            // If no planned study, but student studied, give a reasonable score
            $focus_score = 75.00;
        }

        // Calculate distraction_score from distractions
        $stmt_distraction_minutes = $pdo->prepare(
            "SELECT SUM(duration_minutes) FROM distractions WHERE student_id = ? AND distraction_date = ?"
        );
        $stmt_distraction_minutes->execute([$student_id, $yesterday]);
        $distraction_minutes = $stmt_distraction_minutes->fetchColumn() ?: 0;
        $distraction_score = $distraction_minutes > 0 ? min(100.00, ($distraction_minutes / ($total_study_minutes + $distraction_minutes + 1)) * 100.00) : 0.00;


        // Insert or update daily_insights
        $stmt_upsert_daily_insights = $pdo->prepare(
            "INSERT INTO daily_insights (student_id, insight_date, total_study_minutes, tasks_completed, tasks_missed, focus_score, distraction_score)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                total_study_minutes = VALUES(total_study_minutes),
                tasks_completed = VALUES(tasks_completed),
                tasks_missed = VALUES(tasks_missed),
                focus_score = VALUES(focus_score),
                distraction_score = VALUES(distraction_score)"
        );
        $stmt_upsert_daily_insights->execute([
            $student_id,
            $yesterday,
            $total_study_minutes,
            $tasks_completed,
            $tasks_missed,
            $focus_score,
            $distraction_score
        ]);
    }
    echo "Finished aggregating daily insights.\n";

    // 2. Populate/Update student_activity for yesterday for all students
    echo "Aggregating student activity for $yesterday...\n";
    foreach ($students as $student_id) {
        // Fetch data from daily_insights
        $stmt_daily_insight = $pdo->prepare(
            "SELECT total_study_minutes, tasks_completed FROM daily_insights WHERE student_id = ? AND insight_date = ?"
        );
        $stmt_daily_insight->execute([$student_id, $yesterday]);
        $daily_insight = $stmt_daily_insight->fetch(PDO::FETCH_ASSOC);

        $total_focus_minutes = $daily_insight['total_study_minutes'] ?? 0;
        $tasks_completed_count = $daily_insight['tasks_completed'] ?? 0;

        // Fetch planned study minutes (from study_plans)
        $stmt_planned_hours_activity = $pdo->prepare(
            "SELECT SUM(planned_hours) FROM study_plans WHERE student_id = ? AND due_date = ?"
        );
        $stmt_planned_hours_activity->execute([$student_id, $yesterday]);
        $planned_study_minutes_activity = ($stmt_planned_hours_activity->fetchColumn() ?: 0) * 60;

        // Fetch last mood for yesterday
        $stmt_mood_activity = $pdo->prepare(
            "SELECT mood FROM student_mood_logs WHERE student_id = ? AND log_date = ? ORDER BY created_at DESC LIMIT 1"
        );
        $stmt_mood_activity->execute([$student_id, $yesterday]);
        $mood_activity = $stmt_mood_activity->fetchColumn() ?? null;

        // Fetch streak data for current_streak_days
        $stmt_streak_activity = $pdo->prepare(
            "SELECT current_streak FROM study_streaks WHERE student_id = ?"
        );
        $stmt_streak_activity->execute([$student_id]);
        $current_streak_days = $stmt_streak_activity->fetchColumn() ?? 0;

        // Insert or update student_activity
        $stmt_upsert_activity = $pdo->prepare(
            "INSERT INTO student_activity (student_id, activity_date, total_focus_minutes, planned_study_minutes, mood, current_streak_days, tasks_completed_count)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                total_focus_minutes = VALUES(total_focus_minutes),
                planned_study_minutes = VALUES(planned_study_minutes),
                mood = VALUES(mood),
                current_streak_days = VALUES(current_streak_days),
                tasks_completed_count = VALUES(tasks_completed_count),
                updated_at = CURRENT_TIMESTAMP"
        );
        $stmt_upsert_activity->execute([
            $student_id,
            $yesterday,
            $total_focus_minutes,
            $planned_study_minutes_activity,
            $mood_activity,
            $current_streak_days,
            $tasks_completed_count
        ]);
    }
    echo "Finished aggregating student activity.\n";

    // 3. Process student_activity and trigger notifications
    echo "Checking for daily notifications...\n";
    $stmt_activity = $pdo->prepare("SELECT * FROM student_activity WHERE activity_date = ?");
    $stmt_activity->execute([$yesterday]);
    $activities = $stmt_activity->fetchAll(PDO::FETCH_ASSOC);


    foreach ($activities as $activity) {
        $student_id = $activity['student_id'];
        $student_name = getStudentName($pdo, $student_id); // Helper function
        $parents = getParentsForStudent($pdo, $student_id); // Helper function

        if (empty($parents)) {
            echo "No parents linked for student ID $student_id. Skipping notifications.\n";
            continue;
        }

        // --- A. Daily Missed Study Check ---
        // Assuming planned_study_minutes is a baseline for daily study expectation
        if ($activity['completed_study_minutes'] < ($activity['planned_study_minutes'] > 0 ? $activity['planned_study_minutes'] : 30) || // Default 30 mins if no plan
            $activity['tasks_completed_count'] < (getTasksDueCount($pdo, $student_id, $yesterday) * 0.6)) { // If less than 60% of due tasks completed
            
            foreach ($parents as $parent_id) {
                createNotification(
                    $pdo,
                    $parent_id,
                    $student_id,
                    'missed_study',
                    "Your child, {$student_name}, missed today’s study target. Encourage them to continue tomorrow."
                );
            }
        }

        // --- B. Streak Break Alert ---
        // A streak break occurs if the student had an active streak before yesterday,
        // but did not complete any study activity yesterday.
        // We use the current state from the `study_streaks` table for this check.
        $stmt_latest_streak = $pdo->prepare(
            "SELECT current_streak, last_completed_date FROM study_streaks WHERE student_id = ?"
        );
        $stmt_latest_streak->execute([$student_id]);
        $latest_streak_info = $stmt_latest_streak->fetch(PDO::FETCH_ASSOC);
        
        $had_active_streak_before_yesterday = false;
        if ($latest_streak_info && $latest_streak_info['current_streak'] > 0) {
            // Check if their last completed date was before yesterday. If so, they had a streak,
            // but missed yesterday, indicating a break.
            if ($latest_streak_info['last_completed_date'] < $yesterday) {
                 $had_active_streak_before_yesterday = true;
            }
        }

        if ($had_active_streak_before_yesterday) {
            foreach ($parents as $parent_id) {
                createNotification(
                    $pdo,
                    $parent_id,
                    $student_id,
                    'streak_break',
                    "Your child, {$student_name}, missed study activity yesterday, breaking their {$latest_streak_info['current_streak']}-day streak. A gentle reminder may help them restart."
                );
            }
        }



        // --- C. Low Focus Time Alert ---
        if ($activity['total_focus_minutes'] < 20) {
            foreach ($parents as $parent_id) {
                createNotification(
                    $pdo,
                    $parent_id,
                    $student_id,
                    'low_focus',
                    "Your child, {$student_name}, had low focus time yesterday. Try motivating them to study in short sessions."
                );
            }
        }

        // --- D. Low Mood Alert ---
        $low_moods = ['stressed', 'tired', 'unmotivated']; // 'unmotivated' is not in current enum, assuming general low
        if ($activity['mood'] && in_array($activity['mood'], $low_moods)) {
            foreach ($parents as $parent_id) {
                createNotification(
                    $pdo,
                    $parent_id,
                    $student_id,
                    'mood_alert',
                    "Your child, {$student_name}, reported feeling {$activity['mood']} yesterday. They may need support or a break."
                );
            }
        }
    }
    echo "Daily notification cron job completed successfully.\n";

} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    error_log("Daily Notification Cron Error: " . $e->getMessage());
} catch (Exception $e) {
    echo "General error: " . $e->getMessage() . "\n";
    error_log("Daily Notification Cron Error: " . $e->getMessage());
}

?>
