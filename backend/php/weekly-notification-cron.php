<?php
// backend/php/weekly-notification-cron.php
// This script is intended to be run as a weekly cron job, for example, every Sunday at 7 PM.

// Include necessary files
require_once 'config.php';
require_once 'notification_functions.php'; // Helper functions

// Prevent direct access via browser
if (php_sapi_name() !== 'cli') {
    die("This script can only be run from the command line.");
}

echo "Starting weekly notification cron job...\n";

try {
    $pdo = getDBConnection();

    // Define the start and end of the last week (Sunday to Saturday)
    // Runs on Sunday, so last week is (2 Sundays ago) to (last Saturday)
    $endOfLastWeek = date('Y-m-d', strtotime('last Saturday'));
    $startOfLastWeek = date('Y-m-d', strtotime('last Sunday', strtotime($endOfLastWeek)));

    echo "Processing weekly summary for the week: {$startOfLastWeek} to {$endOfLastWeek}\n";

    // Retrieve all active students
    $stmt_students = $pdo->query("SELECT id FROM students");
    $students = $stmt_students->fetchAll(PDO::FETCH_COLUMN);

    foreach ($students as $student_id) {
        $student_name = getStudentName($pdo, $student_id);
        $parents = getParentsForStudent($pdo, $student_id);

        if (empty($parents)) {
            echo "No parents linked for student ID $student_id. Skipping weekly summary.\n";
            continue;
        }

        // --- Calculate Weekly Summary Data ---
        $totalStudyMinutes = 0;
        $dailyStudyData = []; // Store study minutes per day

        // Fetch daily insights for the last week
        $stmt_daily_insights = $pdo->prepare(
            "SELECT insight_date, total_study_minutes, focus_score, tasks_completed FROM daily_insights
             WHERE student_id = ? AND insight_date BETWEEN ? AND ?
             ORDER BY insight_date ASC"
        );
        $stmt_daily_insights->execute([$student_id, $startOfLastWeek, $endOfLastWeek]);
        $insights = $stmt_daily_insights->fetchAll(PDO::FETCH_ASSOC);

        $bestDay = ['date' => 'N/A', 'minutes' => 0];
        $lowestDay = ['date' => 'N/A', 'minutes' => PHP_INT_MAX];
        $totalTasksCompleted = 0;
        $totalFocusScore = 0;
        $daysCounted = 0;

        foreach ($insights as $insight) {
            $date = $insight['insight_date'];
            $minutes = $insight['total_study_minutes'];
            $focusScore = $insight['focus_score'];

            $totalStudyMinutes += $minutes;
            $dailyStudyData[$date] = $minutes;
            $totalTasksCompleted += $insight['tasks_completed'];
            
            if ($minutes > $bestDay['minutes']) {
                $bestDay['minutes'] = $minutes;
                $bestDay['date'] = date('M d', strtotime($date));
            }
            if ($minutes < $lowestDay['minutes']) {
                $lowestDay['minutes'] = $minutes;
                $lowestDay['date'] = date('M d', strtotime($date));
            }

            $totalFocusScore += $focusScore;
            $daysCounted++;
        }

        $totalStudyHours = round($totalStudyMinutes / 60, 1);
        $averageFocusScore = $daysCounted > 0 ? round($totalFocusScore / $daysCounted) : 0;

        // Fetch streak data at the end of the week
        $stmt_streak = $pdo->prepare(
            "SELECT current_streak, max_streak FROM study_streaks WHERE student_id = ?"
        );
        $stmt_streak->execute([$student_id]);
        $streak_data = $stmt_streak->fetch(PDO::FETCH_ASSOC);
        $currentStreak = $streak_data['current_streak'] ?? 0;
        $maxStreak = $streak_data['max_streak'] ?? 0;


        // --- Construct Message ---
        $message = "🌟 Weekly Summary for {$student_name} ({$startOfLastWeek} - {$endOfLastWeek}) 🌟\n\n";
        $message .= "📚 Total Study Hours: {$totalStudyHours} hours\n";
        $message .= "🏆 Best Study Day: {$bestDay['date']} ({$bestDay['minutes']} mins)\n";
        $message .= "🐢 Lowest Study Day: {$lowestDay['date']} ({$lowestDay['minutes']} mins)\n";
        $message .= "🔥 Current Study Streak: {$currentStreak} days\n";
        $message .= "✨ Average Focus Score: {$averageFocusScore}%\n";
        $message .= "✅ Tasks Completed This Week: {$totalTasksCompleted}\n\n";
        $message .= "Keep up the great work, and remember consistency is key for success!";

        // Create notification for each parent
        foreach ($parents as $parent_id) {
            createNotification(
                $pdo,
                $parent_id,
                $student_id,
                'weekly_summary',
                $message
            );
        }
        echo "Generated weekly summary for student ID $student_id.\n";
    }
    echo "Weekly notification cron job completed successfully.\n";

} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    error_log("Weekly Notification Cron Error: " . $e->getMessage());
} catch (Exception $e) {
    echo "General error: " . $e->getMessage() . "\n";
    error_log("Weekly Notification Cron Error: " . $e->getMessage());
}
