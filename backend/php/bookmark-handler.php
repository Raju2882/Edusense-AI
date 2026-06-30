<?php
require_once 'config.php';
header('Content-Type: application/json');

session_start();

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if (!isset($_SESSION['student_id'])) {
    $response['message'] = 'User not logged in.';
    echo json_encode($response);
    exit;
}

$student_id = $_SESSION['student_id'];
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['action']) || !isset($data['resource_id'])) {
    $response['message'] = 'Invalid request data.';
    echo json_encode($response);
    exit;
}

$action = $data['action'];
$resource_id = filter_var($data['resource_id'], FILTER_SANITIZE_NUMBER_INT);

try {
    $pdo = getDBConnection();

    if ($action === 'add') {
        $stmt = $pdo->prepare(
            "INSERT INTO student_bookmarks (student_id, resource_id) 
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE resource_id = VALUES(resource_id)"
        );
        
        $stmt->execute([$student_id, $resource_id]);
        
        $response['success'] = true;
        $response['message'] = 'Resource bookmarked successfully.';
        $response['action'] = 'added';

    } elseif ($action === 'remove') {
        $stmt = $pdo->prepare("DELETE FROM student_bookmarks WHERE student_id = ? AND resource_id = ?");
        $stmt->execute([$student_id, $resource_id]);
        
        if ($stmt->rowCount() > 0) {
            $response['success'] = true;
            $response['message'] = 'Bookmark removed successfully.';
            $response['action'] = 'removed';
        } else {
            $response['message'] = 'Bookmark not found or already removed.';
        }

    } elseif ($action === 'check') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM student_bookmarks WHERE student_id = ? AND resource_id = ?");
        $stmt->execute([$student_id, $resource_id]);
        $is_bookmarked = $stmt->fetchColumn() > 0;
        
        $response['success'] = true;
        $response['is_bookmarked'] = $is_bookmarked;
    
    } elseif ($action === 'get_all') {
        $stmt = $pdo->prepare("SELECT r.id, r.title, r.description, r.url, r.resource_type, DATE_FORMAT(sb.created_at, '%b %d, %Y') as bookmarked_date 
                               FROM student_bookmarks sb
                               JOIN resources r ON sb.resource_id = r.id
                               WHERE sb.student_id = ? 
                               ORDER BY sb.created_at DESC");
        $stmt->execute([$student_id]);
        $bookmarks = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response['success'] = true;
        $response['bookmarks'] = $bookmarks;

    } else {
        $response['message'] = 'Invalid action specified.';
    }

} catch (PDOException $e) {
    // In a production environment, you would log this error.
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
?>