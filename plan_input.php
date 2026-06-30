<?php
require_once 'frontend/includes/header.php';

// --- AUTHENTICATION ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    redirect(BASE_URL . '/login.php?error=unauthorized');
    exit();
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow-lg">
                <div class="card-body">
                    <h2 class="card-title text-center mb-4">Create Your Personalized Study Plan</h2>
                    <p class="text-center text-muted mb-4">Provide some details so our AI can generate a schedule tailored for you.</p>

                    <form action="backend/php/generate-study-plan-handler.php" method="POST">
                        
                        <div class="mb-3">
                            <label for="subjects" class="form-label fw-bold">Your Subjects</label>
                            <textarea class="form-control" id="subjects" name="subjects" rows="3" placeholder="e.g., Algebra, Physics, English Literature, History"></textarea>
                            <div class="form-text">Enter all your subjects, separated by a comma. If you select a syllabus below, these will be overridden.</div>
                        </div>

                        <div class="mb-3">
                            <label for="weak_subjects" class="form-label fw-bold">Weakest Subjects</label>
                            <textarea class="form-control" id="weak_subjects" name="weak_subjects" rows="2" placeholder="e.g., Physics, Algebra"></textarea>
                            <div class="form-text">List the subjects you struggle with the most, separated by a comma. If you select a syllabus below, these will be overridden.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="syllabus_id" class="form-label fw-bold">Select Syllabus</label>
                            <select class="form-select" id="syllabus_id" name="syllabus_id" required>
                                <option value="">Select an uploaded syllabus</option>
                                <?php
                                $student_id = $_SESSION['user_id'];
                                try {
                                    $pdo = getDBConnection();
                                    $stmt = $pdo->prepare("SELECT id, original_file_name FROM student_syllabuses WHERE student_id = ? ORDER BY uploaded_at DESC");
                                    $stmt->execute([$student_id]);
                                    $syllabuses = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                    if (!empty($syllabuses)) {
                                        foreach ($syllabuses as $syllabus) {
                                            echo '<option value="' . htmlspecialchars($syllabus['id']) . '">' . htmlspecialchars($syllabus['original_file_name']) . '</option>';
                                        }
                                    } else {
                                        echo '<option value="" disabled>No syllabuses uploaded yet. Please upload one first.</option>';
                                    }
                                } catch (PDOException $e) {
                                    error_log("Error fetching syllabuses: " . $e->getMessage());
                                    echo '<option value="" disabled>Error loading syllabuses.</option>';
                                }
                                ?>
                            </select>
                            <div class="form-text">Choose a syllabus to generate a plan based on its extracted topics.</div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="exam_date" class="form-label fw-bold">Next Major Exam Date</label>
                                <input type="date" class="form-control" id="exam_date" name="exam_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="study_hours" class="form-label fw-bold">Daily Study Hours Available</label>
                                <input type="number" class="form-control" id="study_hours" name="study_hours" min="1" max="12" placeholder="e.g., 3" required>
                            </div>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">Generate My Plan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>
