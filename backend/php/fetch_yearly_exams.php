<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once 'config.php';

$response = ['success' => false, 'exams' => [], 'message' => ''];

try {
    // Debug: Log GET parameters
    error_log('fetch_yearly_exams.php received GET: ' . print_r($_GET, true));

    // Get the year from the GET request, default to current year if not set
    $year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

    // Debug: Verify PDO connection
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new Exception("PDO connection not established in config.php");
    }

    // Prepare a statement to fetch government exams for the given year
    // We'll consider both exam_date and registration_deadline for yearly relevance
    $sql = "
        SELECT
            id,
            name,
            description,
            registration_deadline,
            exam_date,
            url
        FROM
            government_exams
        WHERE
            YEAR(exam_date) = :year OR YEAR(registration_deadline) = :year
        ORDER BY
            exam_date ASC, registration_deadline ASC
    ";
    
    // Debug: Log the SQL query and parameters
    error_log('Executing SQL: ' . $sql . ' with year=' . $year);

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':year', $year, PDO::PARAM_INT);
    $stmt->execute();
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Debug: Log fetched exams count
    error_log('Found ' . count($exams) . ' exams for year ' . $year);

    // Process description to extract "Conducting Body" and "Eligibility Criteria"
    // This is a simple example; in a real app, these might be separate columns.
    foreach ($exams as &
$exam) {
        $exam['conducting_body'] = 'Not Specified'; // Placeholder
        $exam['eligibility_criteria'] = 'Not Specified'; // Placeholder

        // Attempt to extract from description
        if (!empty($exam['description'])) {
            // Very basic extraction examples - ideally, description would be structured or these would be separate fields
            if (preg_match('/Conducting Body:\s*(.*?)(?:\n|$)/i', $exam['description'], $matches)) {
                $exam['conducting_body'] = trim($matches[1]);
            }
            if (preg_match('/Eligibility Criteria:\s*(.*?)(?:\n|$)/i', $exam['description'], $matches)) {
                $exam['eligibility_criteria'] = trim($matches[1]);
            }
        }
        // Format dates for display
        $exam['application_last_date_formatted'] = $exam['registration_deadline'] ? date('M d, Y', strtotime($exam['registration_deadline'])) : 'N/A';
        $exam['exam_date_formatted'] = $exam['exam_date'] ? date('M d, Y', strtotime($exam['exam_date'])) : 'N/A';

        // Remove raw description to clean up output if it contains sensitive info or is too long
        // If 'description' is meant for display, keep it. For now, we're extracting.
        // unset($exam['description']);
    }

    $response['success'] = true;
    $response['exams'] = $exams;

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage() . ' (Code: ' . $e->getCode() . ')';
    error_log('Fetch Yearly Exams PDO Error: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = 'General error: ' . $e->getMessage();
    error_log('Fetch Yearly Exams General Error: ' . $e->getMessage());
}

echo json_encode($response);
?>
