<?php
// daily_insights_cron.php
// This script should be run once per day (e.g., via a cron job) to calculate and store daily insights for each student.

require_once 'config.php';
require_once 'functions.php';

echo "Starting Daily Insights Cron Job...\n";

try {
    $pdo = getDBConnection();
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    // Get all students
    $stmt_students = $pdo->query("SELECT id FROM students");
    $students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);

    foreach ($students as $student) {
        $student_id = $student['id'];
        echo "Processing student ID: $student_id for date: $yesterday\n";

        // 1. Calculate Total Study Time from focus_sessions
        $stmt_focus = $pdo->prepare("SELECT SUM(duration_minutes) as total_study_minutes, SUM(distractions_logged) as total_distractions FROM focus_sessions WHERE student_id = ? AND DATE(end_time) = ?");
        $stmt_focus->execute([$student_id, $yesterday]);
        $focus_data = $stmt_focus->fetch(PDO::FETCH_ASSOC);
        $total_study_minutes = $focus_data['total_study_minutes'] ?? 0;
        $total_distractions = $focus_data['total_distractions'] ?? 0;

        // 2. Calculate Daily Task Activity from student_activity_log
        $tasks_marked_completed_daily = 0;
        $tasks_marked_uncompleted_daily = 0;

        // Query for tasks marked as completed yesterday
        $stmt_completed_daily = $pdo->prepare(
            "SELECT COUNT(DISTINCT JSON_UNQUOTE(JSON_EXTRACT(activity_details, '$.task_id'))) as count
             FROM student_activity_log
             WHERE student_id = ?
               AND activity_type = 'task_status_update'
               AND JSON_UNQUOTE(JSON_EXTRACT(activity_details, '$.new_status')) = 'completed'
               AND DATE(timestamp) = ?"
        );
        $stmt_completed_daily->execute([$student_id, $yesterday]);
        $tasks_marked_completed_daily = $stmt_completed_daily->fetchColumn();

        // Query for tasks marked as uncompleted (from a previously completed state) yesterday
        $stmt_uncompleted_daily = $pdo->prepare(
            "SELECT COUNT(DISTINCT JSON_UNQUOTE(JSON_EXTRACT(activity_details, '$.task_id'))) as count
             FROM student_activity_log
             WHERE student_id = ?
               AND activity_type = 'task_status_update'
               AND JSON_UNQUOTE(JSON_EXTRACT(activity_details, '$.old_status')) = 'completed'
               AND JSON_UNQUOTE(JSON_EXTRACT(activity_details, '$.new_status')) != 'completed'
               AND DATE(timestamp) = ?"
        );
        $stmt_uncompleted_daily->execute([$student_id, $yesterday]);
        $tasks_marked_uncompleted_daily = $stmt_uncompleted_daily->fetchColumn();


        // 3. Calculate Focus Score and Distraction Score
        $focus_score = 100.00; // Default to 100% focused
        $distraction_score = 0.00; // Default to 0 distractions
        if ($total_study_minutes > 0) {
            // Simple model: 1 distraction reduces focus by 5%
            // Capped at 100% reduction for simplicity
            $focus_reduction_per_distraction = 5; 
            $calculated_focus_reduction = min(100, $total_distractions * $focus_reduction_per_distraction);
            $focus_score = 100 - $calculated_focus_reduction;
            $distraction_score = $calculated_focus_reduction; // Or just total_distractions if we want raw count
        }
        
        // 4. Update Study Streaks
        $current_streak = 0;
        $max_streak = 0;
        $last_completed_date = null;

        $stmt_streak = $pdo->prepare("SELECT current_streak, max_streak, last_completed_date FROM study_streaks WHERE student_id = ?");
        $stmt_streak->execute([$student_id]);
        $streak_data = $stmt_streak->fetch(PDO::FETCH_ASSOC);

        if ($streak_data) {
            $current_streak = $streak_data['current_streak'];
            $max_streak = $streak_data['max_streak'];
            $last_completed_date = $streak_data['last_completed_date'];
        }

        // Check if student studied or completed tasks yesterday
        $studied_yesterday = ($total_study_minutes > 0 || $completed_tasks > 0);
        $previous_day_was_yesterday = (strtotime($last_completed_date) == strtotime('-2 day', strtotime($yesterday)));

        if ($studied_yesterday) {
            if ($last_completed_date == $yesterday) {
                // Already processed for yesterday, do nothing or log
            } elseif ($previous_day_was_yesterday || $current_streak == 0) {
                // Continued streak or started new streak
                $current_streak++;
            } else {
                // Break in streak, new streak starts
                $current_streak = 1;
            }
            $last_completed_date = $yesterday;
        } else {
            // No activity, streak broken
            $current_streak = 0;
        }
        
        if ($current_streak > $max_streak) {
            $max_streak = $current_streak;
        }

        // Update or insert study streak
        $stmt_update_streak = $pdo->prepare(
            "INSERT INTO study_streaks (student_id, current_streak, max_streak, last_completed_date)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE 
                current_streak = VALUES(current_streak), 
                max_streak = VALUES(max_streak), 
                last_completed_date = VALUES(last_completed_date)"
        );
        $stmt_update_streak->execute([$student_id, $current_streak, $max_streak, $last_completed_date]);


        // 5. Calculate Overall Productivity Score (rule-based)
        // Weights can be adjusted based on desired emphasis
        $weight_study_time = 0.3; // 30% from study time
        $weight_task_completion = 0.4; // 40% from task completion
        $weight_focus = 0.2; // 20% from focus score
        $weight_streak = 0.1; // 10% from streak (max 30 days streak to cap influence)

        $normalized_study_time = min(1, $total_study_minutes / 240); // 4 hours daily target
        $normalized_task_completion = $task_completion_percentage / 100;
        $normalized_focus = $focus_score / 100;
        $normalized_streak = min(1, $current_streak / 30); // Cap streak influence at 30 days

        $overall_productivity_score = (
            ($normalized_study_time * $weight_study_time) +
            ($normalized_task_completion * $weight_task_completion) +
            ($normalized_focus * $weight_focus) +
            ($normalized_streak * $weight_streak)
        ) * 100; // Convert to percentage

        // Cap at 100
        $overall_productivity_score = min(100, max(0, $overall_productivity_score));


        // 6. Store calculated data in daily_insights table
        $stmt_insert_insight = $pdo->prepare(
            "INSERT INTO daily_insights (student_id, insight_date, total_study_minutes, tasks_completed, tasks_missed, focus_score, distraction_score, study_streak_count, overall_productivity_score, tasks_marked_completed_daily, tasks_marked_uncompleted_daily)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE 
                total_study_minutes = VALUES(total_study_minutes),
                tasks_completed = VALUES(tasks_completed),
                tasks_missed = VALUES(tasks_missed),
                focus_score = VALUES(focus_score),
                distraction_score = VALUES(distraction_score),
                study_streak_count = VALUES(study_streak_count),
                overall_productivity_score = VALUES(overall_productivity_score),
                tasks_marked_completed_daily = VALUES(tasks_marked_completed_daily),
                tasks_marked_uncompleted_daily = VALUES(tasks_marked_uncompleted_daily)"
        );
        $stmt_insert_insight->execute([
            $student_id, $yesterday, $total_study_minutes, $completed_tasks, $tasks_missed, 
            $focus_score, $distraction_score, $current_streak, $overall_productivity_score,
            $tasks_marked_completed_daily, $tasks_marked_uncompleted_daily
        ]);
        echo "  - Stored daily insight. Study mins: $total_study_minutes, Tasks completed: $completed_tasks, Focus score: $focus_score, Productivity: $overall_productivity_score, Daily completed: $tasks_marked_completed_daily, Daily uncompleted: $tasks_marked_uncompleted_daily\n";


        // 7. Generate and store Actionable Insights (refined)
        $insight_text = '';
        $insight_type = 'observation';

        if ($overall_productivity_score < 40) {
            $insight_text = "Your productivity was a bit low yesterday. Let's review your plan and identify areas for improvement today!";
            $insight_type = 'suggestion';
        } elseif ($overall_productivity_score > 80) {
            $insight_text = "Outstanding work yesterday! Your high productivity is truly impressive. Keep up the excellent effort!";
            $insight_type = 'praise';
        } elseif ($current_streak >= 7 && $studied_yesterday) {
            $insight_text = "You've maintained your study streak for {$current_streak} days! Consistency is paying off. Don't stop now!";
            $insight_type = 'praise';
        } elseif ($total_distractions > 0 && $focus_score < 70) {
            $insight_text = "It looks like distractions impacted your focus yesterday. Consider trying new study environments or techniques to minimize interruptions.";
            $insight_type = 'suggestion';
        } elseif ($task_completion_percentage == 100 && $total_tasks > 0) {
            $insight_text = "All tasks completed yesterday – fantastic! This dedication will lead to great results.";
            $insight_type = 'praise';
        } elseif ($total_study_minutes > 180 && $total_distractions == 0) {
            $insight_text = "You had a long, focused study session yesterday! That's excellent for deep learning.";
            $insight_type = 'praise';
        } else {
            $insight_text = "Keep pushing forward! Every day is a new opportunity to learn and grow.";
            $insight_type = 'observation';
        }


        // Ensure the 'actionable_insights' table and 'type' column exist as per schema.
        // The schema shows 'actionable_insights' table, but doesn't show 'type' column.
        // Assuming 'type' is part of the table based on previous code.
        // If 'actionable_insights' table is not present, this will throw an error.
        $stmt_actionable = $pdo->prepare(
            "INSERT INTO actionable_insights (student_id, insight_text, insight_date, type)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE insight_text = VALUES(insight_text), type = VALUES(type)"
        );
        $stmt_actionable->execute([$student_id, $insight_text, $yesterday, $insight_type]);
        echo "  - Stored actionable insight: '$insight_text' (Type: $insight_type)\n";
        
    }

    echo "Cron job completed successfully.\n";

} catch (PDOException $e) {
    error_log("Daily Insights Cron Job Failed: " . $e->getMessage());
    echo "Error: " . $e->getMessage() . "\n";
}
?>
