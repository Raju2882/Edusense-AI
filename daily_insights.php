<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$student_id = $_SESSION['user_id'];
$page_title = 'Daily Insights Report';
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-lg p-4">
                <h1 class="text-center text-primary mb-4">Your Daily Insights Report</h1>
                <p class="text-center text-muted mb-5">A summary of your activities, task progress, and well-being.</p>

                <div id="insightsContent">
                    <p class="text-center text-muted">Loading your daily insights...</p>
                    <div class="d-flex justify-content-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-5">
                    <a href="<?php echo BASE_URL; ?>/student_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const insightsContent = document.getElementById('insightsContent');

    function fetchDailyInsightsReport() {
        insightsContent.innerHTML = `
            <p class="text-center text-muted">Loading your daily insights...</p>
            <div class="d-flex justify-content-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        `;

        fetch('<?php echo BASE_URL; ?>/backend/php/fetch-daily-insights-report.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayReport(data.report);
                } else {
                    insightsContent.innerHTML = `<p class="alert alert-danger text-center">${data.message || 'Failed to load report.'}</p>`;
                }
            })
            .catch(error => {
                console.error('Error fetching daily insights report:', error);
                insightsContent.innerHTML = `<p class="alert alert-danger text-center">An error occurred while fetching your report.</p>`;
            });
    }

    function displayReport(report) {
        let reportHtml = `
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><i class="fas fa-tasks me-2"></i>Task Completion</h5>
                            <p class="card-text">Tasks Completed Today: <strong>${report.tasksCompletedToday}</strong></p>
                            <p class="card-text">Tasks Remaining Today: <strong>${report.tasksRemainingToday}</strong></p>
                            <p class="card-text">Total Tasks Completed (Last 7 Days): <strong>${report.totalTasksCompletedLast7Days}</strong></p>
                            <p class="card-text">Overall Task Completion Rate: <strong>${report.overallCompletionRate}%</strong></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><i class="fas fa-chart-line me-2"></i>Focus & Productivity</h5>
                            <p class="card-text">Total Focus Minutes Today: <strong>${report.totalFocusMinutesToday}</strong></p>
                            <p class="card-text">Longest Focus Session Today: <strong>${report.longestFocusSessionToday} mins</strong></p>
                            <p class="card-text">Average Productivity Score: <strong>${report.averageProductivityScore}</strong></p>
                            <p class="card-text">Distractions Logged Today: <strong>${report.distractionsLoggedToday}</strong></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><i class="fas fa-heartbeat me-2"></i>Health & Well-being</h5>
                            <p class="card-text">Today's Mood: <strong>${report.todaysMood}</strong></p>
                            <p class="card-text">Average Mood (Last 7 Days): <strong>${report.averageMoodLast7Days}</strong></p>
                            <!-- Add more health-related insights if available -->
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><i class="fas fa-award me-2"></i>Achievements</h5>
                            <p class="card-text">Points Earned Today: <strong>${report.pointsEarnedToday}</strong></p>
                            <p class="card-text">Study Plans Generated: <strong>${report.studyPlansGeneratedToday}</strong></p>
                            <p class="card-text">Badges Earned (Last 7 Days): <strong>${report.badgesEarnedLast7Days}</strong></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <h5 class="text-primary border-bottom pb-2 mb-3">Recent Activities</h5>
                <ul class="list-group" id="recentActivitiesList">
                    <!-- Recent activities will be listed here -->
                </ul>
            </div>
        `;
        insightsContent.innerHTML = reportHtml;

        const recentActivitiesList = document.getElementById('recentActivitiesList');
        if (report.recentActivities && report.recentActivities.length > 0) {
            report.recentActivities.forEach(activity => {
                const li = document.createElement('li');
                li.classList.add('list-group-item', 'd-flex', 'justify-content-between', 'align-items-center');
                li.innerHTML = `
                    <span>
                        <i class="fas ${getActivityIcon(activity.activity_type)} me-2"></i>
                        ${formatActivityDescription(activity)}
                    </span>
                    <span class="badge bg-light text-muted">${formatTimeAgo(activity.timestamp)}</span>
                `;
                recentActivitiesList.appendChild(li);
            });
        } else {
            recentActivitiesList.innerHTML = '<li class="list-group-item text-center text-muted">No recent activities logged.</li>';
        }
    }

    function getActivityIcon(activityType) {
        switch (activityType) {
            case 'task_completed': return 'fa-check-circle text-success';
            case 'focus_session_completed': return 'fa-clock text-info';
            case 'study_plan_generated': return 'fa-lightbulb text-warning';
            case 'mood_logged': return 'fa-smile text-primary';
            default: return 'fa-dot-circle text-secondary';
        }
    }

    function formatActivityDescription(activity) {
        let description = '';
        switch (activity.activity_type) {
            case 'task_completed':
                description = `Completed a task (ID: ${activity.activity_details.task_id}) and earned ${activity.activity_details.points_earned} points.`;
                break;
            case 'focus_session_completed':
                description = `Completed a ${activity.activity_details.duration_minutes} min focus session with a score of ${activity.activity_details.productivity_score}.`;
                break;
            case 'study_plan_generated':
                description = `Generated a study plan for ${activity.activity_details.exam_type} exam.`;
                break;
            case 'mood_logged':
                description = `Logged mood as ${activity.activity_details.mood}.`;
                break;
            default:
                description = `${activity.activity_type.replace(/_/g, ' ')} activity.`;
                break;
        }
        return description;
    }

    function formatTimeAgo(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const seconds = Math.round((now - date) / 1000);
        const minutes = Math.round(seconds / 60);
        const hours = Math.round(minutes / 60);
        const days = Math.round(hours / 24);

        if (seconds < 60) return `${seconds} seconds ago`;
        if (minutes < 60) return `${minutes} minutes ago`;
        if (hours < 24) return `${hours} hours ago`;
        if (days < 30) return `${days} days ago`;
        return date.toLocaleDateString();
    }

    fetchDailyInsightsReport();
});
</script>