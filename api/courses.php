<?php
/**
 * ============================================================================
 * api/courses.php
 * Asynchronous JSON Endpoint for Live Course Search, Filter & Delete
 * ============================================================================
 * GET  ?q=...&category=...&level=... -> Returns matching courses as JSON
 * POST action=delete&course_id=...   -> Deletes an instructor's course via AJAX
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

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
// HANDLE GET: LIVE SEARCH, FILTER & PAGINATION
// ----------------------------------------------------------------------------
$q        = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? 'All');
$level    = trim($_GET['level'] ?? 'All');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 6; // Courses per page

$where  = ' WHERE 1=1';
$params = [];

if ($q !== '') {
    $where   .= ' AND (c.title LIKE ? OR c.partner_name LIKE ? OR c.description LIKE ?)';
    $like     = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($category !== '' && $category !== 'All') {
    $where   .= ' AND c.category = ?';
    $params[] = $category;
}

if ($level !== '' && $level !== 'All') {
    $where   .= ' AND c.level = ?';
    $params[] = $level;
}

// Total count for pagination metadata
$count_stmt = $pdo->prepare('SELECT COUNT(*) FROM courses c' . $where);
$count_stmt->execute($params);
$total_count = (int) $count_stmt->fetchColumn();
$total_pages = max(1, (int) ceil($total_count / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

$sql = 'SELECT c.id, c.title, c.partner_name, c.category, c.level, c.duration, c.price, c.thumbnail,
               COALESCE(AVG(r.rating), 0) AS avg_rating,
               COUNT(DISTINCT r.id) AS review_count
        FROM courses c
        LEFT JOIN reviews r ON r.course_id = c.id'
        . $where
        . ' GROUP BY c.id ORDER BY c.created_at DESC LIMIT ' . (int) $per_page . ' OFFSET ' . (int) $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

// Ensure every course thumbnail resolves to a real online photograph + check wishlist state
$wishlisted_ids = [];
if (is_logged_in()) {
    $w_stmt = $pdo->prepare('SELECT course_id FROM wishlists WHERE user_id = ?');
    $w_stmt->execute([(int) $_SESSION['user_id']]);
    $wishlisted_ids = array_map('intval', $w_stmt->fetchAll(PDO::FETCH_COLUMN));
}

foreach ($courses as &$item) {
    $item['thumbnail']  = resolve_course_image($item['thumbnail'] ?? '');
    $item['wishlisted'] = in_array((int) $item['id'], $wishlisted_ids, true);
}
unset($item);

echo json_encode([
    'success'     => true,
    'courses'     => $courses,
    'page'        => $page,
    'per_page'    => $per_page,
    'total_count' => $total_count,
    'total_pages' => $total_pages,
]);
