<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['user_name'];
$student_email_address = $_SESSION['user_email'];

$pdo = getDBConnection();

// Fetch student details from the database
$stmt = $pdo->prepare("SELECT name, email FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student_data = $stmt->fetch(PDO::FETCH_ASSOC);

if ($student_data) {
    $student_name = $student_data['name'];
    $student_email_address = $student_data['email'];
}

$page_title = 'Student Profile';
include 'frontend/includes/header.php'; // Include the header for consistent styling
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - EduSynch</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/frontend/css/style.css">
    <!-- FontAwesome for icons, or similar icon library -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Left Sidebar - Re-use the student dashboard sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3>EduSynch</h3>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="<?php echo BASE_URL; ?>/student_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/my_study_plan.php"><i class="fas fa-book"></i> My Study Plan</a></li>
                    <li><a href="http://localhost/edusynch/questionnaire.php"><i class="fas fa-brain"></i> Learning Style Report</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/solver.php"><i class="fas fa-lightbulb"></i> Problem Solver</a></li>
                    <li><a href="http://localhost/edusynch/news.php"><i class="fas fa-bullhorn"></i> News & Updates</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/parent_link_requests_page.php"><i class="fas fa-user-friends"></i> Parent Sync</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/connected_parents_page.php"><i class="fas fa-users"></i> My Parents</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/student_profile.php" class="active"><i class="fas fa-user-circle"></i> My Profile</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="main-content-wrapper">
            <!-- Top Header - Re-use the student dashboard header -->
            <header class="top-header">
                <div class="header-search">
                    <input type="text" placeholder="Search...">
                    <i class="fas fa-search"></i>
                </div>
                <div class="header-actions">
                    <i class="fas fa-bell"></i>
                    <a href="<?php echo BASE_URL; ?>/student_profile.php" class="text-decoration-none">
                        <i class="fas fa-user-circle"></i>
                    </a>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="main-content">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-lg-8 offset-lg-2">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h2 class="card-title text-center mb-4">Student Profile</h2>
                                    <div class="profile-details">
                                        <p><strong>Name:</strong> <?php echo htmlspecialchars($student_name); ?></p>
                                        <p><strong>Email:</strong> <?php echo htmlspecialchars($student_email_address); ?></p>
                                        <!-- Add more profile details as needed -->
                                    </div>
                                    <div class="text-center mt-4">
                                        <a href="#" class="btn btn-primary disabled">Edit Profile (Coming Soon)</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS Bundle (popper included) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>/frontend/js/main.js"></script>
</body>
</html>