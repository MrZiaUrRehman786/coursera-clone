<?php
/**
 * ============================================================================
 * api/enroll.php
 * Asynchronous JSON Endpoint for Course Enrollments & Auto Video Progress
 * ============================================================================
 * Enforces payment gateway check on paid courses unless the user has either
 * completed a course purchase or holds an active Coursera Plus subscription.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

start_secure_session(true);
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please log in first.']);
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

$pdo       = get_db_connection();
$user_id   = (int) $_SESSION['user_id'];
$action    = $_POST['action'] ?? '';
$course_id = (int) ($_POST['course_id'] ?? 0);

if ($course_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid course ID.']);
    exit;
}

// 1. ENROLL IN COURSE (Verifies free price, active Coursera Plus, or prior purchase)
if ($action === 'enroll') {
    $c_stmt = $pdo->prepare('SELECT id, price FROM courses WHERE id = ? LIMIT 1');
    $c_stmt->execute([$course_id]);
    $course = $c_stmt->fetch();

    if (!$course) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Course not found.']);
        exit;
    }

    if ((float) $course['price'] > 0) {
        $active_sub = get_active_subscription($pdo, $user_id);
        $paid_stmt  = $pdo->prepare("SELECT id FROM payments WHERE user_id = ? AND course_id = ? AND status = 'succeeded' LIMIT 1");
        $paid_stmt->execute([$user_id, $course_id]);
        $has_paid   = (bool) $paid_stmt->fetch();

        if (!$active_sub && !$has_paid) {
            echo json_encode([
                'success'          => false,
                'requires_payment' => true,
                'checkout_url'     => 'checkout.php?course_id=' . $course_id,
                'error'            => 'Redirecting to secure checkout...',
            ]);
            exit;
        }
    }

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO enrollments (user_id, course_id, progress_percent, completed_lessons)
         VALUES (?, ?, 0, "")'
    );
    $stmt->execute([$user_id, $course_id]);

    echo json_encode(['success' => true, 'message' => 'Successfully enrolled in this course!']);
    exit;
}

// 2. UNENROLL FROM COURSE
if ($action === 'unenroll') {
    $stmt = $pdo->prepare('DELETE FROM enrollments WHERE user_id = ? AND course_id = ?');
    $stmt->execute([$user_id, $course_id]);

    echo json_encode(['success' => true, 'message' => 'You have unenrolled from this course.']);
    exit;
}

// 3. TOGGLE LESSON COMPLETION OR AUTO-MARK COMPLETE ON VIDEO FINISH
if ($action === 'toggle_lesson' || $action === 'mark_complete') {
    $lesson_id = (int) ($_POST['lesson_id'] ?? 0);
    if ($lesson_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid lesson ID.']);
        exit;
    }

    $enr = $pdo->prepare('SELECT id, completed_lessons FROM enrollments WHERE user_id = ? AND course_id = ? LIMIT 1');
    $enr->execute([$user_id, $course_id]);
    $enrollment = $enr->fetch();

    if (!$enrollment) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Please enroll in the course first.']);
        exit;
    }

    $completed = array_filter(array_map('intval', explode(',', (string) $enrollment['completed_lessons'])));

    if ($action === 'mark_complete') {
        if (!in_array($lesson_id, $completed, true)) {
            $completed[] = $lesson_id;
        }
    } else {
        if (in_array($lesson_id, $completed, true)) {
            $completed = array_values(array_diff($completed, [$lesson_id]));
        } else {
            $completed[] = $lesson_id;
        }
    }

    $total_stmt = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE course_id = ?');
    $total_stmt->execute([$course_id]);
    $total_lessons = max(1, (int) $total_stmt->fetchColumn());

    $progress      = (int) min(100, round((count($completed) / $total_lessons) * 100));
    $completed_str = implode(',', $completed);

    $upd = $pdo->prepare('UPDATE enrollments SET completed_lessons = ?, progress_percent = ? WHERE id = ?');
    $upd->execute([$completed_str, $progress, $enrollment['id']]);

    echo json_encode([
        'success'          => true,
        'progress_percent' => $progress,
        'completed_count'  => count($completed),
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Unknown action.']);
