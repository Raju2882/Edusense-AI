<?php
require_once 'frontend/includes/header.php';

// --- AUTHENTICATION ---
// Check if user is logged in and is a student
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
                    <h2 class="card-title text-center mb-4">Discover Your Learning Style</h2>
                    <p class="text-center text-muted mb-4">Answer these questions to help us personalize your study plan.</p>
                    
                    <form action="backend/php/questionnaire-handler.php" method="POST">
                        
                        <!-- Question 1 -->
                        <div class="mb-4">
                            <p class="fw-bold">1. When you are learning a new skill, you prefer to:</p>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q1" id="q1a" value="V" required>
                                <label class="form-check-label" for="q1a">Watch a video or demonstration.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q1" id="q1b" value="A">
                                <label class="form-check-label" for="q1b">Listen to someone explain it.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q1" id="q1c" value="R">
                                <label class="form-check-label" for="q1c">Read instructions or a manual.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q1" id="q1d" value="K">
                                <label class="form-check-label" for="q1d">Try it yourself and learn by doing.</label>
                            </div>
                        </div>

                        <!-- Question 2 -->
                        <div class="mb-4">
                            <p class="fw-bold">2. What do you remember most from a movie?</p>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q2" id="q2a" value="V" required>
                                <label class="form-check-label" for="q2a">The scenery and special effects.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q2" id="q2b" value="A">
                                <label class="form-check-label" for="q2b">The soundtrack and dialogue.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q2" id="q2c" value="R">
                                <label class="form-check-label" for="q2c">The subtitles or a review you read afterwards.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q2" id="q2d" value="K">
                                <label class="form-check-label" for="q2d">The feelings or actions of the characters.</label>
                            </div>
                        </div>

                        <!-- Question 3 -->
                        <div class="mb-4">
                            <p class="fw-bold">3. When you are trying to remember a phone number, you typically:</p>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q3" id="q3a" value="V" required>
                                <label class="form-check-label" for="q3a">Visualize the numbers on a keypad.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q3" id="q3b" value="A">
                                <label class="form-check-label" for="q3b">Say it out loud repeatedly.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q3" id="q3c" value="R">
                                <label class="form-check-label" for="q3c">Write it down on a piece of paper.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q3" id="q3d" value="K">
                                <label class="form-check-label" for="q3d">Type it into your phone to feel the pattern.</label>
                            </div>
                        </div>

                        <!-- Question 4 -->
                        <div class="mb-4">
                            <p class="fw-bold">4. You are assembling a piece of furniture. What are you most likely to do first?</p>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q4" id="q4a" value="V" required>
                                <label class="form-check-label" for="q4a">Look carefully at the diagrams.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q4" id="q4b" value="A">
                                <label class="form-check-label" for="q4b">Have someone read the instructions to you.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q4" id="q4c" value="R">
                                <label class="form-check-label" for="q4c">Read the entire instruction booklet step-by-step.</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q4" id="q4d" value="K">
                                <label class="form-check-label" for="q4d">Jump in and start putting the pieces together.</label>
                            </div>
                        </div>

                        <div class="d-grid mt-5">
                            <button type="submit" class="btn btn-primary btn-lg">Submit & See Your Style</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>
