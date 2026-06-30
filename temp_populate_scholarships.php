<?php
require_once 'backend/php/config.php';
header('Content-Type: text/plain');

echo "Attempting to populate 'scholarships' table with sample data...\n";
echo "--------------------------------------------------------\n";

$sample_scholarships = [
    [
        'scholarship_name' => 'National Merit Scholarship',
        'provider' => 'Government of India',
        'amount' => 'INR 75,000 per year',
        'deadline' => date('Y') . '-10-31',
        'description' => 'A prestigious scholarship for meritorious students pursuing higher education.',
        'eligibility_criteria' => 'Must be an Indian citizen, passed Class 12 with 85% or more.',
        'official_website_url' => 'https://scholarships.gov.in/',
        'is_active' => 1
    ],
    [
        'scholarship_name' => 'Digital India Scholarship for SC/ST',
        'provider' => 'Ministry of Electronics & IT',
        'amount' => 'Full Tuition Fee Waiver',
        'deadline' => date('Y') . '-11-15',
        'description' => 'A scholarship to promote technical education among SC/ST students.',
        'eligibility_criteria' => 'Belongs to SC/ST category, pursuing a degree in Computer Science or IT.',
        'official_website_url' => 'https://www.meity.gov.in/',
        'is_active' => 1
    ],
    [
        'scholarship_name' => 'Inspire Scholarship',
        'provider' => 'Department of Science & Technology',
        'amount' => 'INR 80,000 per annum',
        'deadline' => date('Y') . '-12-31',
        'description' => 'Scholarship for Higher Education (SHE) to attract talent to the study of science.',
        'eligibility_criteria' => 'Top 1% in Class 12 board exams, pursuing Natural/Basic Sciences.',
        'official_website_url' => 'https://www.online-inspire.gov.in/',
        'is_active' => 0 // Example of an inactive one
    ]
];

try {
    $pdo = getDBConnection();

    // Ensure the table exists before trying to insert data
    $create_table_sql = "
    CREATE TABLE IF NOT EXISTS `scholarships` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `scholarship_name` VARCHAR(255) NOT NULL,
        `provider` VARCHAR(255) NULL,
        `amount` VARCHAR(100) NULL,
        `deadline` DATE NULL,
        `description` TEXT NULL,
        `eligibility_criteria` TEXT NULL,
        `official_website_url` VARCHAR(255) NULL,
        `is_active` BOOLEAN DEFAULT TRUE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );";
    $pdo->exec($create_table_sql);
    echo "SUCCESS: 'scholarships' table checked/created.\n";
    echo "--------------------------------------------------------\n";

    $stmt_check = $pdo->prepare("SELECT id FROM scholarships WHERE scholarship_name = ?");
    $stmt_insert = $pdo->prepare(
        "INSERT INTO scholarships (scholarship_name, provider, amount, deadline, description, eligibility_criteria, official_website_url, is_active) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $added_count = 0;
    foreach ($sample_scholarships as $scholarship) {
        $stmt_check->execute([$scholarship['scholarship_name']]);
        if ($stmt_check->fetch()) {
            echo "Skipping '{$scholarship['scholarship_name']}' - already exists.\n";
        } else {
            $stmt_insert->execute(array_values($scholarship));
            echo "SUCCESS: Added '{$scholarship['scholarship_name']}'.\n";
            $added_count++;
        }
    }

    echo "--------------------------------------------------------\n";
    echo "Successfully added $added_count new sample scholarship(s).\n";
    echo "You can now visit the 'Manage Scholarships' page in the admin dashboard to see the data.\n";
    echo "You can safely delete this file (temp_populate_scholarships.php) now.\n";

} catch (PDOException $e) {
    echo "ERROR: Database error: " . $e->getMessage() . "\n";
}
?>