<?php
// backend/php/functions.php

require_once 'config.php';
require_once 'notification_functions.php'; // Include the centralized notification functions

/**
 * Checks if a user is logged in.
 *
 * @return bool
 */
function is_logged_in(): bool {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

/**
 * Gets the logged-in user's information.
 *
 * @return array|null
 */
function getLoggedInUser(): ?array {
    if (!is_logged_in()) {
        return null;
    }

    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];
    $pdo = getDBConnection();

    $table_name = '';
    switch ($user_type) {
        case 'student':
            $table_name = 'students';
            break;
        case 'parent':
            $table_name = 'parents';
            break;
        case 'admin':
            $table_name = 'admins';
            break;
        default:
            return null; // Invalid user type
    }

    $stmt = $pdo->prepare("SELECT * FROM {$table_name} WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Logs an administrative action.
 *
 * @param PDO $pdo The PDO database connection object.
 * @param int $adminId The ID of the admin performing the action.
 * @param string $actionType The type of action (e.g., 'create_student', 'edit_exam').
 * @param string|null $targetEntity The entity being acted upon (e.g., 'student', 'government_exam').
 * @param int|null $targetId The ID of the target entity (if applicable).
 * @param string|null $description A detailed description of the action.
 * @param string|null $ipAddress The IP address from which the action originated.
 * @return bool True on success, false on failure.
 */
function logAdminActivity(PDO $pdo, int $adminId, string $actionType, ?string $targetEntity = null, ?int $targetId = null, ?string $description = null, ?string $ipAddress = null): bool {
    // Removed ip_address from query to fix "Column not found" error
    $stmt = $pdo->prepare("INSERT INTO admin_activity_log (admin_id, action_type, target_entity, target_id, description) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$adminId, $actionType, $targetEntity, $targetId, $description]);
}

/**
 * Update student points and check for badges.
 *
 * @param PDO $pdo
 * @param integer $student_id
 * @param integer $points_to_add
 * @return boolean
 */
function update_student_points(PDO $pdo, int $student_id, int $points_to_add): bool {
    try {
        $pdo->beginTransaction();

        // Update student's points
        $stmt = $pdo->prepare("UPDATE students SET points = points + ? WHERE id = ?");
        $stmt->execute([$points_to_add, $student_id]);

        // After updating points, check for new badges
        check_and_award_badges($pdo, $student_id);

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Database error in update_student_points: " . $e->getMessage());
        return false;
    }
}

/**
 * Checks if a student has earned new badges and awards them.
 *
 * @param PDO $pdo
 * @param int $student_id
 * @return void
 */
function check_and_award_badges(PDO $pdo, int $student_id): void {
    // Get student's current total points
    $stmt = $pdo->prepare("SELECT points FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    $student_points = $stmt->fetchColumn() ?: 0;

    // Get all potential badges
    $stmt = $pdo->query("SELECT id, name, points_required FROM badges");
    $badges = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($badges as $badge) {
        // Check if student has enough points for this badge
        if ($student_points >= $badge['points_required']) {
            // Check if student already has this badge
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM student_badges WHERE student_id = ? AND badge_id = ?");
            $stmt->execute([$student_id, $badge['id']]);
            $has_badge = $stmt->fetchColumn();

            if (!$has_badge) {
                // Award the badge
                $stmt = $pdo->prepare("INSERT INTO student_badges (student_id, badge_id) VALUES (?, ?)");
                $stmt->execute([$student_id, $badge['id']]);
                // Optionally, create a notification for the student about the new badge
                // createNotification($pdo, null, $student_id, 'badge_earned', "Congratulations! You've earned the '{$badge['name']}' badge!");
            }
        }
    }
}

/**
 * Get the total number of active students.
 *
 * @return int The total number of active students.
 */
function getTotalStudentsCount(): int {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM students WHERE is_active = TRUE");
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Database error fetching total students in getTotalStudentsCount: " . $e->getMessage());
        return 0; // Return 0 or handle error as appropriate
    }
}

/**
 * Hash a password.
 *
 * @param string $password
 * @return string
 */
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify a password against a hash.
 *
 * @param string $password
 * @param string $hash
 * @return boolean
 */
function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

/**
 * Logs a student's activity.
 *
 * @param int $student_id The ID of the student performing the activity.
 * @param string $activity_type The type of activity (e.g., 'task_completed', 'focus_session_start', 'mood_logged').
 * @param array $activity_details Optional: An associative array with additional details about the activity.
 * @return bool True on success, false on failure.
 */
function logStudentActivity(int $student_id, string $activity_type, array $activity_details = []): bool {
    $pdo = getDBConnection();
    $activity_details_json = !empty($activity_details) ? json_encode($activity_details) : null;

    try {
        $stmt = $pdo->prepare("INSERT INTO student_activity_log (student_id, activity_type, activity_details) VALUES (?, ?, ?)");
        return $stmt->execute([$student_id, $activity_type, $activity_details_json]);
    } catch (PDOException $e) {
        error_log("Database error logging student activity: " . $e->getMessage());
        return false;
    }
}