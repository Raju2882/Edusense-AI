<?php

// Simple password hashing script for admin setup.
// Usage:
// 1. Set the $plainPassword variable to your desired new password.
// 2. Run this script from the command line: `php generate_admin_hash.php`
// 3. Copy the resulting hash.
// 4. Update the `password` field in the `admins` table in your database with this new hash.

// --- CONFIGURATION ---
$plainPassword = 'admin@#123'; // <-- CHANGE THIS

// --- HASHING ---
// Use PHP's built-in password hashing function.
// PASSWORD_BCRYPT is the algorithm used. It's a strong and widely-used default.
// The `cost` parameter determines how much processing power is used. 12 is a good balance.
$options = [
    'cost' => 12,
];
$hashedPassword = password_hash($plainPassword, PASSWORD_BCRYPT, $options);

// --- OUTPUT ---
if ($hashedPassword === false) {
    echo "Error: Password hashing failed. Please check your PHP installation and configuration.\n";
} else {
    echo "Password hashing successful!\n\n";
    echo "Plain Password: " . htmlspecialchars($plainPassword) . "\n";
    echo "Hashed Password: " . $hashedPassword . "\n\n";
    echo "Next steps:\n";
    echo "1. Copy the Hashed Password.\n";
    echo "2. Open your database management tool (like phpMyAdmin).\n";
    echo "3. Go to the `admins` table in the `edusense_ai` database.\n";
    echo "4. Find the admin user you want to update.\n";
    echo "5. Replace the value in the `password` column with the new hash.\n";
}

?>
