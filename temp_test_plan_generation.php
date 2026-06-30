<?php
// c:\Users\acer\Desktop\edusynch\temp_test_plan_generation.php

// Simulate session start and user login
session_start();
$_SESSION['user_id'] = 1; // Assuming a student with ID 1 exists
$_SESSION['user_type'] = 'student';
$_SESSION['username'] = 'teststudent';

// Simulate POST data from the frontend
$_POST['learning_style'] = 'Reading/Writing';
$_POST['exam_date'] = date('Y-m-d', strtotime('+30 days')); // Exam in 30 days
$_POST['daily_hours'] = 2;
$_POST['all_subjects'] = 'Mathematics,Physics,Chemistry,Biology';
$_POST['weak_subjects'] = 'Mathematics,Physics';

// Capture output
ob_start();
require __DIR__ . '/backend/php/generate-study-plan-handler.php';
$output = ob_get_clean();

echo "Handler Output:\n";
echo $output;

// For manual verification: SELECT * FROM study_plans WHERE student_id = 1 ORDER BY created_at DESC;

?>
