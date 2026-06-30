<?php
// morning_habit_booster.php
require_once 'frontend/includes/header.php';

// --- AUTHENTICATION ---
// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    redirect(BASE_URL . '/login.php?error=unauthorized');
    exit();
}

$student_id = $_SESSION['user_id'];
$student_name = htmlspecialchars($_SESSION['user_name']);

// --- MORNING HABITS SEEDING (Run once per new habit setup or if habits table is empty) ---
// This seeding logic is crucial, and should ideally be handled centrally
// but for now, we'll keep it here as it was in student_dashboard.php
try {
    $pdo = getDBConnection();
    $stmt_check_habits = $pdo->query("SELECT COUNT(*) FROM morning_habits");
    $habit_count = $stmt_check_habits->fetchColumn();

    if ($habit_count == 0) {
        $default_habits = [
            ['Wake Up Early', 'Encourages students to wake up at a consistent time to maintain discipline.', 'fas fa-sun', 1],
            ['Drink Water (Hydration Habit)', 'A glass of water in the morning helps the brain wake up.', 'fas fa-tint', 2],
            ['Quick Exercise (5–10 mins)', 'Reduces stress and improves focus.', 'fas fa-running', 3],
            ['Mindfulness / Meditation (2–5 mins)', 'Helps reduce anxiety and increase concentration.', 'fas fa-leaf', 4],
            ['Healthy Breakfast Reminder', 'Encourages students to eat something nutritious.', 'fas fa-utensils', 5],
            ['Write Today’s Goals', 'Students list 2-3 tasks they want to achieve today.', 'fas fa-clipboard-list', 6],
            ['Positive Affirmation / Motivation', 'Display a daily motivational quote.', 'fas fa-quote-right', 7]
        ];

        $stmt_insert_habit = $pdo->prepare(
            "INSERT INTO morning_habits (title, description, icon_class, default_order) VALUES (?, ?, ?, ?)"
        );
        foreach ($default_habits as $habit) {
            $stmt_insert_habit->execute($habit);
        }
        // error_log("Default morning habits seeded successfully.");
    }
} catch (PDOException $e) {
    // error_log("Error seeding morning habits: " . $e->getMessage());
}
// --- END MORNING HABITS SEEDING ---

?>

