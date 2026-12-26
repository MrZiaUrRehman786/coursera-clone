<?php
/**
 * ============================================================================
 * course.php
 * Course Detail Page, HTML5 Video Learning Room, Auto-Progress & Reviews CRUD
 * ============================================================================
 * Allows learners to:
 *   - View full course syllabus, instructor info, and learning outcomes
 *   - Enroll or unenroll dynamically via AJAX (api/enroll.php)
 *   - Watch HTML5 <video controls> lectures with live video progress bar
 *   - Automatically mark a lesson completed when the video finishes (and update
 *     the course progress bar in real time via AJAX)
 *   - Unlock a Verified Course Certificate card at 100% completion
 *   - Create, read, edit, and delete course reviews via AJAX (api/reviews.php)
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
$pdo = get_db_connection();

$course_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($course_id <= 0) {
    header('Location: index.php');
    exit;
}

// Fetch course details with instructor name & average rating (PDO prepared statement)
$stmt = $pdo->prepare(
    'SELECT c.*, u.full_name AS instructor_name, u.bio AS instructor_bio,
            COALESCE(AVG(r.rating), 0) AS avg_rating,
            COUNT(DISTINCT r.id) AS review_count,
            COUNT(DISTINCT e.id) AS enrolled_count
     FROM courses c
     JOIN users u ON u.id = c.instructor_id
     LEFT JOIN reviews r ON r.course_id = c.id
     LEFT JOIN enrollments e ON e.course_id = c.id
     WHERE c.id = ?
     GROUP BY c.id
     LIMIT 1'
);
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    set_flash('error', 'Course not found.');
    header('Location: index.php');
    exit;
}

// Fetch lessons for this course
$lesson_stmt = $pdo->prepare('SELECT * FROM lessons WHERE course_id = ? ORDER BY lesson_order ASC, id ASC');
$lesson_stmt->execute([$course_id]);
$lessons = $lesson_stmt->fetchAll();

// Check if current logged-in user is enrolled
$enrollment    = null;
$completed_ids = [];
if (is_logged_in()) {
    $enr_stmt = $pdo->prepare('SELECT * FROM enrollments WHERE user_id = ? AND course_id = ? LIMIT 1');
    $enr_stmt->execute([(int) $_SESSION['user_id'], $course_id]);
    $enrollment = $enr_stmt->fetch();

    if ($enrollment && !empty($enrollment['completed_lessons'])) {
        $completed_ids = array_map('intval', explode(',', $enrollment['completed_lessons']));
    }
}

// Fetch course reviews
$rev_stmt = $pdo->prepare(
    'SELECT r.*, u.full_name, u.avatar
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.course_id = ?
     ORDER BY r.created_at DESC'
);
$rev_stmt->execute([$course_id]);
$reviews = $rev_stmt->fetchAll();

// Parse "what_you_learn" bullet points (pipe-separated)
$learn_points = array_filter(array_map('trim', explode('|', $course['what_you_learn'])));

// Default active video & lesson metadata
$first_lesson_id = !empty($lessons) ? (int) $lessons[0]['id'] : 0;
$first_video     = !empty($lessons) ? $lessons[0]['video_file'] : $course['video_file'];
$first_title     = !empty($lessons) ? $lessons[0]['title'] : $course['title'] . ' - Course Preview';
$first_summary   = !empty($lessons) ? $lessons[0]['summary'] : $course['description'];

$page_title = $course['title'] . ' | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main>
  <!-- COURSE HERO BANNER -->
  <section class="course-banner">
    <div class="container">
      <!-- Coursera-Style Breadcrumb Navigation -->
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="index.php">Home</a>
        <span>&rsaquo;</span>
        <a href="index.php?category=<?php echo urlencode($course['category']); ?>"><?php echo clean_output($course['category']); ?></a>
        <span>&rsaquo;</span>
        <span><?php echo clean_output($course['title']); ?></span>
      </nav>
    </div>
    <div class="container course-banner-grid">
      <div>
        <span class="badge"><?php echo clean_output($course['partner_name']); ?> &middot; <?php echo clean_output($course['category']); ?></span>
        <h1><?php echo clean_output($course['title']); ?></h1>
        <p><?php echo clean_output($course['description']); ?></p>

        <div class="course-banner-meta">
          <span>&#9733; <strong><?php echo $course['review_count'] > 0 ? number_format((float) $course['avg_rating'], 1) : 'New'; ?></strong> (<?php echo (int) $course['review_count']; ?> reviews)</span>
          <span>&#127891; <?php echo (int) $course['enrolled_count']; ?> enrolled</span>
          <span>&#128200; <?php echo clean_output($course['level']); ?></span>
          <span>&#9201; <?php echo clean_output($course['duration']); ?></span>
        </div>

        <p style="font-size:14px;margin-bottom:20px;">
          Instructor: <strong><?php echo clean_output($course['instructor_name']); ?></strong>
        </p>

        <?php if (is_logged_in()): ?>
          <?php if ($enrollment): ?>
            <button
              type="button"
              id="enrollActionBtn"
              class="btn btn-secondary"
              data-course-id="<?php echo (int) $course['id']; ?>"
              data-action="unenroll"
            >
              &#10004; Enrolled (Click to Unenroll)
            </button>
          <?php else: ?>
            <button
              type="button"
              id="enrollActionBtn"
              class="btn btn-primary"
              style="background:#FFFFFF;color:#0056D2;"
              data-course-id="<?php echo (int) $course['id']; ?>"
              data-action="enroll"
            >
              Enroll for <?php echo clean_output(format_price($course['price'])); ?>
            </button>
          <?php endif; ?>
        <?php else: ?>
          <a href="login.php?auth_required=1" class="btn btn-primary" style="background:#FFFFFF;color:#0056D2;">
            Log In to Enroll (<?php echo clean_output(format_price($course['price'])); ?>)
          </a>
        <?php endif; ?>
      </div>

      <div class="course-banner-card">
        <img src="<?php echo clean_output($course['thumbnail']); ?>?v=2" alt="<?php echo clean_output($course['title']); ?>">
        <div class="course-banner-card-body">
          <div style="font-size:22px;font-weight:800;color:var(--primary);margin-bottom:6px;">
            <?php echo clean_output(format_price($course['price'])); ?>
          </div>
          <p style="color:var(--text-muted);font-size:13px;margin:0;">
            Includes <?php echo count($lessons); ?> video lessons, automatic video progress tracking, and community reviews.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- LEARNING ROOM: HTML5 VIDEO PLAYER + INTERACTIVE LESSON PLAYLIST -->
  <section class="section">
    <div class="container">
      <div class="learning-grid">
        <div>
          <h2 style="margin-top:0;">Course Lecture Video</h2>
          <div class="video-player-box">
            <video
              id="courseVideoPlayer"
              controls
              preload="metadata"
              poster="<?php echo clean_output($course['thumbnail']); ?>"
              data-course-id="<?php echo (int) $course['id']; ?>"
              data-lesson-id="<?php echo (int) $first_lesson_id; ?>"
              data-enrolled="<?php echo $enrollment ? '1' : '0'; ?>"
            >
              <source src="<?php echo clean_output($first_video); ?>" type="video/mp4">
              Your browser does not support HTML5 video.
            </video>

            <!-- Live Current-Video Playback Progress Bar -->
            <div class="video-watch-bar-wrap">
              <div class="video-watch-header">
                <span>Current Video Watch Progress</span>
                <strong id="videoWatchText">0% watched</strong>
              </div>
              <div class="progress-bar-track" style="margin:0;height:7px;background:rgba(255,255,255,0.2);">
                <div id="videoWatchFill" class="video-progress-fill" style="width:0%;"></div>
              </div>
            </div>
          </div>

          <div class="card">
            <h3 id="activeLessonTitle" style="margin-top:0;"><?php echo clean_output($first_title); ?></h3>
            <p id="activeLessonSummary" style="color:var(--text-muted);margin-bottom:0;"><?php echo clean_output($first_summary); ?></p>
          </div>

          <!-- WHAT YOU WILL LEARN -->
          <?php if (!empty($learn_points)): ?>
            <div class="card">
              <h3 style="margin-top:0;">What you'll learn</h3>
              <ul class="learn-list">
                <?php foreach ($learn_points as $point): ?>
                  <li>&#10004; <?php echo clean_output($point); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </div>

        <!-- SIDEBAR: AUTO-UPDATING PROGRESS BAR & SYLLABUS LESSONS -->
        <aside>
          <?php if ($enrollment): ?>
            <div class="card" style="margin-bottom:20px;">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong>Your Course Progress</strong>
                <span id="progressPercentText" style="font-size:13px;font-weight:700;color:var(--success);">
                  <?php echo (int) $enrollment['progress_percent']; ?>% Completed
                </span>
              </div>
              <div class="progress-bar-track">
                <div
                  id="progressBarFill"
                  class="progress-bar-fill"
                  style="width: <?php echo (int) $enrollment['progress_percent']; ?>%;"
                ></div>
              </div>
              <p style="font-size:12px;color:var(--text-muted);margin:6px 0 0;">
                Watch a video to completion (or toggle checkboxes) to update your progress automatically.
              </p>

              <!-- Verified Certificate Card (Reveals at 100% completion) -->
              <div
                id="certificateCard"
                class="certificate-card"
                style="<?php echo ((int) $enrollment['progress_percent'] >= 100) ? '' : 'display:none;'; ?>"
              >
                <img src="assets/images/certificate-badge.svg" alt="Course Completion Certificate">
                <strong style="display:block;font-size:16px;margin-bottom:4px;">Congratulations!</strong>
                <p style="font-size:13px;color:var(--text-muted-on-contrast);margin:0;">
                  You have completed 100% of <strong><?php echo clean_output($course['title']); ?></strong>.
                </p>
              </div>
            </div>
          <?php endif; ?>

          <h3 style="margin-top:0;">Course Syllabus (<?php echo count($lessons); ?> Lessons)</h3>
          <?php if (empty($lessons)): ?>
            <div class="card">
              <p style="margin:0;color:var(--text-muted);">No lessons added yet.</p>
            </div>
          <?php else: ?>
            <ul class="lesson-list">
              <?php foreach ($lessons as $idx => $lesson): ?>
                <?php $is_done = in_array((int) $lesson['id'], $completed_ids, true); ?>
                <li
                  class="lesson-item <?php echo $idx === 0 ? 'active' : ''; ?>"
                  data-lesson-id="<?php echo (int) $lesson['id']; ?>"
                  data-video="<?php echo clean_output($lesson['video_file']); ?>"
                  data-title="<?php echo clean_output($lesson['title']); ?>"
                  data-summary="<?php echo clean_output($lesson['summary'] ?: 'Watch this lecture to master the key concepts.'); ?>"
                >
                  <div class="lesson-left">
                    <?php if ($enrollment): ?>
                      <input
                        type="checkbox"
                        class="lesson-check"
                        id="lessonCheck_<?php echo (int) $lesson['id']; ?>"
                        data-course-id="<?php echo (int) $course['id']; ?>"
                        data-lesson-id="<?php echo (int) $lesson['id']; ?>"
                        <?php echo $is_done ? 'checked' : ''; ?>
                        title="Mark lesson completed"
                      >
                    <?php else: ?>
                      <span>&#9654;</span>
                    <?php endif; ?>
                    <div>
                      <div style="font-weight:600;font-size:14px;">
                        <?php echo ($idx + 1) . '. ' . clean_output($lesson['title']); ?>
                      </div>
                      <div style="font-size:12px;color:var(--text-muted);"><?php echo clean_output($lesson['duration']); ?></div>
                    </div>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </aside>
      </div>
    </div>
  </section>

  <!-- COURSE REVIEWS SECTION (COOL GRAY CONTRAST BAND, FULL AJAX CRUD) -->
  <section class="section-muted">
    <div class="container">
      <h2 style="margin-top:0;">Student Reviews (<?php echo count($reviews); ?>)</h2>

      <?php if (is_logged_in()): ?>
        <div class="card">
          <h3 style="margin-top:0;">Write or Update a Review</h3>
          <form id="reviewForm" data-course-id="<?php echo (int) $course['id']; ?>">
            <input type="hidden" id="review_id" value="">

            <div class="form-row">
              <div class="form-group">
                <label for="review_rating">Rating</label>
                <select id="review_rating" class="form-control">
                  <option value="5">5 Stars - Excellent</option>
                  <option value="4">4 Stars - Very Good</option>
                  <option value="3">3 Stars - Good</option>
                  <option value="2">2 Stars - Fair</option>
                  <option value="1">1 Star - Needs Improvement</option>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label for="review_comment">Your Review</label>
              <textarea id="review_comment" rows="3" class="form-control" placeholder="Share what you liked about this course..." required></textarea>
            </div>

            <button type="submit" id="reviewSubmitBtn" class="btn btn-primary btn-sm">Post Review</button>
          </form>
        </div>
      <?php else: ?>
        <p style="color:var(--text-muted);"><a href="login.php">Log in</a> to write a review for this course.</p>
      <?php endif; ?>

      <div id="reviewsList">
        <?php if (empty($reviews)): ?>
          <p style="color:var(--text-muted);">No reviews yet. Be the first to review this course!</p>
        <?php else: ?>
          <?php foreach ($reviews as $rev): ?>
            <article class="review-card">
              <div class="review-header">
                <div style="display:flex;align-items:center;gap:10px;">
                  <img src="<?php echo clean_output($rev['avatar'] ?: 'assets/images/default-avatar.svg'); ?>" alt="" class="nav-avatar">
                  <div>
                    <strong><?php echo clean_output($rev['full_name']); ?></strong>
                    <div style="font-size:12px;color:var(--text-muted);"><?php echo clean_output(date('M j, Y', strtotime($rev['created_at']))); ?></div>
                  </div>
                </div>
                <span class="rating-stars"><?php echo render_stars((float) $rev['rating']); ?></span>
              </div>
              <p style="margin:0;font-size:14px;"><?php echo nl2br(clean_output($rev['comment'])); ?></p>

              <?php if (is_logged_in() && (int) $_SESSION['user_id'] === (int) $rev['user_id']): ?>
                <div class="review-actions">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm edit-review-btn"
                    data-id="<?php echo (int) $rev['id']; ?>"
                    data-rating="<?php echo (int) $rev['rating']; ?>"
                    data-comment="<?php echo clean_output($rev['comment']); ?>"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm delete-review-btn"
                    data-id="<?php echo (int) $rev['id']; ?>"
                  >
                    Delete
                  </button>
                </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
