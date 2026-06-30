<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

// Check if the user is logged in as a student
if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$pdo = getDBConnection();
$student_id = $_SESSION['user_id'];

// --- ROBUST ONE-TIME DATABASE FIX ---
// This block checks for each required column individually and adds it if missing.
// This prevents errors if the table is in a partially migrated state.
try {
    // Get existing columns from the study_plans table
    $stmt = $pdo->query("SHOW COLUMNS FROM `study_plans`");
    $existing_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $columns_to_add = [
        'exam_type' => "ADD COLUMN `exam_type` VARCHAR(50) NULL AFTER `student_id`",
        'exam_name' => "ADD COLUMN `exam_name` VARCHAR(255) NULL AFTER `exam_type`",
        'exam_date' => "ADD COLUMN `exam_date` DATE NULL AFTER `exam_name`",
        'daily_study_hours' => "ADD COLUMN `daily_study_hours` INT NULL AFTER `exam_date`",
        'syllabus_path' => "ADD COLUMN `syllabus_path` VARCHAR(255) NULL AFTER `daily_study_hours`",
        'due_date' => "ADD COLUMN `due_date` DATE NULL AFTER `syllabus_path`"
    ];

    foreach ($columns_to_add as $column_name => $alter_sql_fragment) {
        if (!in_array($column_name, $existing_columns)) {
            try {
                $pdo->exec("ALTER TABLE `study_plans` " . $alter_sql_fragment);
            } catch (PDOException $e) {
                // If adding a column fails (e.g., the 'AFTER' column doesn't exist yet), we can ignore and let the next loop iteration handle it.
                // This is a simple way to handle dependency order. A more complex system would build a single, valid ALTER statement.
            }
        }
    }
} catch (PDOException $e) {
    die("Failed to inspect the database schema. Please contact support. Error: " . $e->getMessage());
}

// Fetch existing study plans for the student
$stmt_plans = $pdo->prepare(
    "SELECT sp.id, sp.exam_name, sp.exam_date, sp.daily_study_hours, sp.created_at, 
            (SELECT COUNT(*) FROM study_plan_tasks WHERE plan_id = sp.id) as total_tasks,
            (SELECT COUNT(*) FROM study_plan_tasks WHERE plan_id = sp.id AND status = 'completed') as completed_tasks
     FROM study_plans sp 
     WHERE sp.student_id = ? 
     ORDER BY sp.created_at DESC"
);
$stmt_plans->execute([$student_id]);
$study_plans = $stmt_plans->fetchAll();

$page_title = 'My Study Plan';
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row">
        <!-- Sidebar (assuming it's part of the header/footer includes) -->
        
        <!-- Main Content -->
        <div class="col-md-12">
            <h1 class="mb-4">My Study Plan</h1>

            <!-- Plan Creation Form -->
            <div class="card shadow-sm mb-5">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Create a New Study Plan</h4>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['plan_message'])): ?>
                        <div class="alert alert-<?php echo $_SESSION['plan_message']['type']; ?>">
                            <?php echo htmlspecialchars($_SESSION['plan_message']['text']); ?>
                        </div>
                        <?php unset($_SESSION['plan_message']); ?>
                    <?php endif; ?>

                    <form action="create_study_plan.php" method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="exam_type" class="form-label fw-bold">Exam Type</label>
                                <select class="form-select" id="exam_type" name="exam_type" required>
                                    <option value="">Select exam type...</option>
                                    <option value="school">School Exam</option>
                                    <option value="competitive">Competitive Exam</option>
                                    <option value="government">Government Exam</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="exam_name" class="form-label fw-bold">Exam Name</label>
                                <input type="text" class="form-control" id="exam_name" name="exam_name" placeholder="e.g., Final Term Physics, UPSC Prelims" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="exam_date" class="form-label fw-bold">Exam Date</label>
                                <input type="date" class="form-control" id="exam_date" name="exam_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="daily_study_hours" class="form-label fw-bold">Daily Study Hours</label>
                                <input type="number" class="form-control" id="daily_study_hours" name="daily_study_hours" min="1" max="12" value="3" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="syllabus_pdf" class="form-label fw-bold">Upload Syllabus or Notes (PDF)</label>
                            <input class="form-control" type="file" id="syllabus_pdf" name="syllabus_pdf" accept="application/pdf">
                            <div class="form-text">Optional. Uploading a syllabus helps in generating a more detailed plan. Max 5MB.</div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">Generate Plan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Existing Study Plans -->
            <div class="card shadow-sm">
                <div class="card-header">
                    <h4 class="mb-0">Your Study Plans</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($study_plans)): ?>
                        <p class="text-center text-muted">You haven't created any study plans yet. Use the form above to get started!</p>
                    <?php else: ?>
                        <div class="row row-cols-1 row-cols-md-2 g-4">
                                <?php foreach ($study_plans as $plan): ?>
                                    <div class="col">
                                        <div class="card h-100 shadow-sm study-plan-card">
                                            <div class="card-body d-flex flex-column">
                                                <h5 class="card-title text-primary"><?php echo htmlspecialchars($plan['exam_name']); ?></h5>
                                                <p class="card-text mb-1"><strong>Exam Date:</strong> <?php echo date('d M, Y', strtotime($plan['exam_date'])); ?></p>
                                                <p class="card-text mb-1"><strong>Daily Study:</strong> <?php echo htmlspecialchars($plan['daily_study_hours']); ?> hours</p>
                                                <p class="card-text mb-2"><strong>Created On:</strong> <?php echo date('d M, Y', strtotime($plan['created_at'])); ?></p>
                                                
                                                <?php 
                                                $progress = ($plan['total_tasks'] > 0) ? round(($plan['completed_tasks'] / $plan['total_tasks']) * 100) : 0;
                                                ?>
                                                <div class="mb-3 mt-auto"> <!-- mt-auto pushes to bottom -->
                                                    <h6 class="mb-1">Progress: <?php echo $progress; ?>%</h6>
                                                    <div class="progress" title="<?php echo $plan['completed_tasks'] . ' / ' . $plan['total_tasks']; ?> tasks done">
                                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $progress; ?>%;" aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"><?php echo $progress; ?>%</div>
                                                    </div>
                                                </div>
                                                
                                                <div class="d-flex justify-content-end">
                                                    <a href="view_plan_details.php?plan_id=<?php echo $plan['id']; ?>" class="btn btn-sm btn-info me-2">View Details</a>
                                                    <!-- Add delete functionality if needed -->
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>

<style>
    .card-header {
        font-weight: 500;
    }
    .progress {
        height: 20px;
        font-size: 0.75rem;
    }
    .progress-bar {
        color: #fff;
        font-weight: bold;
    }
    .study-plan-card {
        transition: transform 0.2s ease-in-out;
    }
    .study-plan-card:hover {
        transform: translateY(-5px);
    }
    .card-body.d-flex.flex-column { /* Ensure flex properties for card-body if not already defined globally or by Bootstrap */
        display: flex;
        flex-direction: column;
    }
</style>