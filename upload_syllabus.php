<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Ensure student is logged in
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$page_title = 'Upload Syllabus - EduSynch';
include 'frontend/includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .upload-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .extracted-text-output {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 5px;
            padding: 15px;
            margin-top: 20px;
            white-space: pre-wrap; /* Preserve whitespace and line breaks */
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
</head>
<body>

<div class="upload-container">
    <h2 class="mb-4 text-center">Upload Your Syllabus PDF</h2>
    <p class="text-center text-muted">Upload your syllabus or study material PDF. We'll extract the content to help generate your study plan.</p>

    <form id="syllabusUploadForm" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="syllabusPdf" class="form-label">Syllabus PDF File</label>
            <input class="form-control" type="file" id="syllabusPdf" name="syllabus_pdf" accept="application/pdf" required>
            <div class="form-text">Max file size: 5MB. Only PDF files are allowed.</div>
        </div>
        <button type="submit" class="btn btn-primary w-100">Upload and Extract</button>
        <div id="uploadMessage" class="mt-3"></div>
    </form>

    <div id="extractedContent" class="extracted-text-output d-none">
        <h4>Extracted Text Preview:</h4>
        <div id="extractedText" style="max-height: 300px; overflow-y: auto;"></div>
        <h4 class="mt-3">Detected Subjects/Info:</h4>
        <div id="detectedSubjects"></div>

        <hr class="my-4">

        <h4>Plan Generation Settings:</h4>
        <form id="planSettingsForm">
            <input type="hidden" id="extractedRawText" name="extracted_text">
            <div class="mb-3">
                <label for="learningStyle" class="form-label">Your Learning Style</label>
                <select class="form-select" id="learningStyle" name="learning_style" required>
                    <option value="">Select your learning style</option>
                    <option value="Visual">Visual</option>
                    <option value="Auditory">Auditory</option>
                    <option value="Reading/Writing">Reading/Writing</option>
                    <option value="Kinesthetic">Kinesthetic</option>
                    <option value="Multimodal">Multimodal</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="examDate" class="form-label">Target Exam Date</label>
                <input type="date" class="form-control" id="examDate" name="exam_date" required>
            </div>
            <div class="mb-3">
                <label for="dailyHours" class="form-label">Daily Study Hours</label>
                <input type="number" class="form-control" id="dailyHours" name="daily_hours" min="1" max="10" value="3" required>
            </div>
            <div class="mb-3">
                <label for="allSubjects" class="form-label">All Subjects (comma-separated)</label>
                <input type="text" class="form-control" id="allSubjects" name="all_subjects" placeholder="e.g., Math, Physics, Chemistry" required>
            </div>
             <div class="mb-3">
                <label for="weakSubjects" class="form-label">Weak Subjects (comma-separated, optional)</label>
                <input type="text" class="form-control" id="weakSubjects" name="weak_subjects" placeholder="e.g., Physics">
            </div>
            <button type="submit" class="btn btn-success mt-3 w-100">Generate Study Plan</button>
            <div id="planMessage" class="mt-3"></div>
        </form>
    </div>

    <div class="text-center mt-4">
        <a href="student_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS for Syllabus Upload -->
<script src="frontend/js/upload_syllabus.js"></script>
</body>
</html>

<?php
include 'frontend/includes/footer.php';
?>
