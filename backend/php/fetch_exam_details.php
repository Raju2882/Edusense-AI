<?php
header('Content-Type: application/json');
require_once 'config.php'; // Include your database configuration

$response = ['success' => false, 'message' => ''];

if (isset($_GET['examType'])) {
    $examType = htmlspecialchars($_GET['examType']);

    // In a real application, this data would be fetched from a database based on $examType.
    // For demonstration, we'll use a hardcoded array.
    $examData = [
        'UPSC' => [
            'examName' => 'UPSC Civil Services Examination (CSE)',
            'eligibility' => 'Bachelor\'s degree from a recognized university. Age limit: 21-32 years (Relaxations for reserved categories).',
            'schedule' => [
                ['year' => 2024, 'dates' => 'Prelims: June, Mains: September-October'],
                ['year' => 2025, 'dates' => 'Prelims: June, Mains: September-October']
            ],
            'salaryRange' => 'INR 56,100 - 2,50,000 (starting to cabinet secretary level, plus allowances)',
            'successRatio' => 'Approx. 0.1% - 0.2% (based on final selection vs. total applicants)',
            'failureRatio' => 'Approx. 99.8% - 99.9%',
            'requiredSubjects' => ['General Studies I & II (Prelims)', 'Essay', 'General Studies I, II, III, IV (Mains)', 'Optional Subjects', 'Language Papers'],
            'recommendedResources' => [
                ['name' => 'The Hindu', 'link' => 'https://www.thehindu.com/', 'type' => 'News'],
                ['name' => 'Indian Express', 'link' => 'https://indianexpress.com/', 'type' => 'News'],
                ['name' => 'BYJU\'S IAS', 'link' => 'https://byjus.com/free-ias-prep/', 'type' => 'Website'],
                ['name' => 'Unacademy UPSC CSE', 'link' => 'https://unacademy.com/goal/upsc-cse-gs/EZGOX', 'type' => 'Website'],
                ['name' => 'ChatGPT / Gemini', 'link' => '#', 'type' => 'AI Tool (for concept clarity, current affairs summary)']
            ],
            'coachingRecommendations' => ['Vajiram & Ravi', 'Insight IAS', 'Vision IAS']
        ],
        'SSC CGL' => [
            'examName' => 'SSC Combined Graduate Level Examination',
            'eligibility' => 'Bachelor\'s degree from a recognized university. Age limit: 18-32 years (varies by post and category).',
            'schedule' => [
                ['year' => 2024, 'dates' => 'Tier-I: July-August, Tier-II: October-November'],
                ['year' => 2025, 'dates' => 'Tier-I: July-August, Tier-II: October-November']
            ],
            'salaryRange' => 'INR 35,400 - 1,51,100 (Level 4 to Level 8, plus allowances)',
            'successRatio' => 'Approx. 0.5% - 1%',
            'failureRatio' => 'Approx. 99% - 99.5%',
            'requiredSubjects' => ['General Intelligence & Reasoning', 'General Awareness', 'Quantitative Aptitude', 'English Comprehension'],
            'recommendedResources' => [
                ['name' => 'SSC Adda', 'link' => 'https://www.adda247.com/ssc-cgl/', 'type' => 'Website'],
                ['name' => 'Testbook', 'link' => 'https://testbook.com/ssc-cgl', 'type' => 'Website'],
                ['name' => 'Grammarly', 'link' => 'https://www.grammarly.com/', 'type' => 'AI Tool (for English practice)']
            ],
            'coachingRecommendations' => ['Paramount Coaching Centre', 'Mahendra\'s', 'Career Power']
        ],
        'Banking (IBPS PO, SBI PO)' => [
            'examName' => 'Banking (IBPS PO, SBI PO)',
            'eligibility' => 'Bachelor\'s degree from a recognized university. Age limit: 20-30 years (Relaxations for reserved categories).',
            'schedule' => [
                ['year' => 2024, 'dates' => 'Prelims: August-September, Mains: October-November'],
                ['year' => 2025, 'dates' => 'Prelims: August-September, Mains: October-November']
            ],
            'salaryRange' => 'INR 36,000 - 45,000 (Basic pay, plus allowances)',
            'successRatio' => 'Approx. 0.1% - 0.5%',
            'failureRatio' => 'Approx. 99.5% - 99.9%',
            'requiredSubjects' => ['Reasoning Ability', 'Quantitative Aptitude', 'English Language', 'General Awareness', 'Computer Aptitude'],
            'recommendedResources' => [
                ['name' => 'Adda247', 'link' => 'https://www.adda247.com/bank-po-clerk/', 'type' => 'Website'],
                ['name' => 'Gradeup (BYJU\'S Exam Prep)', 'link' => 'https://byjusexamprep.com/bank-exam', 'type' => 'Website'],
                ['name' => 'Oliveboard', 'link' => 'https://www.oliveboard.in/bank-exams/', 'type' => 'Website']
            ],
            'coachingRecommendations' => ['Mahendra\'s', 'Career Power', 'Paramount Coaching Centre']
        ],
        // Add more exams here
    ];

    if (array_key_exists($examType, $examData)) {
        $response['success'] = true;
        $response['examDetails'] = $examData[$examType];
    } else {
        $response['message'] = 'Details for this exam are not available yet.';
        // Optionally, return a generic structure with placeholders or empty arrays
        $response['examDetails'] = [
            'examName' => $examType,
            'eligibility' => 'Information not available.',
            'schedule' => [],
            'salaryRange' => 'Information not available.',
            'successRatio' => 'N/A',
            'failureRatio' => 'N/A',
            'requiredSubjects' => [],
            'recommendedResources' => [],
            'coachingRecommendations' => []
        ];
        $response['success'] = true; // Still return success, but with a message
    }

} else {
    $response['message'] = 'No exam type provided.';
}

echo json_encode($response);
?>
