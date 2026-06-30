<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Ensure parent is logged in
if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect('login.php');
}

// Ensure a student is selected to view
if (!isset($_SESSION['viewing_student_id'])) {
    // If no student is selected, redirect to parent dashboard or a page to select a student
    redirect('parent_dashboard.php?message=Please select a student to view their exam progress.');
}

$page_title = 'Parent Government Exams Monitoring';
include 'frontend/includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - EduSynch</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .exam-monitoring-container {
            max-width: 900px;
            margin: 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .exam-card {
            margin-bottom: 20px;
        }
        .exam-card-header {
            background-color: #007bff;
            color: white;
            padding: 15px;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .exam-card-body {
            padding: 20px;
            border: 1px solid #dee2e6;
            border-top: none;
            border-radius: 0 0 8px 8px;
        }
        .exam-card-body p {
            margin-bottom: 8px;
        }
        .exam-card-body strong {
            color: #333;
        }
        .preparation-status-badge {
            padding: .35em .65em;
            border-radius: .25rem;
            font-size: .75em;
            font-weight: 700;
            color: #fff;
        }
        .status-not-started { background-color: #6c757d; } /* gray */
        .status-in-progress { background-color: #0d6efd; } /* blue */
        .status-completed { background-color: #28a745; } /* green */
        .status-at-risk { background-color: #ffc107; } /* yellow */
        .status-delayed { background-color: #dc3545; } /* red */
    </style>
</head>
<body>

<div class="exam-monitoring-container">
    <h2 class="mb-4 text-center">Government Exam Monitoring for <span id="studentNameDisplay">Your Student</span></h2>

    <div id="examsList" class="mt-4">
        <!-- Exam cards will be loaded here by JavaScript -->
        <p class="text-center text-muted">Loading exam data...</p>
    </div>

    <div class="text-center mt-4">
        <a href="parent_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS for Parent Government Exams -->
<script src="frontend/js/parent_government_exams.js"></script>
</body>
</html>

<?php
include 'frontend/includes/footer.php';
?>
