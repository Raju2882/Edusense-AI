<?php

function generateAIInsights($history) {
    if (empty($history)) {
        return ["Not enough data to generate insights. Encourage your child to log their activities."];
    }

    $insights = [];
    $total_days = count($history);
    $total_study_time = array_sum(array_column($history, 'completed_study_minutes'));
    $avg_study_time = $total_days > 0 ? $total_study_time / $total_days : 0;

    // Insight 1: Study consistency
    if ($avg_study_time > 60) {
        $insights[] = "Your child shows strong consistency, studying over an hour on average daily.";
    } elseif ($avg_study_time > 20) {
        $insights[] = "Your child is developing a good study routine. Encourage them to keep it up!";
    } else {
        $insights[] = "Building a consistent study habit is a work in progress. Small, regular sessions can help.";
    }

    // Insight 2: Focus score trends
    $focus_scores = array_column($history, 'focus_score');
    $avg_focus = count($focus_scores) > 0 ? array_sum($focus_scores) / count($focus_scores) : 0;
    if ($avg_focus > 85) {
        $insights[] = "Their average focus score is excellent, indicating a highly productive study environment.";
    } elseif ($avg_focus > 60) {
        $insights[] = "Focus is generally good. Minimizing distractions could boost it further.";
    } else {
        $insights[] = "There might be some distractions affecting focus. It could be helpful to identify and reduce them.";
    }

    // Insight 3: Patterns in missed tasks
    $missed_tasks_days = array_filter($history, fn($day) => ($day['tasks_missed'] ?? 0) > 0);
    if (count($missed_tasks_days) > $total_days / 2) {
        $insights[] = "Missed tasks seem to be a recurring challenge. Breaking tasks into smaller steps might help.";
    }

    // Insight 4: Mood and productivity correlation (simplified)
    $mood_data = array_column($history, 'mood', 'activity_date');
    $productive_days = array_filter($history, fn($day) => ($day['completed_study_minutes'] ?? 0) > $avg_study_time);
    $happy_productive_days = 0;
    foreach($productive_days as $day) {
        if (isset($mood_data[$day['activity_date']]) && in_array($mood_data[$day['activity_date']], ['happy', 'normal'])) {
            $happy_productive_days++;
        }
    }
    if(count($productive_days) > 0 && $happy_productive_days / count($productive_days) > 0.6) {
        $insights[] = "A positive mood appears to be strongly linked to higher productivity for your child.";
    }
    
    return array_slice($insights, 0, 4); // Return up to 4 insights
}

function generateParentSuggestions($history, $weekly_summary) {
    if (empty($history)) {
        return ["Start by helping your child set up a simple study plan for the week."];
    }
    
    $suggestions = [];

    // Suggestion 1: Based on weekly performance
    if ($weekly_summary['total_minutes'] > 300) {
        $suggestions[] = "Your child had a great study week! Acknowledge their hard work to boost their motivation.";
    } else {
        $suggestions[] = "This week was a bit light on studying. A gentle check-in to see if they need help might be beneficial.";
    }
    
    // Suggestion 2: Based on best/weakest day
    if ($weekly_summary['best_study_day'] !== 'N/A' && $weekly_summary['best_study_day'] === $weekly_summary['weakest_day']) {
        // Handle case where there's only one day of data
    } else if ($weekly_summary['weakest_day'] !== 'N/A') {
        $suggestions[] = "It seems " . $weekly_summary['weakest_day'] . " was a challenging day. Maybe plan for lighter tasks or more breaks on that day this week.";
    }
    
    // Suggestion 3: Based on focus
    $focus_scores = array_column($history, 'focus_score');
    $avg_focus = count($focus_scores) > 0 ? array_sum($focus_scores) / count($focus_scores) : 0;
    if($avg_focus < 60 && $avg_focus > 0) {
        $suggestions[] = "To improve focus, you could try creating a 'distraction-free zone' for study time.";
    }

    // Suggestion 4: Based on streak
    if ($weekly_summary['streak'] > 3) {
        $suggestions[] = "The study streak is building up! Celebrate this milestone with them to keep the momentum going.";
    } else {
        $suggestions[] = "Help your child aim for a 3-day study streak to start building a consistent habit.";
    }

    return array_slice($suggestions, 0, 4);
}
