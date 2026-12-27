<?php
/**
 * ============================================================================
 * api/courses.php
 * Asynchronous JSON Endpoint for Smart Fuzzy Search, Filters, Pagination & Delete
 * ============================================================================
 * GET  ?q=...&category=...&level=...&price_type=...&sort=...&page=...
 *      -> Returns matching courses (typo-tolerant) + spell correction + fallback
 * POST action=delete&course_id=...
 *      -> Deletes an instructor's course via AJAX
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/search_engine.php';

start_secure_session(true);
header('Content-Type: application/json');

$pdo = get_db_connection();

// ----------------------------------------------------------------------------
// HANDLE POST: AJAX DELETE COURSE (Instructor Only)
// ----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid security token. Please refresh the page.']);
        exit;
    }

    if (!is_instructor()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Instructor login required.']);
        exit;
    }

    $action    = $_POST['action'] ?? '';
    $course_id = (int) ($_POST['course_id'] ?? 0);

    if ($action !== 'delete' || $course_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid delete request.']);
        exit;
    }

    // Delete only if the course belongs to the logged-in instructor
    $stmt = $pdo->prepare('DELETE FROM courses WHERE id = ? AND instructor_id = ?');
    $stmt->execute([$course_id, (int) $_SESSION['user_id']]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Course not found or access denied.']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Course deleted successfully.']);
    exit;
}

// ----------------------------------------------------------------------------
// HANDLE GET: SMART FUZZY SEARCH, FILTERS, SORTING, PAGINATION & FALLBACKS
// ----------------------------------------------------------------------------
$result = search_courses_smart($pdo, [
    'q'          => $_GET['q'] ?? '',
    'category'   => $_GET['category'] ?? 'All',
    'level'      => $_GET['level'] ?? 'All',
    'price_type' => $_GET['price_type'] ?? 'all',
    'sort'       => $_GET['sort'] ?? 'relevance',
    'page'       => (int) ($_GET['page'] ?? 1),
    'per_page'   => 6,
    'exact_only' => !empty($_GET['exact']),
]);

// Attach wishlist state for the logged-in user
$wishlisted_ids = [];
if (is_logged_in()) {
    $w_stmt = $pdo->prepare('SELECT course_id FROM wishlists WHERE user_id = ?');
    $w_stmt->execute([(int) $_SESSION['user_id']]);
    $wishlisted_ids = array_map('intval', $w_stmt->fetchAll(PDO::FETCH_COLUMN));
}

foreach ($result['courses'] as &$item) {
    $item['wishlisted'] = in_array((int) $item['id'], $wishlisted_ids, true);
}
unset($item);

foreach ($result['suggested_courses'] as &$s_item) {
    $s_item['wishlisted'] = in_array((int) $s_item['id'], $wishlisted_ids, true);
}
unset($s_item);

echo json_encode(array_merge(['success' => true], $result));
