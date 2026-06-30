<?php
header('Content-Type: application/json');
session_start(); // Ensure session is started for $_SESSION variables

require_once 'config.php';
require_once 'functions.php';

// Establish database connection
try {
    $pdo = getDBConnection();
} catch (PDOException $e) {
    // If database connection fails, we can't proceed.
    $response = [
        'success' => false,
        'message' => 'Database connection error: ' . $e->getMessage(),
        'data' => null
    ];
    echo json_encode($response);
    exit;
}

$response = [
    'success' => false,
    'message' => 'Invalid request method.',
    'data' => null
];

// Function to categorize subject from filename
function categorizePdfSubject($filename) {
    $filename = strtolower($filename);
    if (strpos($filename, 'math') !== false) return 'Maths';
    if (strpos($filename, 'reasoning') !== false) return 'Reasoning';
    if (strpos($filename, 'english') !== false) return 'English';
    if (strpos($filename, 'general_studies') !== false || strpos($filename, 'gs') !== false || strpos($filename, 'general studies') !== false) return 'General Studies';
    if (strpos($filename, 'current_affairs') !== false || strpos($filename, 'currentaffairs') !== false) return 'Current Affairs';
    if (strpos($filename, 'science') !== false) return 'Science';
    if (strpos($filename, 'history') !== false) return 'History';
    if (strpos($filename, 'geography') !== false) return 'Geography';
    if (strpos($filename, 'economy') !== false) return 'Economy';
    if (strpos($filename, 'polity') !== false) return 'Polity';
    return 'Uncategorized'; // Default if no keyword matches
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $log_file = '../../debug_db.txt';
    // Collect and sanitize input data
    $examType = filter_input(INPUT_POST, 'examType', FILTER_SANITIZE_STRING);
    $customExamName = filter_input(INPUT_POST, 'customExamName', FILTER_SANITIZE_STRING);
    $examYear = filter_input(INPUT_POST, 'examYear', FILTER_SANITIZE_NUMBER_INT);
    $examMonth = filter_input(INPUT_POST, 'examMonth', FILTER_SANITIZE_NUMBER_INT);
    $examDay = filter_input(INPUT_POST, 'examDay', FILTER_SANITIZE_NUMBER_INT);
    $notSureExactDay = filter_input(INPUT_POST, 'notSureExactDay', FILTER_VALIDATE_BOOLEAN); // Convert to boolean
    $studyHours = filter_input(INPUT_POST, 'studyHours', FILTER_SANITIZE_NUMBER_INT);
    // Removed: $syllabus = filter_input(INPUT_POST, 'syllabus', FILTER_SANITIZE_STRING);
    $weakSubjects = filter_input(INPUT_POST, 'weakSubjects', FILTER_SANITIZE_STRING);
    $difficultyLevel = filter_input(INPUT_POST, 'difficultyLevel', FILTER_SANITIZE_STRING);

    $currentExam = ($examType === 'Other') ? $customExamName : $examType;

    // Handle PDF uploads
    $uploadedPdfs = [];
    $categorizedSubjects = [];
    $uploadDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'edusynch_uploads' . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $pythonPath = 'python'; // Adjust if Python is not in system PATH or needs a specific version, e.g., '/usr/bin/python3'
    $extractedSyllabusData = []; // To accumulate subjects and topics from all PDFs

    if (isset($_FILES['syllabusPdfs']) && is_array($_FILES['syllabusPdfs']['name'])) {
        foreach ($_FILES['syllabusPdfs']['name'] as $key => $name) {
            if ($_FILES['syllabusPdfs']['error'][$key] === UPLOAD_ERR_OK) {
                $tmp_name = $_FILES['syllabusPdfs']['tmp_name'][$key];
                $file_name = basename($name);
                $target_file = $uploadDir . $file_name;

                // Move uploaded file to temporary directory
                if (move_uploaded_file($tmp_name, $target_file)) {
                    $subject = categorizePdfSubject($file_name);
                    $uploadedPdfs[] = [
                        'original_name' => $file_name,
                        'temp_path' => $target_file,
                        'subject' => $subject,
                        'page_count' => 50 // Placeholder: In a real app, parse PDF for page count
                    ];
                    // Add subject to categorized list if not already present
                    if (!in_array($subject, $categorizedSubjects)) {
                        $categorizedSubjects[] = $subject;
                    }

                    // --- Call Python script to extract syllabus ---
                    $pythonScriptPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'python' . DIRECTORY_SEPARATOR . 'extract_syllabus.py';
                    // Escape path for shell command
                    $escapedPythonScriptPath = escapeshellarg($pythonScriptPath);
                    $escapedTargetFile = escapeshellarg($target_file);

                    $command = "$pythonPath $escapedPythonScriptPath $escapedTargetFile";
                    $output = shell_exec($command);

                    $extractedData = json_decode($output, true);

                    if (json_last_error() === JSON_ERROR_NONE && isset($extractedData['success']) && $extractedData['success']) {
                        if (isset($extractedData['detected_subjects_json'])) {
                            // Merge extracted subjects and topics
                            foreach ($extractedData['detected_subjects_json'] as $subjData) {
                                // Ensure unique subject names and merge topics
                                $found = false;
                                foreach ($extractedSyllabusData as &$existingSubj) {
                                    if (strtolower($existingSubj['name']) === strtolower($subjData['name'])) {
                                        $existingSubj['topics'] = array_unique(array_merge($existingSubj['topics'], $subjData['topics']));
                                        $found = true;
                                        break;
                                    }
                                }
                                if (!$found) {
                                    $extractedSyllabusData[] = $subjData;
                                }
                            }
                        }
                    } else {
                        // Log or handle error if Python script failed or returned invalid JSON
                        error_log("Error executing extract_syllabus.py or parsing its output for file: $file_name. Output: " . ($output ? $output : 'No output') . " Error: " . json_last_error_msg());
                        // Depending on requirements, you might want to return an error to the user
                        // For now, we'll continue without the extracted syllabus for this file
                    }

                } else {
                    $response['message'] = 'Failed to move uploaded file: ' . $file_name;
                    echo json_encode($response);
                    exit;
                }
            } else {
                $response['message'] = 'File upload error: ' . $_FILES['syllabusPdfs']['error'][$key];
                echo json_encode($response);
                exit;
            }
        }
    }

    // --- Input Validation ---
    // If no specific subjects were categorized from PDFs, but an exam type is selected, use a generic subject for plan generation.
    // This is a fallback to ensure the plan generation doesn't fail if no detailed syllabus is uploaded.
    if (empty($extractedSyllabusData) && !empty($currentExam)) {
        $extractedSyllabusData[] = [
            'name' => $currentExam . ' General Syllabus',
            'topics' => ['Foundations', 'Core Concepts', 'Advanced Topics', 'Practice & Revision']
        ];
        // Ensure at least one subject is present for all_subjects for the Python script
        if (empty($categorizedSubjects)) {
            $categorizedSubjects[] = $currentExam . ' General Syllabus';
        }
    } else if (empty($currentExam) || empty($examYear) || empty($examMonth) || empty($studyHours) || empty($categorizedSubjects) || empty($difficultyLevel)) {
        $response['message'] = 'Please fill all required fields, select an exam, and upload syllabus PDFs or ensure subjects are implicitly recognized.';
        echo json_encode($response);
        exit;
    }

    // Determine exam day if 'notSureExactDay' is true
    if ($notSureExactDay) {
        $examDateObj = new DateTime("$examYear-$examMonth-01");
        $examDay = $examDateObj->format('t'); // 't' returns the number of days in the month
    } else if (empty($examDay)) {
        $response['message'] = 'Please select an exam day or check "I am not sure of the exact day."';
        echo json_encode($response);
        exit;
    }

    // --- Core Logic for Study Plan Generation using Python ---
    try {
        $examDateTime = new DateTime("$examYear-$examMonth-$examDay");
        $today = new DateTime();
        $interval = $today->diff($examDateTime);
        $daysRemaining = $interval->days;
        if ($examDateTime < $today) {
            $daysRemaining = 0; // Exam date is in the past
        }
        $exam_date_str = $examDateTime->format('Y-m-d');
    } catch (Exception $e) {
        $response['message'] = 'Invalid date provided: ' . $e->getMessage();
        echo json_encode($response);
        exit;
    }

    // Prepare arguments for generate_plan.py
    $learningStyle = "Multimodal"; // Default for now, could be fetched from user profile
    $allSubjectsStr = implode(',', $categorizedSubjects); // Subjects detected from PDFs or fallback
    $weakSubjectsStr = $weakSubjects; // Already comma-separated
    $dailyHours = $studyHours;
    $syllabusDataJson = json_encode($extractedSyllabusData);

    // Escape arguments for the shell command
    $escapedLearningStyle = escapeshellarg($learningStyle);
    $escapedAllSubjects = escapeshellarg($allSubjectsStr);
    $escapedWeakSubjects = escapeshellarg($weakSubjectsStr);
    $escapedExamDate = escapeshellarg($exam_date_str);
    $escapedDailyHours = escapeshellarg($dailyHours);
    $escapedSyllabusData = escapeshellarg($syllabusDataJson);

    $pythonScriptPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'python' . DIRECTORY_SEPARATOR . 'generate_plan.py';
    $escapedPythonScriptPath = escapeshellarg($pythonScriptPath);

    // Create a temporary file for syllabusDataJson
    $tempSyllabusFile = tempnam(sys_get_temp_dir(), 'syllabus_data_');
    if ($tempSyllabusFile === false) {
        $response['message'] = 'Failed to create temporary file for syllabus data.';
        echo json_encode($response);
        exit;
    }
    file_put_contents($tempSyllabusFile, $syllabusDataJson);
    $escapedTempSyllabusFile = escapeshellarg($tempSyllabusFile);

    // Modify the command to pass the path to the temporary file
    $command = "$pythonPath $escapedPythonScriptPath $escapedLearningStyle $escapedAllSubjects $escapedWeakSubjects $escapedExamDate $escapedDailyHours $escapedTempSyllabusFile";
    
    $pythonOutput = shell_exec($command);

    // Clean up the temporary syllabus file immediately after execution
    if (file_exists($tempSyllabusFile)) {
        unlink($tempSyllabusFile);
    }

    $generatedStudyPlanData = json_decode($pythonOutput, true);
    
    // Clean up temporary uploaded PDF files
    foreach ($uploadedPdfs as $pdf) {
        if (file_exists($pdf['temp_path'])) {
            unlink($pdf['temp_path']);
        }
    }
    // Remove the temporary upload directory if empty
    if (is_dir($uploadDir) && count(scandir($uploadDir)) == 2) { // 2 for . and ..
        rmdir($uploadDir);
    }

    if (json_last_error() !== JSON_ERROR_NONE || isset($generatedStudyPlanData['error'])) {
        error_log("Error executing generate_plan.py or parsing its output. Command: $command Output: " . ($pythonOutput ? $pythonOutput : 'No output') . " JSON Error: " . json_last_error_msg());
        $response['message'] = 'Failed to generate study plan. Please try again. Details: ' . (isset($generatedStudyPlanData['error']) ? $generatedStudyPlanData['error'] : 'Unknown Python error.');
        echo json_encode($response);
        exit;
    }

    $studyPlan = [];
    $startDate = new DateTime(); // Start date for the plan items
    $currentDay = 0;
    $tasksForToday = 0;
    $totalMinutesToday = 0;
    $maxMinutesPerDay = $dailyHours * 60; // Max minutes to allocate per day

    foreach ($generatedStudyPlanData as $item) {
        $taskDate = new DateTime($item['due_date']);
        $diff = $startDate->diff($taskDate);
        $dayDiff = $diff->days;

        // Reset for a new day if the task date is different
        if ($dayDiff > $currentDay) {
            $currentDay = $dayDiff;
            $tasksForToday = 0;
            $totalMinutesToday = 0;
        }

        $tasksForToday++;
        // Estimate minutes for each task. Distribute daily study hours across tasks for the day.
        // This is a rough estimation, could be made more sophisticated in Python script if needed.
        $estimatedMinutesPerTask = floor($maxMinutesPerDay / ($dailyHours * 2)); // Assuming average 2 tasks per hour
        if ($estimatedMinutesPerTask < 30) $estimatedMinutesPerTask = 30; // Minimum 30 minutes per task

        $studyPlan[] = [
            'day' => $dayDiff + 1, // Day number starting from 1
            'subject' => $item['subject'],
            'topic' => $item['task_description'],
            'minutes' => $estimatedMinutesPerTask,
            'status' => 'Pending' // Python script sets status to 'Pending'
        ];
    }
    
    // 3. Mock Website Recommendations (based on examType)
    $websiteRecommendations = [];
    switch ($currentExam) {
        case 'UPSC':
            $websiteRecommendations = [
                ['icon' => 'https://edusynch.com/assets/img/icons/visionias.png', 'title' => 'VisionIAS', 'description' => 'Comprehensive study materials and test series for UPSC.', 'link' => 'https://www.visionias.in'],
                ['icon' => 'https://edusynch.com/assets/img/icons/insightsias.png', 'title' => 'InsightsIAS', 'description' => 'Daily current affairs, quizzes, and preparation strategies.', 'link' => 'https://www.insightsonindia.com'],
                ['icon' => 'https://edusynch.com/assets/img/icons/forumias.png', 'title' => 'ForumIAS', 'description' => 'Platform for discussions, notes, and mentorship for civil services.', 'link' => 'https://forumias.com'],
                ['icon' => 'https://edusynch.com/assets/img/icons/drishtiias.png', 'title' => 'DrishtiIAS', 'description' => 'Hindi medium friendly UPSC preparation with online courses.', 'link' => 'https://www.drishtiias.com'],
            ];
            break;
        case 'SSC CGL':
            $websiteRecommendations = [
                ['icon' => 'https://edusynch.com/assets/img/icons/testbook.png', 'title' => 'Testbook', 'description' => 'Online test series and courses for various government exams.', 'link' => 'https://testbook.com'],
                ['icon' => 'https://edusynch.com/assets/img/icons/adda247.png', 'title' => 'Adda247', 'description' => 'Daily quizzes, current affairs, and mock tests for SSC.', 'link' => 'https://www.adda247.com'],
                ['icon' => 'https://edusynch.com/assets/img/icons/studyiq.png', 'title' => 'StudyIQ', 'description' => 'Video courses and PDFs for competitive exam preparation.', 'link' => 'https://www.studyiq.com'],
                ['icon' => 'https://edusynch.com/assets/img/icons/byjus.png', 'title' => 'BYJU’S Exam Prep', 'description' => 'One-stop solution for competitive exam preparation, including SSC.', 'link' => 'https://byjusexamprep.com'],
            ];
            break;
        case 'Banking (IBPS PO, SBI PO)':
            $websiteRecommendations = [
                ['icon' => 'https://edusynch.com/assets/img/icons/oliveboard.png', 'title' => 'Oliveboard', 'description' => 'Leading platform for banking and government exam preparation.', 'link' => 'https://www.oliveboard.in'],
                ['icon' => 'https://edusynch.com/assets/img/icons/byjus.png', 'title' => 'GradeUp', 'description' => 'Now BYJU\'S Exam Prep, offers resources for banking exams.', 'link' => 'https://byjusexamprep.com'],
                ['icon' => 'https://edusynch.com/assets/img/icons/bankersadda.png', 'title' => 'BankersAdda', 'description' => 'Daily banking news, quizzes, and study material.', 'link' => 'https://www.bankersadda.com'],
            ];
            break;
        case 'Railway RRB':
            $websiteRecommendations = [
                ['icon' => 'https://edusynch.com/assets/img/icons/rrb.png', 'title' => 'RRB Coaching Portals', 'description' => 'Various online platforms dedicated to Railway Recruitment Board exams.', 'link' => 'https://www.rrbcdg.gov.in/'], // Placeholder link
                ['icon' => 'https://edusynch.com/assets/img/icons/testbook.png', 'title' => 'Testbook RRB Section', 'description' => 'Specific section on Testbook for RRB exam preparation.', 'link' => 'https://testbook.com/rrb-exams'],
            ];
            break;
        case 'Police Constable / SI':
            $websiteRecommendations = [
                ['icon' => 'https://edusynch.com/assets/img/icons/police.png', 'title' => 'State Police Mock Test sites', 'description' => 'Websites offering mock tests and study material for state police exams.', 'link' => '#'],
            ];
            break;
        case 'KPSC / State PSC':
            $websiteRecommendations = [
                ['icon' => 'https://edusynch.com/assets/img/icons/kpsc.png', 'title' => 'KPSC / State PSC Prep', 'description' => 'Resources tailored for Karnataka Public Service Commission and other State PSC exams.', 'link' => '#'],
            ];
            break;
        default: // For "Other" or unlisted exams
            $websiteRecommendations = [
                ['icon' => 'https://edusynch.com/assets/img/icons/general.png', 'title' => 'General Prep Websites', 'description' => 'General platforms for competitive exam preparation.', 'link' => '#'],
            ];
            break;
    }


    // 4. Mock AI Tool Recommendations
    $aiToolRecommendations = [
        ['icon' => 'https://edusynch.com/assets/img/icons/ai-notes.png', 'title' => 'AI Notes Generator', 'explanation' => 'Automatically summarizes lectures and creates organized study notes.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/ai-doubt.png', 'title' => 'AI Doubt Solver', 'explanation' => 'Get instant answers and explanations for your study queries.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/ai-mock.png', 'title' => 'AI Mock-Test Analyzer', 'explanation' => 'Analyzes your mock test performance to identify strengths and weaknesses.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/ai-summarizer.png', 'title' => 'Topic Summarizer', 'explanation' => 'Quickly condense lengthy articles or chapters into key points.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/ai-grammar.png', 'title' => 'Grammar & Vocabulary AI', 'explanation' => 'Improves writing skills and expands vocabulary for language sections.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/ai-current-affairs.png', 'title' => 'Current Affairs Summarizer', 'explanation' => 'Provides concise summaries of daily important news and events.'],
    ];

    // 5. Mock Success & Failure Analysis (based on examType)
    $successFailureAnalysis = [
        'competitionLevel' => 'Medium',
        'approxApplicants' => '5-10 lakh',
        'approxSeats' => '5,000-10,000',
        'estimatedSuccessRate' => '1-2%',
        'whyFailureRateHigh' => [
            'High competition',
            'Large number of applicants',
            'Time-consuming syllabus',
            'Inconsistent preparation',
            'Lack of proper strategy'
        ]
    ];
    switch ($currentExam) {
        case 'UPSC':
            $successFailureAnalysis = [
                'competitionLevel' => 'Very High',
                'approxApplicants' => '10-12 lakh',
                'approxSeats' => '700-1000',
                'estimatedSuccessRate' => '0.1%',
                'whyFailureRateHigh' => [
                    'Extremely high competition', 'Vast & dynamic syllabus', 'Subjectivity in Mains & Interview', 'Prolonged exam cycle'
                ]
            ];
            break;
        case 'SSC CGL':
            $successFailureAnalysis = [
                'competitionLevel' => 'High',
                'approxApplicants' => '20-30 lakh',
                'approxSeats' => '7,000-15,000',
                'estimatedSuccessRate' => '0.3%',
                'whyFailureRateHigh' => [
                    'High number of aspirants', 'Multiple exam stages', 'Importance of speed & accuracy', 'General Awareness vastness'
                ]
            ];
            break;
        case 'Banking (IBPS PO, SBI PO)':
            $successFailureAnalysis = [
                'competitionLevel' => 'High',
                'approxApplicants' => '15-20 lakh',
                'approxSeats' => '10,000-15,000',
                'estimatedSuccessRate' => '1-2%',
                'whyFailureRateHigh' => [
                    'High competition for limited seats', 'Time-bound sections', 'Requires high accuracy', 'Tricky reasoning & quant'
                ]
            ];
            break;
        // Add more cases for other exams
    }

    // 6. Mock Exam Benefits (based on examType)
    $examBenefits = [];
    switch ($currentExam) {
        case 'UPSC':
            $examBenefits = [
                ['icon' => 'https://edusynch.com/assets/img/icons/prestigious.png', 'title' => 'Highest Administrative Authority', 'description' => 'Influence policy and governance at a national level.'],
                ['icon' => 'https://edusynch.com/assets/img/icons/prestige.png', 'title' => 'Social Prestige', 'description' => 'Highly respected position in society.'],
                ['icon' => 'https://edusynch.com/assets/img/icons/nation-building.png', 'title' => 'Nation-Building Role', 'description' => 'Direct contribution to the country\'s development.'],
                ['icon' => 'https://edusynch.com/assets/img/icons/opportunities.png', 'title' => 'Multiple Career Opportunities', 'description' => 'Diverse roles and rapid career progression.'],
            ];
            break;
        case 'SSC CGL':
            $examBenefits = [
                ['icon' => 'https://edusynch.com/assets/img/icons/job-security.png', 'title' => 'Job Security', 'description' => 'Stable central government job.'],
                ['icon' => 'https://edusynch.com/assets/img/icons/salary.png', 'title' => 'Attractive Salary', 'description' => 'Competitive salary with regular increments.'],
                ['icon' => 'https://edusynch.com/assets/img/icons/promotion.png', 'title' => 'Promotions', 'description' => 'Clear career progression paths.'],
                ['icon' => 'https://edusynch.com/assets/img/icons/perks.png', 'title' => 'Central Government Perks', 'description' => 'Housing, medical, and other benefits.'],
            ];
            break;
        case 'Banking (IBPS PO, SBI PO)':
            $examBenefits = [
                ['icon' => 'https://edusynch.com/assets/img/icons/fast-promo.png', 'title' => 'Fast Promotions', 'description' => 'Quick growth opportunities in the banking sector.'],
                ['icon' => 'https://edusynch.com/assets/img/icons/good-salary.png', 'title' => 'Good Salary & Incentives', 'description' => 'Rewarding compensation and bonuses.'],
                ['icon' => 'https://edusynch.com/assets/img/icons/work-life.png', 'title' => 'Work-Life Balance', 'description' => 'Generally better than many other private sector jobs.'],
            ];
            break;
        // Add more cases
    }


    // 7. Mock AI Study Strategy Tips
    $aiStudyTips = [
        ['icon' => 'https://edusynch.com/assets/img/icons/focus-weak.png', 'title' => 'Focus More on Weak Subjects', 'description' => 'Allocate extra time to areas where you struggle the most.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/revise.png', 'title' => 'Revise Weekly', 'description' => 'Regular revision sessions are crucial for long-term retention.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/mock-test.png', 'title' => 'Use Mock Tests Regularly', 'description' => 'Simulate exam conditions to improve speed, accuracy, and time management.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/streak.png', 'title' => 'Maintain Study Streak', 'description' => 'Consistency is key; aim for daily study sessions, even short ones.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/pomodoro.png', 'title' => 'Use Pomodoro Focus Timer', 'description' => 'Work in focused bursts (e.g., 25 mins) followed by short breaks.'],
        ['icon' => 'https://edusynch.com/assets/img/icons/distraction.png', 'title' => 'Limit Distractions', 'description' => 'Create a dedicated study environment free from interruptions.'],
    ];


    $response['success'] = true;
    $response['message'] = 'Study plan and recommendations generated successfully.';
    $response['data'] = [
        'examSelected' => $currentExam,
        'examDate' => (new DateTime("$examYear-$examMonth-$examDay"))->format('d M Y'),
        'daysRemaining' => $daysRemaining,
        'studyPlan' => $studyPlan,
        'websiteRecommendations' => $websiteRecommendations,
        'aiToolRecommendations' => $aiToolRecommendations,
        'successFailureAnalysis' => $successFailureAnalysis,
        'examBenefits' => $examBenefits,
        'aiStudyTips' => $aiStudyTips,
    ];

    // --- Store Generated Study Plan in Database ---
    if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'student') {
        
        $student_id = $_SESSION['user_id'];
        $plan_exam_name = $currentExam;
        $plan_exam_date = $examDateTime->format('Y-m-d');
        $full_plan_json = json_encode($response['data']); // Store the entire response data as JSON

        try {
            // Log the data we are about to insert for debugging
            $log_message = "Attempting to insert plan for student_id: $student_id\n";
            $log_message .= "Exam Name: $plan_exam_name\n";
            $log_message .= "Exam Date: $plan_exam_date\n";
            file_put_contents($log_file, $log_message, FILE_APPEND);

            $stmt = $pdo->prepare("INSERT INTO student_generated_study_plans (student_id, exam_name, exam_date, generated_plan_json) VALUES (?, ?, ?, ?)");
            $stmt->execute([$student_id, $plan_exam_name, $plan_exam_date, $full_plan_json]);
            $plan_id = $pdo->lastInsertId();
            $response['data']['plan_id'] = $plan_id; // Add plan_id to response

            file_put_contents($log_file, "SUCCESS: Inserted plan with ID: $plan_id\n\n", FILE_APPEND);

        } catch (PDOException $e) {
            $error_message = $e->getMessage();
            error_log("Database error storing study plan: " . $error_message);
            
            // Log the error to our debug file
            file_put_contents($log_file, "ERROR: $error_message\n\n", FILE_APPEND);

            // Make the error visible to the frontend
            $response['success'] = false;
            $response['message'] = 'Database error: Could not save the study plan. ' . $error_message;
            // We will still send the generated plan data back, but with a failure status
        }
    }

    // Log the activity
    if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'student') {

        logStudentActivity(
            $_SESSION['user_id'],
            'study_plan_generated',
            [
                'exam_type' => $examType,
                'custom_exam_name' => $customExamName,
                'exam_date' => $examDateTime->format('Y-m-d'),
                'study_hours_per_day' => $studyHours,
                'weak_subjects' => $weakSubjects,
                'difficulty_level' => $difficultyLevel,
                'syllabus_pdfs_uploaded' => count($uploadedPdfs),
                'days_remaining' => $daysRemaining
            ]
        );
    }

} else {
    $response['message'] = 'Only POST requests are accepted.';
}

echo json_encode($response);
?>
