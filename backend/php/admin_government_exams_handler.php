<?php
require_once 'config.php';
require_once 'functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../admin_login.php');
    exit();
}

$pdo = getDBConnection();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO government_exams (exam_name, exam_date, application_start_date, application_end_date, description, eligibility_criteria, official_website_url, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['exam_name'],
            $_POST['exam_date'],
            !empty($_POST['application_start_date']) ? $_POST['application_start_date'] : null,
            !empty($_POST['application_end_date']) ? $_POST['application_end_date'] : null,
            $_POST['description'],
            $_POST['eligibility_criteria'],
            $_POST['official_website_url'],
            $_POST['status']
        ]);
        
        logAdminActivity($pdo, $_SESSION['user_id'], 'create_exam', 'government_exams', $pdo->lastInsertId(), "Created exam: " . $_POST['exam_name']);
        header('Location: ../../admin/government_exams.php?msg=Exam created successfully');

    } elseif ($action === 'update') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE government_exams SET exam_name=?, exam_date=?, application_start_date=?, application_end_date=?, description=?, eligibility_criteria=?, official_website_url=?, status=? WHERE id=?");
        $stmt->execute([
            $_POST['exam_name'],
            $_POST['exam_date'],
            !empty($_POST['application_start_date']) ? $_POST['application_start_date'] : null,
            !empty($_POST['application_end_date']) ? $_POST['application_end_date'] : null,
            $_POST['description'],
            $_POST['eligibility_criteria'],
            $_POST['official_website_url'],
            $_POST['status'],
            $id
        ]);

        logAdminActivity($pdo, $_SESSION['user_id'], 'update_exam', 'government_exams', $id, "Updated exam: " . $_POST['exam_name']);
        header('Location: ../../admin/government_exams.php?msg=Exam updated successfully');

    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        
        // Fetch name for logging
        $stmt_get = $pdo->prepare("SELECT exam_name FROM government_exams WHERE id = ?");
        $stmt_get->execute([$id]);
        $exam = $stmt_get->fetch();
        $examName = $exam ? $exam['exam_name'] : 'Unknown';

        $stmt = $pdo->prepare("DELETE FROM government_exams WHERE id = ?");
        $stmt->execute([$id]);

        logAdminActivity($pdo, $_SESSION['user_id'], 'delete_exam', 'government_exams', $id, "Deleted exam: " . $examName);
        header('Location: ../../admin/government_exams.php?msg=Exam deleted successfully');
    } else {
        header('Location: ../../admin/government_exams.php?error=Invalid action');
    }
} catch (PDOException $e) {
    header('Location: ../../admin/government_exams.php?error=Database error: ' . urlencode($e->getMessage()));
}
?>