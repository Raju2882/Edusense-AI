<?php
require_once '../backend/php/config.php';
require_once '../backend/php/admin_auth_middleware.php';

// Fetch system-wide data
try {
    $pdo = getDBConnection();

    // Total students
    $total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

    // Total parents
    $total_parents = $pdo->query("SELECT COUNT(*) FROM parents")->fetchColumn();

    // Total study plans
    $total_study_plans = $pdo->query("SELECT COUNT(*) FROM study_plans")->fetchColumn();

    // Chart data for daily active students (last 7 days)
    $active_students_labels = [];
    $active_students_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $active_students_labels[] = date('D, M d', strtotime($date));
        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) FROM student_activity WHERE activity_date = ?");
        $stmt->execute([$date]);
        $active_students_data[] = $stmt->fetchColumn();
    }

} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Insights - Admin</title>
    <link rel="stylesheet" href="../frontend/css/admin_style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-wrapper">
        <?php include '../frontend/includes/admin_sidebar.php'; ?>
        <div class="admin-main-content">
            <?php include '../frontend/includes/admin_header.php'; ?>
            <h1 class="page-title">System Insights</h1>

            <div class="dashboard-cards">
                <div class="card">
                    <h3>Total Students</h3>
                    <p class="card-stat"><?php echo $total_students ?? 0; ?></p>
                </div>
                <div class="card">
                    <h3>Total Parents</h3>
                    <p class="card-stat"><?php echo $total_parents ?? 0; ?></p>
                </div>
                <div class="card">
                    <h3>Total Study Plans</h3>
                    <p class="card-stat"><?php echo $total_study_plans ?? 0; ?></p>
                </div>
            </div>

            <div class="chart-container" style="margin-top: 2rem;">
                <canvas id="activeStudentsChart"></canvas>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('activeStudentsChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($active_students_labels ?? []); ?>,
            datasets: [{
                label: 'Daily Active Students',
                data: <?php echo json_encode($active_students_data ?? []); ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 2,
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Students'
                    }
                }
            }
        }
    });
});
</script>

</body>
</html>
