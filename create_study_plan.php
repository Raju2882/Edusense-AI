<?php
session_start();
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/my_study_plan.php');
}

// 1. Authentication & Authorization
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    $_SESSION['plan_message'] = ['type' => 'danger', 'text' => 'You must be logged in as a student.'];
    redirect(BASE_URL . '/my_study_plan.php');
}

$student_id = $_SESSION['user_id'];

// 2. Input Validation
$exam_type = trim($_POST['exam_type'] ?? '');
$exam_name = trim($_POST['exam_name'] ?? '');
$exam_date = trim($_POST['exam_date'] ?? '');
$daily_study_hours = filter_input(INPUT_POST, 'daily_study_hours', FILTER_VALIDATE_INT);

$errors = [];
if (empty($exam_type)) $errors[] = "Exam type is required.";
if (empty($exam_name)) $errors[] = "Exam name is required.";
if (empty($exam_date) || !validateDate($exam_date)) $errors[] = "A valid exam date is required.";
if ($daily_study_hours === false || $daily_study_hours < 1 || $daily_study_hours > 12) {
    $errors[] = "Daily study hours must be between 1 and 12.";
}

// Validate exam date is in the future
if (empty($errors) && strtotime($exam_date) <= time()) {
    $errors[] = "Exam date must be in the future.";
}

if (!empty($errors)) {
    $_SESSION['plan_message'] = ['type' => 'danger', 'text' => implode('<br>', $errors)];
    redirect(BASE_URL . '/my_study_plan.php');
}

// 3. File Upload Handling (Optional Syllabus)
$syllabus_file_path = null;
if (isset($_FILES['syllabus_pdf']) && $_FILES['syllabus_pdf']['error'] == UPLOAD_ERR_OK) {
    // Basic validation for PDF
    $file_info = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $file_info->file($_FILES['syllabus_pdf']['tmp_name']);
    if ($mime_type == 'application/pdf' && $_FILES['syllabus_pdf']['size'] <= 5 * 1024 * 1024) { // 5MB limit
        $upload_dir = __DIR__ . '/uploads/syllabuses/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = uniqid('syllabus_', true) . '.pdf';
        $syllabus_file_path = $upload_dir . $file_name;
        if (!move_uploaded_file($_FILES['syllabus_pdf']['tmp_name'], $syllabus_file_path)) {
            $syllabus_file_path = null; // Failed to move
            $_SESSION['plan_message'] = ['type' => 'warning', 'text' => 'Could not save syllabus file, but plan was created.'];
        }
    } else {
        $_SESSION['plan_message'] = ['type' => 'warning', 'text' => 'Invalid PDF file or size > 5MB. Plan created without syllabus.'];
    }
}

// 4. Database Insertion
$pdo = getDBConnection();
try {
    // Insert the main study plan
    $stmt = $pdo->prepare(
        "INSERT INTO study_plans (student_id, exam_type, exam_name, exam_date, daily_study_hours, syllabus_path, due_date) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    // Note: due_date is set to exam_date for this simplified example.
    $stmt->execute([$student_id, $exam_type, $exam_name, $exam_date, $daily_study_hours, $syllabus_file_path, $exam_date]);
    $plan_id = $pdo->lastInsertId();

    // --- TASK GENERATION LOGIC ---
    // This logic generates a simple day-wise task list.
    // A more advanced version could parse the syllabus PDF to create subject-specific tasks.

    $start_date = new DateTime(); // Today
    $end_date = new DateTime($exam_date);
    $interval = new DateInterval('P1D'); // 1-day interval
    $period = new DatePeriod($start_date, $interval, $end_date);

    $task_stmt = $pdo->prepare(
        "INSERT INTO study_plan_tasks (plan_id, title, description, status, task_type) VALUES (?, ?, ?, ?, ?)"
    );

    $day_count = 1;
    foreach ($period as $date) {
        $task_title = "Day " . $day_count . ": Study for " . htmlspecialchars($exam_name);
        $task_description = "Focus on core subjects. Dedicate " . htmlspecialchars($daily_study_hours) . " hours today.";
        // We can alternate task types for variety
        $task_type = ($day_count % 3 == 0) ? 'review' : (($day_count % 2 == 0) ? 'practice' : 'reading');
        
        $task_stmt->execute([$plan_id, $task_title, $task_description, 'pending', $task_type]);
        $day_count++;
    }

    $_SESSION['plan_message'] = ['type' => 'success', 'text' => 'Your study plan has been successfully created!'];

} catch (PDOException $e) {
    error_log("Study plan creation failed: " . $e->getMessage());
    $_SESSION['plan_message'] = ['type' => 'danger', 'text' => 'A database error occurred while creating the plan.'];
}

redirect(BASE_URL . '/my_study_plan.php');

function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}
?>