<div class="container-fluid my-4">
    <h1 class="mb-4 text-center">Hello, <?php echo $student_name; ?>! Your Morning Habit Booster</h1>

    <div class="row mb-4 justify-content-center">
        <div class="col-12"> <!-- Use col-12 to allow content to expand fully -->
            <div class="card shadow-sm morning-booster-card">
                <div class="card-body text-center">
                    <h2 class="card-title text-primary">Morning Habit Booster – Start Your Day Strong</h2>
                    <p class="card-text text-muted mb-4">Build habits that keep you energized, focused, and stress-free.</p>

                    <!-- Habits List Container -->
                    <div id="habit-list" class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-3 mb-4">
                        <!-- Habit 1: Wake Up Early -->
                        <div class="col">
                            <div class="card h-100 habit-card" data-habit-id="1">
                                <div class="card-body text-center">
                                    <i class="fas fa-sun fa-2x text-warning mb-2"></i>
                                    <h5 class="card-title">Wake Up Early</h5>
                                    <p class="card-text text-muted small">Encourages consistent wake-up times.</p>
                                    <button class="btn btn-outline-success btn-sm mark-completed-btn">Mark Completed</button>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0/7</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Habit 2: Drink Water -->
                        <div class="col">
                            <div class="card h-100 habit-card" data-habit-id="2">
                                <div class="card-body text-center">
                                    <i class="fas fa-tint fa-2x text-primary mb-2"></i>
                                    <h5 class="card-title">Drink Water</h5>
                                    <p class="card-text text-muted small">A glass of water helps the brain wake up.</p>
                                    <button class="btn btn-outline-success btn-sm mark-completed-btn">Mark Completed</button>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0/7</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Habit 3: Quick Exercise -->
                        <div class="col">
                            <div class="card h-100 habit-card" data-habit-id="3">
                                <div class="card-body text-center">
                                    <i class="fas fa-running fa-2x text-success mb-2"></i>
                                    <h5 class="card-title">Quick Exercise</h5>
                                    <p class="card-text text-muted small">5-10 mins stretching or yoga.</p>
                                    <button class="btn btn-outline-success btn-sm mark-completed-btn">Mark Completed</button>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0/7</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Habit 4: Mindfulness / Meditation -->
                        <div class="col">
                            <div class="card h-100 habit-card" data-habit-id="4">
                                <div class="card-body text-center">
                                    <i class="fas fa-leaf fa-2x text-success mb-2"></i>
                                    <h5 class="card-title">Mindfulness / Meditation</h5>
                                    <p class="card-text text-muted small">2-5 mins to reduce anxiety.</p>
                                    <button class="btn btn-outline-success btn-sm mark-completed-btn">Mark Completed</button>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0/7</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Habit 5: Healthy Breakfast Reminder -->
                        <div class="col">
                            <div class="card h-100 habit-card" data-habit-id="5">
                                <div class="card-body text-center">
                                    <i class="fas fa-utensils fa-2x text-danger mb-2"></i>
                                    <h5 class="card-title">Healthy Breakfast Reminder</h5>
                                    <p class="card-text text-muted small">Encourages nutritious eating.</p>
                                    <button class="btn btn-outline-success btn-sm mark-completed-btn">Mark Completed</button>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0/7</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Habit 6: Write Today’s Goals -->
                        <div class="col">
                            <div class="card h-100 habit-card" data-habit-id="6">
                                <div class="card-body text-center">
                                    <i class="fas fa-clipboard-list fa-2x text-info mb-2"></i>
                                    <h5 class="card-title">Write Today’s Goals</h5>
                                    <p class="card-text text-muted small">List 2-3 tasks to achieve today.</p>
                                    <button class="btn btn-outline-success btn-sm mark-completed-btn">Mark Completed</button>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0/7</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Habit 7: Positive Affirmation / Motivation -->
                        <div class="col">
                            <div class="card h-100 habit-card" data-habit-id="7">
                                <div class="card-body text-center">
                                    <i class="fas fa-quote-right fa-2x text-secondary mb-2"></i>
                                    <h5 class="card-title">Positive Affirmation</h5>
                                    <p class="card-text text-muted small">Daily motivational quote.</p>
                                    <button class="btn btn-outline-success btn-sm mark-completed-btn">Mark Completed</button>
                                    <div class="progress mt-2">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0/7</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mood Checker and Suggestions -->
                    <div id="mood-checker-section" class="mb-4">
                        <h5>How are you feeling this morning?</h5>
                        <div class="mood-options d-flex justify-content-center gap-3 mb-3">
                            <button class="btn btn-outline-info mood-btn" data-mood="happy">Happy</button>
                            <button class="btn btn-outline-info mood-btn" data-mood="tired">Tired</button>
                            <button class="btn btn-outline-info mood-btn" data-mood="stressed">Stressed</button>
                            <button class="btn btn-outline-info mood-btn" data-mood="low_energy">Low Energy</button>
                            <button class="btn btn-outline-info mood-btn" data-mood="normal">Normal</button>
                        </div>
                        <div id="mood-suggestion" class="alert alert-info d-none">
                            <!-- Suggestions based on mood will appear here -->
                        </div>
                    </div>

                    <!-- AI-Assisted Health Tips -->
                    <div id="ai-health-tips" class="card bg-light p-3 text-start">
                        <h6 class="text-primary">AI Health Tip:</h6>
                        <p class="mb-0">"Avoid screen for 30 minutes after waking up."</p>
                        <!-- Tips will be dynamically loaded/rotated -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>
<script src="frontend/js/morning_habit_booster.js"></script> <!-- Ensure main.js or a dedicated habit JS is loaded -->
