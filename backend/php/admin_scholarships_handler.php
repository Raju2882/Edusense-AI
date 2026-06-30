<?php
require_once 'config.php';
require_once 'functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../admin_login.php');
    exit();
}

$pdo = getDBConnection();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO scholarships (scholarship_name, provider, amount, deadline, description, eligibility_criteria, official_website_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['scholarship_name'],
            $_POST['provider'],
            $_POST['amount'],
            !empty($_POST['deadline']) ? $_POST['deadline'] : null,
            $_POST['description'],
            $_POST['eligibility_criteria'],
            $_POST['official_website_url'],
            $_POST['is_active']
        ]);
        
        logAdminActivity($pdo, $_SESSION['user_id'], 'create_scholarship', 'scholarships', $pdo->lastInsertId(), "Created scholarship: " . $_POST['scholarship_name']);
        header('Location: ../../admin/scholarships.php?msg=Scholarship created successfully');

    } elseif ($action === 'update') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE scholarships SET scholarship_name=?, provider=?, amount=?, deadline=?, description=?, eligibility_criteria=?, official_website_url=?, is_active=? WHERE id=?");
        $stmt->execute([
            $_POST['scholarship_name'],
            $_POST['provider'],
            $_POST['amount'],
            !empty($_POST['deadline']) ? $_POST['deadline'] : null,
            $_POST['description'],
            $_POST['eligibility_criteria'],
            $_POST['official_website_url'],
            $_POST['is_active'],
            $id
        ]);

        logAdminActivity($pdo, $_SESSION['user_id'], 'update_scholarship', 'scholarships', $id, "Updated scholarship: " . $_POST['scholarship_name']);
        header('Location: ../../admin/scholarships.php?msg=Scholarship updated successfully');

    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        
        $stmt_get = $pdo->prepare("SELECT scholarship_name FROM scholarships WHERE id = ?");
        $stmt_get->execute([$id]);
        $item = $stmt_get->fetch();
        $itemName = $item ? $item['scholarship_name'] : 'Unknown';

        $stmt = $pdo->prepare("DELETE FROM scholarships WHERE id = ?");
        $stmt->execute([$id]);

        logAdminActivity($pdo, $_SESSION['user_id'], 'delete_scholarship', 'scholarships', $id, "Deleted scholarship: " . $itemName);
        header('Location: ../../admin/scholarships.php?msg=Scholarship deleted successfully');
    } else {
        header('Location: ../../admin/scholarships.php?error=Invalid action');
    }
} catch (PDOException $e) {
    header('Location: ../../admin/scholarships.php?error=Database error: ' . urlencode($e->getMessage()));
}
?>