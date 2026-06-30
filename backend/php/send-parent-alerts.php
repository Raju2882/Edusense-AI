<?php
// backend/php/send-parent-alerts.php
// This script is designed to be run as a cron job, e.g., once a day.

// Set error reporting for cron context
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once 'config.php';
require_once 'notification_functions.php'; // NEW: Include notification functions

// --- PHPMailer Setup (Assumes PHPMailer is available in a vendor directory or included) ---
// If you don't have PHPMailer installed via Composer, you'll need to download it
// and adjust these paths. Example: require 'path/to/PHPMailer/src/PHPMailer.php';
// require 'path/to/PHPMailer/src/SMTP.php';
// require 'path/to/PHPMailer/src/Exception.php';

// Example Composer autoload:
// require_once __DIR__ . '/vendor/autoload.php'; 

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// --- Helper function to send email ---
function sendEmail($to, $subject, $body) {
    // These settings need to be configured for your SMTP server
    $mail = new PHPMailer(true);
    try {
        //Server settings
        $mail->isSMTP();                                            // Send using SMTP
        $mail->Host       = 'smtp.example.com';                     // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                                   // Enable SMTP authentication
        $mail->Username   = 'your_email@example.com';               // SMTP username
        $mail->Password   = 'your_email_password';                  // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         // Enable TLS encryption; `PHPMailer::ENCRYPTION_SMTPS` also accepted
        $mail->Port       = 587;                                    // TCP port to connect to

        //Recipients
        $mail->setFrom('no-reply@edusenseai.com', 'EduSense AI');
        $mail->addAddress($to);

        //Content
        $mail->isHTML(true);                                        // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body); // Plain text for non-HTML mail clients

        $mail->send();
        // echo "Email sent to $to successfully.\n";
        return true;
    } catch (Exception $e) {
        error_log("Email to $to could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

try {
    $pdo = getDBConnection();
    $yesterday_date = date('Y-m-d', strtotime('-1 day'));

    // 1. Find missed tasks from yesterday
    $stmt_missed_tasks = $pdo->prepare(
        "SELECT sp.student_id, sp.subject, sp.task_description, sp.due_date, s.name AS student_name
         FROM study_plans sp
         JOIN students s ON sp.student_id = s.id
         WHERE sp.due_date = ? AND sp.status = 'Pending'"
    );
    $stmt_missed_tasks->execute([$yesterday_date]);
    $missed_tasks = $stmt_missed_tasks->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);

    if (empty($missed_tasks)) {
        echo "No missed tasks found for yesterday: $yesterday_date.\n";
        exit();
    }

    // 2. Process missed tasks and notify parents
    foreach ($missed_tasks as $student_id => $tasks) {
        $student_name = $tasks[0]['student_name'];

        // Get parents linked to this student (CORRECTED QUERY)
        $linked_parent_ids = getParentsForStudent($pdo, $student_id); // Using helper function

        if (empty($linked_parent_ids)) {
            echo "No parents linked to student $student_name (ID: $student_id).\n";
            continue; // Skip to next student
        }

        // Fetch parent details for sending emails
        $placeholders = implode(',', array_fill(0, count($linked_parent_ids), '?'));
        $stmt_parent_details = $pdo->prepare(
            "SELECT id, name, email FROM parents WHERE id IN ($placeholders)"
        );
        $stmt_parent_details->execute($linked_parent_ids);
        $linked_parents_details = $stmt_parent_details->fetchAll(PDO::FETCH_ASSOC);


        $missed_tasks_list_html = "<ul>";
        $missed_tasks_text_summary = ""; // For notification message
        foreach ($tasks as $task) {
            $missed_tasks_list_html .= "<li><strong>" . htmlspecialchars($task['subject']) . ":</strong> " . htmlspecialchars($task['task_description']) . " (Due: " . htmlspecialchars($task['due_date']) . ")</li>";
            $missed_tasks_text_summary .= "- " . $task['subject'] . ": " . $task['task_description'] . " (Due: " . $task['due_date'] . ")\n";
        }
        $missed_tasks_list_html .= "</ul>";

        foreach ($linked_parents_details as $parent) {
            $notification_message = "Your child, " . $student_name . ", missed the following study tasks due on " . $yesterday_date . ":\n" . $missed_tasks_text_summary;
            
            // NEW: Create notification in database
            createNotification($pdo, $parent['id'], $student_id, 'missed_study', $notification_message);

            $subject = "EduSense AI Alert: Your child, " . $student_name . ", missed study tasks!";
            $body = "
                <p>Dear " . htmlspecialchars($parent['name']) . ",</p>
                <p>This is an automated alert from EduSense AI regarding your child's study progress.</p>
                <p>We've noticed that <strong>" . htmlspecialchars($student_name) . "</strong> missed the following study tasks that were due on <strong>" . htmlspecialchars($yesterday_date) . "</strong>:</p>
                " . $missed_tasks_list_html . "
                <p>Please encourage " . htmlspecialchars($student_name) . " to catch up on their studies.</p>
                <p>You can view " . htmlspecialchars($student_name) . "'s full progress on your <a href='" . BASE_URL . "/parent_dashboard.php'>EduSense AI Parent Dashboard</a>.</p>
                <p>Thank you,</p>
                <p>The EduSense AI Team</p>
            ";

            sendEmail($parent['email'], $subject, $body);
        }
    }

    echo "Parent alerts processed successfully for $yesterday_date.\n";

} catch (PDOException $e) {
    error_log("Cron job database error: " . $e->getMessage());
    echo "An database error occurred: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    error_log("Cron job general error: " . $e->getMessage());
    echo "An unexpected error occurred: " . $e->getMessage() . "\n";
}

?>
