<?php 

// config.php

// --- DATABASE CONFIGURATION ---
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', ''); // Default for XAMPP/WAMP is empty
define('DB_NAME', 'edusense_ai');

// --- SITE CONFIGURATION ---
define('BASE_URL', 'http://localhost/edusynch'); // Change 'edusynch' to your project folder name if different
define('BASE_PATH', dirname(dirname(__DIR__))); // Define the absolute path to the project root

// --- APPLICATION SPECIFIC CONSTANTS ---
define('POINTS_FOR_SESSION', 10); // Points awarded for completing a focus session


// --- PHP SESSIONS ---
// Start session management
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Establishes a connection to the database using PDO.
 *
 * @return PDO A PDO object connected to the database.
 * @throws PDOException If the connection fails.
 */
function getDBConnection() {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch associative arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Use genuine prepared statements
    ];

    try {
        $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
        return $pdo;
    } catch (PDOException $e) {
        // In a real application, you would log this error and show a generic error page.
        // For this project, we'll just display the error.
        throw new PDOException($e->getMessage(), (int)$e->getCode());
    }
}

// Establish the database connection globally
try {
    $pdo = getDBConnection();
} catch (PDOException $e) {
    // Log the error and display a user-friendly message
    error_log("Database connection failed: " . $e->getMessage());
    die("A database error occurred. Please try again later or contact support.");
}

/**
 * A simple utility for redirecting the user to another page.
 *
 * @param string $url The URL to redirect to.
 */
function redirect($url) {
    header('Location: ' . $url);
    exit();
}

