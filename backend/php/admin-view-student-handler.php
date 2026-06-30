<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'admin_auth_middleware.php'; // Ensure admin is logged in

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unexpected error occurred.'];
$pdo = null; // Initialize PDO to null

try {
    $pdo = getDBConnection();

    if (isset($_GET['action']) && $_GET['action'] === 'fetch_student_data' && isset($_GET['student_id'])) {
        $student_id = (int)$_GET['student_id'];

        if ($student_id <= 0) {
            $response['message'] = 'Invalid student ID.';
            // Do not exit here, let the finally block handle json_encode
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Fetch General Student Information
                $stmt_student = $pdo->prepare("
                    SELECT 
                        s.id, 
                        s.name, 
                        s.email, 
                        s.created_at AS registration_date,
                        s.is_active,
                        p.email AS parent_email
                    FROM 
                        students s
                    LEFT JOIN 
                        parent_student_link psl ON s.id = psl.student_id
                    LEFT JOIN 
                        parents p ON psl.parent_id = p.id
                    WHERE 
                        s.id = ? 
                ");
                $stmt_student->execute([$student_id]);
                $student_info = $stmt_student->fetch(PDO::FETCH_ASSOC);

                if (!$student_info) {
                    $response['message'] = 'Student not found.';
                    // Do not exit here
                } else {
                    // 2. Fetch Study Plans
                    $stmt_study_plans = $pdo->prepare("
                        SELECT 
                            id, 
                            exam_name AS plan_title, 
                            created_at AS start_date, 
                            exam_date AS end_date, 
                            status, 
                            completion_date
                        FROM 
                            study_plans 
                        WHERE 
                            student_id = ? 
                        ORDER BY 
                            created_at DESC
                    ");
                    $stmt_study_plans->execute([$student_id]);
                    $study_plans = $stmt_study_plans->fetchAll(PDO::FETCH_ASSOC);

                    // 3. Fetch Focus Sessions
                    $stmt_focus_sessions = $pdo->prepare("
                                    SELECT 
                                        id, 
                                        DATE(start_time) AS session_date, 
                                        duration_minutes, 
                                        distractions_logged AS distractions_count
                                    FROM 
                                        focus_sessions 
                                    WHERE 
                                        student_id = ? 
                                    ORDER BY 
                                        session_date DESC
                        
                    ");
                    $stmt_focus_sessions->execute([$student_id]);
                    $focus_sessions = $stmt_focus_sessions->fetchAll(PDO::FETCH_ASSOC);

                    // 4. Fetch Daily Insights
                    $stmt_daily_insights = $pdo->prepare("
                                    SELECT 
                                        id, 
                                        insight_date, 
                                        focus_score,
                                        distraction_score,
                                        total_study_minutes,
                                        tasks_completed,
                                        tasks_missed
                                    FROM 
                                        daily_insights 
                                    WHERE 
                                        student_id = ? 
                                    ORDER BY 
                                        insight_date DESC
                        
                    ");
                    $stmt_daily_insights->execute([$student_id]);
                    $daily_insights = $stmt_daily_insights->fetchAll(PDO::FETCH_ASSOC);
                    
                    $pdo->commit();

                    $response = [
                        'success' => true,
                        'student_info' => $student_info,
                        'study_plans' => $study_plans,
                        'focus_sessions' => $focus_sessions,
                        'daily_insights' => $daily_insights
                    ];
                }
            } catch (PDOException $e) {
                if ($pdo && $pdo->inTransaction()) { // Check if $pdo is not null and transaction is active
                    $pdo->rollBack();
                }
                $response['message'] = 'Database error: ' . $e->getMessage();
                error_log("Admin View Student Handler PDO Error: " . $e->getMessage());
                // logAdminActivity is commented out as $pdo might be null or connection might be bad here
            }
        }
    } else {
        $response['message'] = 'Missing action or student ID.';
    }
} catch (Throwable $e) {
    // Catch any other unexpected PHP errors
    $response['message'] = 'Server error: ' . $e->getMessage();
    error_log("Admin View Student Handler General Error: " . $e->getMessage());
} finally {
    // Ensure a JSON response is always sent
    echo json_encode($response);
}