<?php
/**
 * ============================================================================
 * api/reviews.php
 * Asynchronous JSON Endpoint for Course Reviews CRUD (Create, Update, Delete)
 * ============================================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

start_secure_session(true);
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please log in to manage reviews.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid security token. Please refresh the page.']);
    exit;
}

$pdo     = get_db_connection();
$user_id = (int) $_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

// 1. CREATE REVIEW
if ($action === 'create') {
    $course_id = (int) ($_POST['course_id'] ?? 0);
    $rating    = (int) ($_POST['rating'] ?? 5);
    $comment   = trim($_POST['comment'] ?? '');

    if ($course_id <= 0 || $rating < 1 || $rating > 5 || strlen($comment) < 5) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Please provide a valid rating (1-5) and comment (5+ chars).']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO reviews (course_id, user_id, rating, comment) VALUES (?, ?, ?, ?)');
    $stmt->execute([$course_id, $user_id, $rating, $comment]);

    echo json_encode(['success' => true, 'message' => 'Your review has been posted!']);
    exit;
}

// 2. UPDATE OWN REVIEW
if ($action === 'update') {
    $review_id = (int) ($_POST['review_id'] ?? 0);
    $rating    = (int) ($_POST['rating'] ?? 5);
    $comment   = trim($_POST['comment'] ?? '');

    if ($review_id <= 0 || $rating < 1 || $rating > 5 || strlen($comment) < 5) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid review update data.']);
        exit;
    }

    $stmt = $pdo->prepare('UPDATE reviews SET rating = ?, comment = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$rating, $comment, $review_id, $user_id]);

    echo json_encode(['success' => true, 'message' => 'Review updated successfully!']);
    exit;
}

// 3. DELETE OWN REVIEW
if ($action === 'delete') {
    $review_id = (int) ($_POST['review_id'] ?? 0);
    if ($review_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid review ID.']);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?');
    $stmt->execute([$review_id, $user_id]);

    echo json_encode(['success' => true, 'message' => 'Review deleted.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Unknown review action.']);
