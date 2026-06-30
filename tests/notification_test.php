<?php
// tests/notification_test.php

require_once '../backend/php/config.php';
require_once '../backend/php/functions.php';
require_once '../backend/php/notification_functions.php';

echo "Running Notification Creation Test...\n";

function run_notification_test() {
    $pdo = getDBConnection();
    
    $test_student_email = 'test.student.' . uniqid() . '@example.com';
    $test_parent_email = 'test.parent.' . uniqid() . '@example.com';
    $student_id = null;
    $parent_id = null;
    $link_id = null;
    $notification_id = null;

    try {
        // 1. Create test student
        $stmt = $pdo->prepare("INSERT INTO students (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['Test Student', $test_student_email, password_hash('password', PASSWORD_DEFAULT)]);
        $student_id = $pdo->lastInsertId();
        if(!$student_id) throw new Exception("Failed to create test student.");
        echo "  - Test student created (ID: $student_id).\n";

        // 2. Create test parent
        $stmt = $pdo->prepare("INSERT INTO parents (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['Test Parent', $test_parent_email, password_hash('password', PASSWORD_DEFAULT)]);
        $parent_id = $pdo->lastInsertId();
        if(!$parent_id) throw new Exception("Failed to create test parent.");
        echo "  - Test parent created (ID: $parent_id).\n";

        // 3. Link parent and student
        $stmt = $pdo->prepare("INSERT INTO parent_student_link (parent_id, student_id, relationship, is_approved) VALUES (?, ?, ?, 1)");
        $stmt->execute([$parent_id, $student_id, 'Parent']);
        $link_id = $pdo->lastInsertId();
        if(!$link_id) throw new Exception("Failed to link parent and student.");
        echo "  - Parent and student linked.\n";

        // 4. Call createNotification function
        $test_type = 'test_notification';
        $test_message = 'This is a test notification.';
        createNotification($pdo, $parent_id, $student_id, $test_type, $test_message);
        echo "  - createNotification function called.\n";

        // 5. Verify notification exists
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE parent_id = ? AND student_id = ? AND type = ?");
        $stmt->execute([$parent_id, $student_id, $test_type]);
        $notification = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$notification) {
            throw new Exception("Failed to fetch the test notification.");
        }
        $notification_id = $notification['id'];
        echo "  - Fetch successful.\n";

        if ($notification['message'] !== $test_message) {
            throw new Exception("Fetched notification message does not match test message.");
        }
        echo "  - Data verification successful.\n";

        echo "Test Passed!\n";

    } catch (Exception $e) {
        echo "Test Failed: " . $e->getMessage() . "\n";
    } finally {
        // 6. Clean up
        if ($pdo) {
            if ($notification_id) {
                $pdo->prepare("DELETE FROM notifications WHERE id = ?")->execute([$notification_id]);
            }
            if ($link_id) {
                $pdo->prepare("DELETE FROM parent_student_link WHERE id = ?")->execute([$link_id]);
            }
            if ($parent_id) {
                $pdo->prepare("DELETE FROM parents WHERE id = ?")->execute([$parent_id]);
            }
            if ($student_id) {
                $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$student_id]);
            }
            echo "  - Cleanup successful.\n";
        }
    }
}

run_notification_test();
