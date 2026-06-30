<?php
include 'frontend/includes/header.php';
require_once 'backend/php/config.php'; // Ensure session is started and BASE_URL is available

// Check if parent is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'parent') {
    header('Location: login.php');
    exit();
}

$parent_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

if (isset($_SESSION['link_message'])) {
    $message = $_SESSION['link_message']['text'];
    $message_type = $_SESSION['link_message']['type'];
    unset($_SESSION['link_message']); // Clear message after displaying
}

// Fetch linked students
$pdo = getDBConnection();
$stmt = $pdo->prepare(
    "SELECT s.id, s.name 
     FROM students s
     JOIN parent_student_link psl ON s.id = psl.student_id
     WHERE psl.parent_id = ? AND psl.status = 'linked'"
);
$stmt->execute([$parent_id]);
$linked_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link Student - EduSense AI</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f0f8ff; /* AliceBlue - a light blue */
        }
        .container {
            margin-top: 50px;
            max-width: 600px;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        h2 {
            color: #2a7da6;
            margin-bottom: 25px;
            text-align: center;
        }
        .form-label {
            font-weight: 500;
        }
        .btn-primary {
            background-color: #5a9bd4;
            border-color: #5a9bd4;
        }
        .btn-primary:hover {
            background-color: #2a7da6;
            border-color: #2a7da6;
        }
        .linked-students-list {
            list-style: none;
            padding: 0;
        }
        .linked-students-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .remove-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        /* Add hover effect for cards */
        .card:hover, .linked-students-list li:hover {
            background-color: #f5f5f5; /* A light gray color */
            transition: background-color 0.3s ease; /* Smooth transition */
            cursor: pointer; /* Change cursor to indicate it's interactive */
        }
    </style>
</head>
<body>

<div class="container">
    <div class="text-center mb-4">
        <a href="parent_dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>

    <h2>Link Your Child's Account</h2>
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?>" role="alert">
            <?php echo htmlspecialchars($message); ?>
            <?php if ($message_type === 'success' && isset($_SESSION['last_link_code'])): ?>
                <p class="mt-3">
                    Your child needs to use this code to approve the link:
                    <strong><?php echo htmlspecialchars($_SESSION['last_link_code']); ?></strong>
                </p>
                <p>
                    Please share this code with your child. They can enter it in their dashboard to approve the linking request.
                </p>
                <?php unset($_SESSION['last_link_code']); // Clear the code after displaying ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="card p-4 mb-4">
        <p class="text-muted text-center mb-4">Please enter your child's registered email address to send a link request.</p>
        <form action="backend/php/link-student-handler.php" method="POST">
            <div class="mb-3">
                <label for="student_email" class="form-label">Child's Email Address</label>
                <input type="email" class="form-control" id="student_email" name="student_email" placeholder="e.g., student@example.com" required>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">Send Link Request</button>
            </div>
        </form>
    </div>

    <div class="card p-4 mb-4">
        <h5 class="card-title text-center mb-3">How Your Child Approves the Link</h5>
        <p>
            Once you send a link request, your child will receive a unique **link code**.
            Please share this code with them.
        </p>
        <p>
            Your child then needs to:
        </p>
        <ol>
            <li>Log in to their student dashboard.</li>
            <li>Navigate to the "Parent Link Requests" section (or similar).</li>
            <li>Enter the shared link code there to approve the connection.</li>
        </ol>
        <p class="text-muted text-center">This ensures both parties consent to the linking.</p>
    </div>

    <hr>

    <div class="linked-students-section mt-4">
        <h4>Linked Students</h4>
        <?php if (!empty($linked_students)): ?>
            <ul class="linked-students-list">
                <?php foreach ($linked_students as $student): ?>
                    <li>
                        <span><?php echo htmlspecialchars($student['name']); ?></span>
                        <form action="backend/php/remove-student-link.php" method="POST" onsubmit="return confirm('Are you sure you want to remove this link?');">
                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                            <button type="submit" class="remove-btn">Remove</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-center text-muted">You have no students linked yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'frontend/includes/footer.php'; ?>
