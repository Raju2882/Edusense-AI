<?php
require_once 'backend/php/config.php';
require_once 'backend/php/functions.php';

if (!is_logged_in() || $_SESSION['user_type'] !== 'student') {
    redirect('login.php');
}

$page_title = 'Problem Guides';
include 'frontend/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow-lg p-4">
                <h1 class="text-center text-info mb-4">Step-by-step Guides for Common Problem Types</h1>
                <p class="text-center text-muted">
                    Explore these guides to master common academic challenges across various subjects.
                </p>
                
                <div class="accordion mt-4" id="guidesAccordion">
                    <!-- Mathematics Guide -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingMath">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMath" aria-expanded="true" aria-controls="collapseMath">
                                <i class="fas fa-calculator me-2 text-primary"></i> Mathematics: Solving Quadratic Equations
                            </button>
                        </h2>
                        <div id="collapseMath" class="accordion-collapse collapse show" aria-labelledby="headingMath" data-bs-parent="#guidesAccordion">
                            <div class="accordion-body">
                                <p><strong>The Quadratic Formula:</strong> For an equation in the form <em>ax² + bx + c = 0</em>:</p>
                                <div class="alert alert-secondary text-center">
                                    x = [ -b ± √(b² - 4ac) ] / 2a
                                </div>
                                <ul>
                                    <li><strong>Step 1:</strong> Identify the coefficients a, b, and c.</li>
                                    <li><strong>Step 2:</strong> Calculate the discriminant (Δ = b² - 4ac).</li>
                                    <li><strong>Step 3:</strong> If Δ > 0, there are two real roots. If Δ = 0, one real root. If Δ < 0, complex roots.</li>
                                    <li><strong>Step 4:</strong> Substitute values into the formula and solve.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Physics Guide -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingPhysics">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePhysics" aria-expanded="false" aria-controls="collapsePhysics">
                                <i class="fas fa-atom me-2 text-warning"></i> Physics: Solving Kinematic Problems
                            </button>
                        </h2>
                        <div id="collapsePhysics" class="accordion-collapse collapse" aria-labelledby="headingPhysics" data-bs-parent="#guidesAccordion">
                            <div class="accordion-body">
                                <p>Use the <strong>GUESS</strong> method:</p>
                                <ul>
                                    <li><strong>G</strong>iven: List all known variables (v, u, a, t, s).</li>
                                    <li><strong>U</strong>nknown: Identify what you need to find.</li>
                                    <li><strong>E</strong>quation: Select the correct kinematic equation (e.g., v = u + at).</li>
                                    <li><strong>S</strong>ubstitute: Plug in your numbers.</li>
                                    <li><strong>S</strong>olve: Calculate the answer and check units.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Essay Writing Guide -->
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingEssay">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEssay" aria-expanded="false" aria-controls="collapseEssay">
                                <i class="fas fa-pen-nib me-2 text-success"></i> Writing: Structuring an Argumentative Essay
                            </button>
                        </h2>
                        <div id="collapseEssay" class="accordion-collapse collapse" aria-labelledby="headingEssay" data-bs-parent="#guidesAccordion">
                            <div class="accordion-body">
                                <ul>
                                    <li><strong>Introduction:</strong> Hook the reader, provide background, and state your <em>Thesis Statement</em> clearly.</li>
                                    <li><strong>Body Paragraphs:</strong> Each paragraph should focus on one main idea (Topic Sentence) supported by evidence and analysis.</li>
                                    <li><strong>Counter-Argument:</strong> Address opposing views to strengthen your position.</li>
                                    <li><strong>Conclusion:</strong> Restate thesis in a new way, summarize main points, and provide a closing thought.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="<?php echo BASE_URL; ?>/solver.php" class="btn btn-secondary">Back to Problem Solver</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>
