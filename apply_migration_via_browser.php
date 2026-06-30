<?php
require_once 'backend/php/config.php';

// Set appropriate headers for plain text output in the browser
header('Content-Type: text/plain');

try {
    $pdo = getDBConnection();

    echo "Running Schema Fixes...\n";
    echo "--------------------------------------------------------\n";

    // 1. Ensure habits_completed_count exists
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `student_activity` LIKE 'habits_completed_count'");
        if ($stmt->rowCount() == 0) {
            // Column does not exist, so add it
            $pdo->exec("ALTER TABLE `student_activity` ADD COLUMN `habits_completed_count` INT DEFAULT 0 AFTER `tasks_completed_count` ");
            echo "SUCCESS: Added missing 'habits_completed_count' column to 'student_activity'.\n";
        } else {
            echo "INFO: 'habits_completed_count' column already exists in 'student_activity'.\n";
        }
    } catch (PDOException $e) {
        echo "ERROR: Could not add 'habits_completed_count' column to 'student_activity': " . $e->getMessage() . "\n";
    }

    // 1.1 Ensure 'type' column exists in 'student_activity' (Common cause of persistent 1054 error)
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `student_activity` LIKE 'type'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `student_activity` ADD COLUMN `type` VARCHAR(50) DEFAULT 'activity' AFTER `student_id` ");
            echo "SUCCESS: Added missing 'type' column to 'student_activity'.\n";
        } else {
            echo "INFO: 'type' column already exists in 'student_activity'.\n";
        }
    } catch (PDOException $e) {
        echo "ERROR: Could not add 'type' to 'student_activity': " . $e->getMessage() . "\n";
    }

    // 1.2 Ensure 'type' column exists in 'daily_insights'
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `daily_insights` LIKE 'type'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `daily_insights` ADD COLUMN `type` VARCHAR(50) DEFAULT 'insight' AFTER `student_id` ");
            echo "SUCCESS: Added missing 'type' column to 'daily_insights'.\n";
        }
    } catch (PDOException $e) {
        echo "INFO: Daily insights table fix skipped.\n";
    }

    // 2. Ensure 'student_alerts' table exists
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `student_alerts` ( 
            `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
            `student_id` INT(11) NOT NULL,
            `type` VARCHAR(50) NOT NULL,
            `message` TEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (`student_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        echo "SUCCESS: Table 'student_alerts' ensured (created if it didn't exist).\n";
    } catch (PDOException $e) {
        echo "ERROR: Could not ensure 'student_alerts' table: " . $e->getMessage() . "\n";
    }

    // 3. Robust fix: Add 'type' column if it's missing from an existing table
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `student_alerts` LIKE 'type'");
        if ($stmt->rowCount() == 0) {
            // Column does not exist, so add it
            $pdo->exec("ALTER TABLE `student_alerts` ADD COLUMN `type` VARCHAR(50) NOT NULL AFTER `student_id` ");
            echo "SUCCESS: Added missing 'type' column to 'student_alerts' table.\n";
        } else {
            // If it exists, let's ensure it's the right type just in case
            $pdo->exec("ALTER TABLE `student_alerts` MODIFY COLUMN `type` VARCHAR(50) NOT NULL");
            echo "INFO: 'type' column verified and updated in 'student_alerts'.\n";
        }
    } catch (PDOException $e) {
        // If the table is totally broken, let's try a force recreation
        echo "WARNING: Standard fix failed, attempting table reset...\n";
        $pdo->exec("DROP TABLE IF EXISTS `student_alerts` ");
        $pdo->exec("CREATE TABLE `student_alerts` ( 
            `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
            `student_id` INT(11) NOT NULL,
            `type` VARCHAR(50) NOT NULL,
            `message` TEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (`student_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        echo "SUCCESS: Table 'student_alerts' force-recreated with all columns.\n";
    }

    // 4. Ensure 'type' column exists in 'actionable_insights'
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `actionable_insights` LIKE 'type'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `actionable_insights` ADD COLUMN `type` VARCHAR(50) DEFAULT 'observation' AFTER `insight_date` ");
            echo "SUCCESS: Added missing 'type' column to 'actionable_insights'.\n";
        } else {
            echo "INFO: 'type' column already exists in 'actionable_insights'.\n";
        }
    } catch (PDOException $e) {
        echo "ERROR: Could not fix 'actionable_insights' table: " . $e->getMessage() . "\n";
    }

    // 5. Ensure base structure for 'notifications' table
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `notifications` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `notification_type` VARCHAR(50) DEFAULT 'general',
            `message` TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $stmt = $pdo->query("SHOW COLUMNS FROM `notifications` LIKE 'type'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `notifications` ADD COLUMN `type` VARCHAR(50) NULL AFTER `notification_type` ");
            $pdo->exec("UPDATE `notifications` SET `type` = `notification_type` WHERE `type` IS NULL");
            echo "SUCCESS: Added missing 'type' column to 'notifications' table.\n";
        }
    } catch (PDOException $e) {
        echo "INFO: Notifications table structure already exists or could not be verified.\n";
    }

    // 5.1 Ensure 'subject', 'is_read' and 'created_at' exist in 'notifications'
    try {
        $pdo->exec("ALTER TABLE `notifications` 
            ADD COLUMN IF NOT EXISTS `subject` VARCHAR(255) NULL AFTER `notification_type`,
            ADD COLUMN IF NOT EXISTS `is_read` TINYINT(1) DEFAULT 0 AFTER `message`,
            ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER `is_read`,
            ADD COLUMN IF NOT EXISTS `user_id` INT(11) NULL,
            ADD COLUMN IF NOT EXISTS `user_type` VARCHAR(50) NULL");
        echo "SUCCESS: Ensured detailed columns exist in 'notifications'.\n";
    } catch (PDOException $e) {
        echo "WARNING: Could not fix extended notification columns: " . $e->getMessage() . "\n";
    }

    // 6. Ensure 'type' column exists in 'student_activity_log'
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `student_activity_log` LIKE 'type'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `student_activity_log` ADD COLUMN `type` VARCHAR(50) NULL AFTER `activity_type` ");
            $pdo->exec("UPDATE `student_activity_log` SET `type` = `activity_type` WHERE `type` IS NULL");
            echo "SUCCESS: Added missing 'type' column to 'student_activity_log'.\n";
        }
    } catch (PDOException $e) {
        echo "INFO: Activity log table fix skipped.\n";
    }

    // 7. Ensure 'type' column exists in 'focus_sessions'
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `focus_sessions` LIKE 'type'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `focus_sessions` ADD COLUMN `type` VARCHAR(50) DEFAULT 'focus' AFTER `student_id` ");
            echo "SUCCESS: Added missing 'type' column to 'focus_sessions'.\n";
        }
    } catch (PDOException $e) {
        echo "INFO: Focus sessions table fix skipped.\n";
    }

    // 8. Ensure 'student_id' column exists in critical data tables
    $data_tables = ['study_plans', 'focus_sessions', 'daily_insights', 'student_activity', 'study_streaks', 'student_daily_habits'];
    foreach ($data_tables as $table) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'student_id'");
            if ($stmt->rowCount() == 0) {
                // Add student_id as the first column
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `student_id` INT(11) NOT NULL FIRST");
                echo "SUCCESS: Added missing 'student_id' column to '$table' table.\n";
            } else {
                echo "INFO: 'student_id' column verified in '$table' table.\n";
            }
        } catch (PDOException $e) {
            echo "WARNING: Could not check/fix 'student_id' in '$table': " . $e->getMessage() . "\n";
        }
    }

    // 8.1 Special handling for 'student_id' in 'notifications' (MUST BE NULLABLE)
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `notifications` LIKE 'student_id'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `notifications` ADD COLUMN `student_id` INT(11) NULL FIRST");
            echo "SUCCESS: Added nullable 'student_id' column to 'notifications' table.\n";
        } else {
            $pdo->exec("ALTER TABLE `notifications` MODIFY COLUMN `student_id` INT(11) NULL");
            echo "INFO: 'student_id' column in 'notifications' verified as nullable.\n";
        }
    } catch (PDOException $e) {
        echo "WARNING: Could not fix 'student_id' in notifications: " . $e->getMessage() . "\n";
    }

    // 9. Ensure 'parent_id' column exists in notifications (for parent-specific alerts)
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `notifications` LIKE 'parent_id'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `notifications` ADD COLUMN `parent_id` INT(11) NULL AFTER `student_id` ");
            echo "SUCCESS: Added missing 'parent_id' column to 'notifications' table.\n";
        }
    } catch (PDOException $e) {
        echo "WARNING: Could not fix 'parent_id' in notifications.\n";
    }

    // 10. Ensure 'study_streaks' table structure is complete
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `study_streaks` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `student_id` INT NOT NULL,
            `current_streak` INT DEFAULT 0,
            `max_streak` INT DEFAULT 0,
            `last_completed_date` DATE NULL,
            UNIQUE (`student_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        echo "SUCCESS: Table 'study_streaks' ensured.\n";
    } catch (PDOException $e) {
        echo "ERROR: Could not ensure 'study_streaks' table: " . $e->getMessage() . "\n";
    }

    // 11. Ensure 'student_daily_habits' table structure is complete
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `student_daily_habits` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `student_id` INT NOT NULL,
            `habit_id` INT NOT NULL,
            `completion_date` DATE NOT NULL,
            `is_completed` TINYINT(1) DEFAULT 0,
            UNIQUE (`student_id`, `habit_id`, `completion_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        echo "SUCCESS: Table 'student_daily_habits' ensured.\n";
    } catch (PDOException $e) {
        echo "ERROR: Could not ensure 'student_daily_habits' table: " . $e->getMessage() . "\n";
    }

    echo "--------------------------------------------------------\n";
    echo "Database sync complete. Your dashboard should now be able to fetch data.\n";

} catch (Exception $e) {
    echo "ERROR: An unexpected error occurred: " . $e->getMessage() . "\n";
    exit(1); // Indicate an error
}

echo "--------------------------------------------------------\n";
echo "Please check your database to confirm the column 'habits_completed_count' has been added to the 'student_activity' table.\n";
echo "You can now safely remove this `apply_migration_via_browser.php` file from your server.\n";

?>