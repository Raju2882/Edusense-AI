<?php require_once 'frontend/includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        <div class="card shadow-lg">
            <div class="card-body">
                <h3 class="card-title text-center mb-4">Create Your EduSense AI Account</h3>

                <?php 
                // Display alerts for error messages
                if (isset($_GET['error'])): 
                    $error_messages = [
                        'emptyfields' => 'Please fill in all required fields.',
                        'invalidemail' => 'Please enter a valid email address.',
                        'emailtaken' => 'This email is already registered.',
                        'invalidusertype' => 'Invalid user type selected.',
                        'invalidstudentid' => 'The Student ID you entered was not found.',
                        'dberror' => 'A database error occurred. Please try again later.'
                    ];
                    $error_key = $_GET['error'];
                    $message = $error_messages[$error_key] ?? 'An unknown error occurred.';
                ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <form action="/edusynch/backend/php/register-handler.php" method="POST">
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label for="user_type" class="form-label">I am a...</label>
                        <select class="form-select" id="user_type" name="user_type" required onchange="toggleStudentIdField()">
                            <option value="" selected disabled>Select your role</option>
                            <option value="student">Student</option>
                            <option value="parent">Parent</option>
                        </select>
                    </div>
                    
                    <!-- This field is for parents to link to their child's account -->
                    <div class="mb-3" id="student_id_field" style="display: none;">
                        <label for="student_id" class="form-label">Child's Student ID (Optional)</label>
                        <input type="text" class="form-control" id="student_id" name="student_id" placeholder="Enter the Student ID provided by your child">
                        <div class="form-text">You can add this later from your dashboard.</div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Register</button>
                    </div>
                </form>
                <div class="text-center mt-3">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Simple JS to show the student ID field for parents
function toggleStudentIdField() {
    const userType = document.getElementById('user_type').value;
    const studentIdField = document.getElementById('student_id_field');
    if (userType === 'parent') {
        studentIdField.style.display = 'block';
    } else {
        studentIdField.style.display = 'none';
    }
}
</script>

<?php require_once 'frontend/includes/footer.php'; ?>
