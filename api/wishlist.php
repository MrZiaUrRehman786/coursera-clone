<?php
/**
 * ============================================================================
 * api/wishlist.php
 * Asynchronous JSON Endpoint to Save / Unsave Courses in User Wishlist
 * ============================================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

start_secure_session(true);
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'auth_required' => true, 'error' => 'Log in to save courses to your wishlist.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid security token.']);
    exit;
}

$pdo       = get_db_connection();
$user_id   = (int) $_SESSION['user_id'];
$course_id = (int) ($_POST['course_id'] ?? 0);

if ($course_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid course ID.']);
    exit;
}

$chk = $pdo->prepare('SELECT id FROM wishlists WHERE user_id = ? AND course_id = ? LIMIT 1');
$chk->execute([$user_id, $course_id]);
$existing = $chk->fetch();

if ($existing) {
    $del = $pdo->prepare('DELETE FROM wishlists WHERE id = ?');
    $del->execute([$existing['id']]);
    echo json_encode(['success' => true, 'saved' => false, 'message' => 'Removed from saved wishlist.']);
    exit;
}

$ins = $pdo->prepare('INSERT INTO wishlists (user_id, course_id) VALUES (?, ?)');
$ins->execute([$user_id, $course_id]);
echo json_encode(['success' => true, 'saved' => true, 'message' => 'Course saved to your wishlist!']);
