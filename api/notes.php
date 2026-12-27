<?php
/**
 * ============================================================================
 * api/notes.php
 * Asynchronous JSON Endpoint for Timestamped Video Lecture Notes CRUD
 * ============================================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

start_secure_session(true);
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please log in to save lecture notes.']);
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

$pdo     = get_db_connection();
$user_id = (int) $_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

if ($action === 'create') {
    $course_id = (int) ($_POST['course_id'] ?? 0);
    $lesson_id = (int) ($_POST['lesson_id'] ?? 0);
    $timestamp = max(0, (int) ($_POST['video_timestamp'] ?? 0));
    $note_text = trim($_POST['note_text'] ?? '');

    if ($course_id <= 0 || strlen($note_text) < 2) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Please enter a note before saving.']);
        exit;
    }

    $ins = $pdo->prepare(
        'INSERT INTO lesson_notes (user_id, course_id, lesson_id, video_timestamp, note_text)
         VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([$user_id, $course_id, $lesson_id, $timestamp, $note_text]);
    $note_id = (int) $pdo->lastInsertId();

    $mins = floor($timestamp / 60);
    $secs = $timestamp % 60;

    echo json_encode([
        'success'        => true,
        'note_id'        => $note_id,
        'timestamp'      => $timestamp,
        'formatted_time' => sprintf('%02d:%02d', $mins, $secs),
        'note_text'      => $note_text,
        'message'        => 'Lecture note saved at ' . sprintf('%02d:%02d', $mins, $secs) . '!',
    ]);
    exit;
}

if ($action === 'delete') {
    $note_id = (int) ($_POST['note_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM lesson_notes WHERE id = ? AND user_id = ?');
    $del->execute([$note_id, $user_id]);

    echo json_encode(['success' => true, 'message' => 'Note deleted.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Unknown note action.']);
