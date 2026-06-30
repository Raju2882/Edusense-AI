<?php
// tests/add_product_test.php

require_once '../backend/php/config.php';

echo "Running Add Product Test...\n";

function run_test() {
    $pdo = getDBConnection();
    
    // 1. Test Data
    $test_code = 'TESTPROD123';
    $test_date = '2023-01-01';
    $test_quantity = 100;

    try {
        // 2. Clean up before test - just in case
        $pdo->prepare("DELETE FROM products WHERE code = ?")->execute([$test_code]);

        // 3. Simulate Insertion (similar logic to the handler)
        $stmt = $pdo->prepare("INSERT INTO products (code, date_of_manufacture, quantity) VALUES (?, ?, ?)");
        $success = $stmt->execute([$test_code, $test_date, $test_quantity]);

        if (!$success) {
            throw new Exception("Failed to insert the test product.");
        }
        echo "  - Insertion successful.\n";

        // 4. Fetch and Verify
        $stmt = $pdo->prepare("SELECT * FROM products WHERE code = ?");
        $stmt->execute([$test_code]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("Failed to fetch the test product.");
        }
        echo "  - Fetch successful.\n";

        if ($product['date_of_manufacture'] !== $test_date || $product['quantity'] != $test_quantity) {
            throw new Exception("Fetched data does not match test data.");
        }
        echo "  - Data verification successful.\n";

        echo "Test Passed!\n";

    } catch (Exception $e) {
        echo "Test Failed: " . $e->getMessage() . "\n";
    } finally {
        // 5. Clean up after test
        if (isset($pdo)) {
            $pdo->prepare("DELETE FROM products WHERE code = ?")->execute([$test_code]);
            echo "  - Cleanup successful.\n";
        }
    }
}

run_test();

