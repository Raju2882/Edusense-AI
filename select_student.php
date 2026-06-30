<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect('login.php');
}

$pdo = getDBConnection();
$parent_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT s.id, s.name 
    FROM students s
    JOIN parent_student_link psl ON s.id = psl.student_id
    WHERE psl.parent_id = ?
");
$stmt->execute([$parent_id]);
$students = $stmt->fetchAll();

if (count($students) === 1) {
    $_SESSION['linked_student_id'] = $students[0]['id'];
    redirect('parent_dashboard.php');
}

$page_title = 'Select Student';
include 'frontend/includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h2>Select a Student</h2>
                </div>
                <div class="card-body">
                    <p>You are linked to multiple students. Please select which student's dashboard you would like to view.</p>
                    <ul class="list-group">
                        <?php foreach ($students as $student): ?>
                            <li class="list-group-item">
                                <a href="set_student.php?student_id=<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['name']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>
