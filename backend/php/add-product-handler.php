<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Only allow POST requests
    header('Location: ../../add_product.php');
    exit();
}

// 1. Sanitize and retrieve form data
$code = trim($_POST['code'] ?? '');
$date_of_manufacture = trim($_POST['date_of_manufacture'] ?? '');
$quantity = trim($_POST['quantity'] ?? '');

// 2. Validate input
if (empty($code) || empty($date_of_manufacture) || empty($quantity)) {
    header('Location: ../../add_product.php?error=emptyfields');
    exit();
}

if (!ctype_alnum($code)) { // Basic alphanumeric check
    header('Location: ../../add_product.php?error=invalidcode');
    exit();
}

if (!filter_var($quantity, FILTER_VALIDATE_INT) || $quantity <= 0) {
    header('Location: ../../add_product.php?error=invalidquantity');
    exit();
}

$today = date('Y-m-d');
if ($date_of_manufacture > $today) {
    header('Location: ../../add_product.php?error=invaliddate');
    exit();
}

try {
    $pdo = getDBConnection();

    // 3. Check for duplicate product code
    $stmt = $pdo->prepare("SELECT id FROM products WHERE code = ?");
    $stmt->execute([$code]);
    if ($stmt->fetch()) {
        header('Location: ../../add_product.php?error=duplicatecode');
        exit();
    }

    // 4. Insert into database
    $sql = "INSERT INTO products (code, date_of_manufacture, quantity) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$code, $date_of_manufacture, $quantity])) {
        // Success
        header('Location: ../../add_product.php?success=added');
        exit();
    } else {
        // Database execution error
        header('Location: ../../add_product.php?error=dberror');
        exit();
    }
} catch (PDOException $e) {
    // Catch any database connection errors
    error_log("Add Product Error: " . $e->getMessage());
    header('Location: ../../add_product.php?error=dberror');
    exit();
}
