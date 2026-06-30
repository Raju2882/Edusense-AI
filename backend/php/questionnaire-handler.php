<?php
// backend/php/questionnaire-handler.php

require_once 'config.php';

// --- AUTHENTICATION & VALIDATION ---
// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    redirect(BASE_URL . '/login.php?error=unauthorized');
    exit();
}

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method Not Allowed");
}

// Check if all questions were answered
if (!isset($_POST['q1'], $_POST['q2'], $_POST['q3'], $_POST['q4'])) {
    redirect(BASE_URL . '/questionnaire.php?error=incomplete');
    exit();
}

// --- DATA PROCESSING ---
// Collect answers into a single string
$answers = $_POST['q1'] . $_POST['q2'] . $_POST['q3'] . $_POST['q4'];

// --- DETERMINE LEARNING STYLE FROM ANSWERS ---
$v_count = substr_count($answers, 'V');
$a_count = substr_count($answers, 'A');
$r_count = substr_count($answers, 'R');
$k_count = substr_count($answers, 'K');

$style_counts = [
    'Visual' => $v_count,
    'Auditory' => $a_count,
    'Reading/Writing' => $r_count,
    'Kinesthetic' => $k_count,
];

// Sort styles by count in descending order
arsort($style_counts);

$dominant_styles = [];
$max_count = 0;

foreach ($style_counts as $style => $count) {
    if ($count > $max_count) {
        $dominant_styles = [$style];
        $max_count = $count;
    } elseif ($count == $max_count && $count > 0) {
        $dominant_styles[] = $style;
    }
}

// Assign the learning style based on dominant counts
if (count($dominant_styles) == 1) {
    $learning_style = $dominant_styles[0];
} elseif (count($dominant_styles) > 1) {
    // If there's a tie, we can assign a 'Mixed' or 'Multimodal' style
    // For simplicity, let's just pick the first one if all are tied, or 'Mixed' if appropriate.
    // Given the questionnaire structure, a true tie is possible.
    // For now, if tied, we'll pick the first one in the sorted list.
    // Or, more robustly, we could mark as 'Multimodal' if such a style exists in learning_styles_map.
    $learning_style = 'Multimodal'; // Assuming 'Multimodal' exists or falls back to 'Pending'
    // If 'Multimodal' isn't in DB, the lookup will fail, and it will redirect to error.
    // Let's stick to the existing allowed styles for now and pick one if tied.
    $learning_style = $dominant_styles[0];
} else {
    $learning_style = 'Pending'; // No answers, or all counts are zero (shouldn't happen with 'required')
}

// --- DATABASE UPDATE ---
// Validate the result before updating the database
$allowed_styles = ['Visual', 'Auditory', 'Reading/Writing', 'Kinesthetic'];
// Add 'Multimodal' if it's a desired style to be able to be stored
// Or adjust logic to only pick one of the existing single styles in case of a tie.
// For now, let's ensure the selected style is one of the standard four.
if (!in_array($learning_style, $allowed_styles)) {
    // If the determined learning style is not in the allowed list (e.g., 'Multimodal' and it's not allowed)
    // we should ideally re-evaluate the assignment logic or ensure 'Multimodal' is a valid style.
    // For strictness, if it's not a single dominant style, we might just default to 'Pending'
    // or log an error.
    $learning_style = 'Pending'; // Fallback if derived style is unexpected
}

try {
    $pdo = getDBConnection();

    // Get the learning_style_id from learning_styles_map
    $stmt_get_id = $pdo->prepare("SELECT id FROM learning_styles_map WHERE name = ?");
    $stmt_get_id->execute([$learning_style]);
    $learning_style_id = $stmt_get_id->fetchColumn();

        if ($learning_style_id) {
            $stmt = $pdo->prepare("UPDATE students SET learning_style_id = ? WHERE id = ?");
            $stmt->execute([$learning_style_id, $_SESSION['user_id']]);

            // --- AWARD POINTS FOR COMPLETING QUESTIONNAIRE ---
            $points_earned = 50; // Points for completing the questionnaire
            $stmt_update_points = $pdo->prepare("UPDATE students SET points = points + ? WHERE id = ?");
            $stmt_update_points->execute([$points_earned, $_SESSION['user_id']]);

            // --- AWARD BADGES (To be implemented in a function) ---
            check_and_award_badges($pdo, $_SESSION['user_id']);
        } else {
            // Log or handle error if learning style ID is not found
            error_log("Learning style '" . $learning_style . "' not found in learning_styles_map. Student ID: " . $_SESSION['user_id']);
            redirect(BASE_URL . '/questionnaire.php?error=invalidstylename');
            exit();
        }
    } catch (PDOException $e) {
        error_log("Database error updating learning style: " . $e->getMessage());
        redirect(BASE_URL . '/questionnaire.php?error=dberror');
        exit();
    }


// --- REDIRECTION ---
// Redirect to the learning style report with a success message
redirect(BASE_URL . '/learning_style_report.php?success=style_updated');
exit();
?>
