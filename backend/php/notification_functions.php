<?php
// backend/php/notification_functions.php

function createNotification($pdo, $parent_id, $student_id, $type, $message, $subject = null) {
    try {
        // Determine polymorphic fields for different fetchers
        $user_id = $parent_id ?? $student_id;
        $user_type = ($parent_id !== null) ? 'parent' : 'student';

        $stmt = $pdo->prepare(
            "INSERT INTO notifications (parent_id, student_id, user_id, user_type, type, notification_type, subject, message, is_read, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, CURRENT_TIMESTAMP)"
        );
        $stmt->execute([$parent_id, $student_id, $user_id, $user_type, $type, $type, $subject, $message]);
    } catch (PDOException $e) {
        error_log("Failed to create notification: " . $e->getMessage());
    }
}

function getStudentName($pdo, $student_id) {
    try {
        $stmt = $pdo->prepare("SELECT name FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        return $stmt->fetchColumn() ?: 'Your Child';
    } catch (PDOException $e) {
        error_log("Failed to get student name: " . $e->getMessage());
        return 'Your Child';
    }
}

function getParentsForStudent($pdo, $student_id) {
    try {
        $stmt = $pdo->prepare(
            "SELECT p.id FROM parents p 
             JOIN parent_student_link psl ON p.id = psl.parent_id 
             WHERE psl.student_id = ? AND p.is_approved = 1 AND psl.status = 'linked'"
        );
        $stmt->execute([$student_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Failed to get parents for student: " . $e->getMessage());
        return [];
    }
}

function getTasksDueCount($pdo, $student_id, $date) {
    try {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM study_plans WHERE student_id = ? AND due_date = ?"
        );
        $stmt->execute([$student_id, $date]);
        return $stmt->fetchColumn() ?: 0;
    } catch (PDOException $e) {
        error_log("Failed to get tasks due count: " . $e->getMessage());
        return 0;
    }
}