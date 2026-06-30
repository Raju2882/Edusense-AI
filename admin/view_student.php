<?php
require_once '../backend/php/admin_auth_middleware.php'; // Protect this page
require_once '../backend/php/config.php';
require_once '../backend/php/functions.php';

$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$student_name = "Student"; // Default name, will be updated by JS

if ($student_id === 0) {
    // Redirect or show error if student ID is not provided
    header('Location: students.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Student - <?php echo htmlspecialchars($student_name); ?> - Admin Dashboard</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .data-section {
            background-color: #fff;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .data-section h2 {
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .data-section ul {
            list-style: none;
            padding: 0;
        }
        .data-section ul li {
            padding: 8px 0;
            border-bottom: 1px dotted #eee;
        }
        .data-section ul li:last-child {
            border-bottom: none;
        }
        .data-section table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .data-section table th, .data-section table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .data-section table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .no-data {
            color: #666;
            font-style: italic;
            padding: 10px;
        }
        .back-button {
            display: inline-block;
            background-color: #6c757d;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
            margin-bottom: 20px;
        }
        .back-button:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include '../frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include '../frontend/includes/admin_header.php'; ?>
            <main class="admin-content">
                <a href="students.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Students</a>
                <h1 class="dashboard-title">Viewing Student: <span id="student-display-name"><?php echo htmlspecialchars($student_name); ?></span> (ID: <?php echo $student_id; ?>)</h1>

                <!-- General Student Information -->
                <div class="data-section">
                    <h2>General Information</h2>
                    <ul id="general-info">
                        <li><strong>Email:</strong> <span id="student-email">Loading...</span></li>
                        <li><strong>Registration Date:</strong> <span id="student-reg-date">Loading...</span></li>
                        <li><strong>Account Status:</strong> <span id="student-status">Loading...</span></li>
                        <li><strong>Linked Parent:</strong> <span id="student-parent">Loading...</span></li>
                    </ul>
                </div>

                <!-- Study Plans -->
                <div class="data-section">
                    <h2>Study Plans</h2>
                    <div id="study-plans-content">
                        <p class="no-data">Loading study plans...</p>
                    </div>
                </div>

                <!-- Focus Sessions -->
                <div class="data-section">
                    <h2>Focus Sessions</h2>
                    <div id="focus-sessions-content">
                        <p class="no-data">Loading focus sessions...</p>
                    </div>
                </div>

                <!-- Daily Insights -->
                <div class="data-section">
                    <h2>Daily Insights</h2>
                    <div id="daily-insights-content">
                        <p class="no-data">Loading daily insights...</p>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const studentId = <?php echo $student_id; ?>;
            fetchStudentData(studentId);
        });

        function fetchStudentData(studentId) {
            fetch(`<?php echo BASE_URL; ?>/backend/php/admin-view-student-handler.php?action=fetch_student_data&student_id=${studentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update student name in title
                        document.getElementById('student-display-name').textContent = data.student_info.name;

                        // General Information
                        document.getElementById('student-email').textContent = data.student_info.email;
                        document.getElementById('student-reg-date').textContent = data.student_info.registration_date;
                        document.getElementById('student-status').textContent = data.student_info.is_active === 1 ? 'Active' : 'Inactive';
                        document.getElementById('student-parent').textContent = data.student_info.parent_email || 'N/A';

                        // Study Plans
                        renderStudyPlans(data.study_plans);

                        // Focus Sessions
                        renderFocusSessions(data.focus_sessions);

                        // Daily Insights
                        renderDailyInsights(data.daily_insights);

                    } else {
                        alert('Error fetching student data: ' + data.message);
                        // Potentially redirect back to students.php or show a detailed error
                        window.location.href = 'students.php';
                    }
                })
                .catch(error => {
                    console.error('Error fetching student data:', error);
                    alert('An error occurred while fetching student data.');
                    window.location.href = 'students.php';
                });
        }

        function renderStudyPlans(studyPlans) {
            const container = document.getElementById('study-plans-content');
            container.innerHTML = ''; // Clear loading message

            if (studyPlans && studyPlans.length > 0) {
                const table = document.createElement('table');
                table.innerHTML = `
                    <thead>
                        <tr>
                            <th>Plan ID</th>
                            <th>Title</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Completion Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                `;
                const tbody = table.querySelector('tbody');
                studyPlans.forEach(plan => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${plan.id}</td>
                        <td>${plan.plan_title}</td>
                        <td>${plan.start_date}</td>
                        <td>${plan.end_date}</td>
                        <td>${plan.status}</td>
                        <td>${plan.completion_date || 'N/A'}</td>
                    `;
                    tbody.appendChild(row);
                });
                container.appendChild(table);
            } else {
                container.innerHTML = '<p class="no-data">No study plans found for this student.</p>';
            }
        }

        function renderFocusSessions(focusSessions) {
            const container = document.getElementById('focus-sessions-content');
            container.innerHTML = ''; // Clear loading message

            if (focusSessions && focusSessions.length > 0) {
                const table = document.createElement('table');
                table.innerHTML = `
                    <thead>
                        <tr>
                            <th>Session ID</th>
                            <th>Date</th>
                            <th>Duration (minutes)</th>
                            <th>Distractions</th>
                            <th>Mood</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                `;
                const tbody = table.querySelector('tbody');
                focusSessions.forEach(session => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${session.id}</td>
                        <td>${session.session_date}</td>
                        <td>${session.duration_minutes}</td>
                        <td>${session.distractions_count}</td>
                        <td>${session.mood || 'N/A'}</td>
                    `;
                    tbody.appendChild(row);
                });
                container.appendChild(table);
            } else {
                container.innerHTML = '<p class="no-data">No focus sessions found for this student.</p>';
            }
        }

        function renderDailyInsights(dailyInsights) {
            const container = document.getElementById('daily-insights-content');
            container.innerHTML = ''; // Clear loading message

            if (dailyInsights && dailyInsights.length > 0) {
                const table = document.createElement('table');
                table.innerHTML = `
                    <thead>
                        <tr>
                            <th>Insight Date</th>
                            <th>Focus Score</th>
                            <th>Distraction Score</th>
                            <th>Total Study Minutes</th>
                            <th>Tasks Completed</th>
                            <th>Tasks Missed</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                `;
                const tbody = table.querySelector('tbody');
                dailyInsights.forEach(insight => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${insight.insight_date}</td>
                        <td>${insight.focus_score}</td>
                        <td>${insight.distraction_score}</td>
                        <td>${insight.total_study_minutes}</td>
                        <td>${insight.tasks_completed}</td>
                        <td>${insight.tasks_missed}</td>
                    `;
                    tbody.appendChild(row);
                });
                container.appendChild(table);
            } else {
                container.innerHTML = '<p class="no-data">No daily insights found for this student.</p>';
            }
        }
    </script>
</body>
</html>
