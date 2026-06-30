<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'parent') {
    redirect('login.php');
}

if (!isset($_GET['student_id'])) {
    redirect('select_student.php');
}

$pdo = getDBConnection();
$parent_id = $_SESSION['user_id'];
$student_id = $_GET['student_id'];

// Verify that the parent is actually linked to this student
$stmt = $pdo->prepare("SELECT COUNT(*) FROM parent_student_link WHERE parent_id = ? AND student_id = ?");
$stmt->execute([$parent_id, $student_id]);
$is_linked = $stmt->fetchColumn();

if ($is_linked) {
    $_SESSION['linked_student_id'] = $student_id;
    redirect('parent_dashboard.php');
} else {
    // Not linked, redirect back
    redirect('select_student.php?error=notlinked');
}
?>
