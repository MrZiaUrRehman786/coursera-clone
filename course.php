<?php
/**
 * ============================================================================
 * course.php
 * Coursera Learning Room — Video Skeleton Loader, Speed Controls, Notes & Checkout
 * ============================================================================
 * Features:
 *   - Real online photography banner & instructor portrait
 *   - Smart Payment Gateway / Coursera Plus / Free enrollment routing
 *   - HTML5 <video controls> with animated Video Skeleton Loader while buffering
 *   - Playback speed selector (0.75x - 2x) & Auto-Advance to Next Lesson toggle
 *   - Timestamped Personal Lecture Notes (AJAX Create, Seek-to-Second, Delete)
 *   - Official Printable Certificate unlock link at 100% completion
 *   - Student Reviews CRUD via AJAX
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

// Fetch course details with instructor info & ratings
$stmt = $pdo->prepare(
    'SELECT c.*, u.full_name AS instructor_name, u.bio AS instructor_bio, u.avatar AS instructor_avatar,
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

$course_photo = resolve_course_image($course['thumbnail']);

// Fetch lessons
$lesson_stmt = $pdo->prepare('SELECT * FROM lessons WHERE course_id = ? ORDER BY lesson_order ASC, id ASC');
$lesson_stmt->execute([$course_id]);
$lessons = $lesson_stmt->fetchAll();

// User state: enrollment, active subscription, wishlist, and personal notes
$enrollment    = null;
$completed_ids = [];
$active_sub    = null;
$is_wishlisted = false;
$user_notes    = [];

if (is_logged_in()) {
    $uid = (int) $_SESSION['user_id'];

    $enr_stmt = $pdo->prepare('SELECT * FROM enrollments WHERE user_id = ? AND course_id = ? LIMIT 1');
    $enr_stmt->execute([$uid, $course_id]);
    $enrollment = $enr_stmt->fetch();

    if ($enrollment && !empty($enrollment['completed_lessons'])) {
        $completed_ids = array_map('intval', explode(',', $enrollment['completed_lessons']));
    }

    $active_sub = get_active_subscription($pdo, $uid);

    $w_stmt = $pdo->prepare('SELECT id FROM wishlists WHERE user_id = ? AND course_id = ? LIMIT 1');
    $w_stmt->execute([$uid, $course_id]);
    $is_wishlisted = (bool) $w_stmt->fetch();

    $n_stmt = $pdo->prepare(
        'SELECT n.*, l.title AS lesson_title
         FROM lesson_notes n
         LEFT JOIN lessons l ON l.id = n.lesson_id
         WHERE n.user_id = ? AND n.course_id = ?
         ORDER BY n.created_at DESC'
    );
    $n_stmt->execute([$uid, $course_id]);
    $user_notes = $n_stmt->fetchAll();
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

$learn_points    = array_filter(array_map('trim', explode('|', $course['what_you_learn'])));
$first_lesson_id = !empty($lessons) ? (int) $lessons[0]['id'] : 0;
$first_video     = !empty($lessons) ? $lessons[0]['video_file'] : $course['video_file'];
$first_title     = !empty($lessons) ? $lessons[0]['title'] : $course['title'] . ' - Course Preview';
$first_summary   = !empty($lessons) ? $lessons[0]['summary'] : $course['description'];
$is_paid_course  = ((float) $course['price'] > 0);

$page_title = $course['title'] . ' | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main>
  <!-- COURSE HERO BANNER -->
  <section class="course-banner">
    <div class="container">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="index.php">Home</a>
        <span>&rsaquo;</span>
        <a href="index.php?category=<?php echo urlencode($course['category']); ?>#catalogSection"><?php echo clean_output($course['category']); ?></a>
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
          <span>&#9733; <strong><?php echo $course['review_count'] > 0 ? number_format((float) $course['avg_rating'], 1) : '4.8'; ?></strong> (<?php echo (int) $course['review_count']; ?> reviews)</span>
          <span><strong><?php echo number_format(1240 + (int) $course['enrolled_count']); ?></strong> already enrolled</span>
          <span><?php echo clean_output($course['level']); ?> Level</span>
          <span><?php echo clean_output($course['duration']); ?></span>
        </div>

        <div style="display:flex;align-items:center;gap:10px;margin-bottom:22px;">
          <img
            src="<?php echo clean_output(resolve_avatar_image($course['instructor_avatar'])); ?>"
            alt="<?php echo clean_output($course['instructor_name']); ?>"
            style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,0.5);"
          >
          <span style="font-size:14px;">Taught by <strong><?php echo clean_output($course['instructor_name']); ?></strong></span>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
          <?php if (is_logged_in()): ?>
            <?php if ($enrollment): ?>
              <button
                type="button"
                id="enrollActionBtn"
                class="btn btn-secondary"
                data-course-id="<?php echo (int) $course['id']; ?>"
                data-action="unenroll"
              >
                &#10004; Enrolled (Unenroll)
              </button>
            <?php elseif (!$is_paid_course || $active_sub): ?>
              <button
                type="button"
                id="enrollActionBtn"
                class="btn btn-primary"
                style="background:#FFFFFF;color:#0056D2;"
                data-course-id="<?php echo (int) $course['id']; ?>"
                data-action="enroll"
              >
                <?php echo $active_sub && $is_paid_course ? 'Enroll Free with Coursera Plus' : 'Enroll for Free'; ?>
              </button>
            <?php else: ?>
              <a
                href="checkout.php?course_id=<?php echo (int) $course['id']; ?>"
                class="btn btn-primary"
                style="background:#FFFFFF;color:#0056D2;"
              >
                Buy Course &mdash; <?php echo clean_output(format_price($course['price'])); ?>
              </a>
              <a href="pricing.php" class="btn hero-ghost-btn">
                Or Included with Coursera Plus
              </a>
            <?php endif; ?>

            <button
              type="button"
              class="btn hero-ghost-btn wishlist-toggle-inline <?php echo $is_wishlisted ? 'saved' : ''; ?>"
              data-course-id="<?php echo (int) $course['id']; ?>"
            >
              <?php echo $is_wishlisted ? '&#9829; Saved' : '&#9825; Save Course'; ?>
            </button>
          <?php else: ?>
            <a
              href="<?php echo $is_paid_course ? ('checkout.php?course_id=' . (int) $course['id']) : 'login.php?auth_required=1'; ?>"
              class="btn btn-primary"
              style="background:#FFFFFF;color:#0056D2;"
            >
              Enroll Now (<?php echo clean_output(format_price($course['price'])); ?>)
            </a>
            <a href="pricing.php" class="btn hero-ghost-btn">Try Coursera Plus</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="course-banner-card">
        <div class="img-skeleton-wrap">
          <img
            src="<?php echo clean_output($course_photo); ?>"
            alt="<?php echo clean_output($course['title']); ?>"
            class="lazy-fade-img"
          >
        </div>
        <div class="course-banner-card-body">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <span style="font-size:24px;font-weight:800;color:var(--primary);">
              <?php echo clean_output(format_price($course['price'])); ?>
            </span>
            <?php if ($active_sub && $is_paid_course): ?>
              <span class="plus-tag">INCLUDED IN PLUS</span>
            <?php endif; ?>
          </div>
          <p style="color:var(--text-muted);font-size:13px;margin:0;">
            <?php echo count($lessons); ?> HD video lectures &middot; Timestamped notes &middot; Official shareable certificate upon 100% completion.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- LEARNING ROOM: VIDEO PLAYER WITH SKELETON LOADER + SYLLABUS + NOTES -->
  <section class="section">
    <div class="container">
      <div class="learning-grid">
        <div>
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <h2 style="margin:0;">Course Lecture Studio</h2>

            <!-- Playback Speed & Auto-Next Controls -->
            <div class="video-controls-bar">
              <label for="videoSpeedSelect" style="font-size:12px;font-weight:700;color:var(--text-muted);">Speed:</label>
              <select id="videoSpeedSelect" class="speed-select" aria-label="Video playback speed">
                <option value="0.75">0.75x</option>
                <option value="1" selected>1.0x</option>
                <option value="1.25">1.25x</option>
                <option value="1.5">1.5x</option>
                <option value="2">2.0x</option>
              </select>
              <label style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;cursor:pointer;">
                <input type="checkbox" id="autoNextToggle" checked>
                <span>Auto-Next</span>
              </label>
            </div>
          </div>

          <div class="video-player-box" id="videoPlayerContainer">
            <!-- ANIMATED VIDEO SKELETON SHIMMER OVERLAY (Hides automatically when video is ready) -->
            <div class="video-skeleton-overlay" id="videoSkeletonLoader" aria-hidden="true">
              <div class="video-skeleton-shimmer"></div>
              <div class="video-skeleton-center">
                <div class="video-skeleton-ring"></div>
                <span>Buffering HD Lecture Stream...</span>
              </div>
              <div class="video-skeleton-controls-mock">
                <div class="vsk-bar"></div>
              </div>
            </div>

            <video
              id="courseVideoPlayer"
              controls
              preload="metadata"
              poster="<?php echo clean_output($course_photo); ?>"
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
                <span>Current Lecture Watch Progress</span>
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

          <!-- TIMESTAMPED PERSONAL LECTURE NOTES (AJAX CRUD) -->
          <?php if (is_logged_in()): ?>
            <div class="card">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h3 style="margin:0;">Timestamped Lecture Notes</h3>
                <span style="font-size:12px;color:var(--text-muted);">Click any timestamp to jump video</span>
              </div>

              <form id="lectureNoteForm" data-course-id="<?php echo (int) $course['id']; ?>" style="display:flex;gap:10px;margin-bottom:16px;">
                <input
                  type="text"
                  id="lectureNoteInput"
                  class="form-control"
                  placeholder="Save a key takeaway at the current video timestamp..."
                  required
                >
                <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap;">+ Save Note</button>
              </form>

              <div id="lectureNotesList">
                <?php if (empty($user_notes)): ?>
                  <p id="emptyNotesMsg" style="font-size:13px;color:var(--text-muted);margin:0;">
                    No notes saved yet for this course. Pause or type while watching to bookmark moments!
                  </p>
                <?php else: ?>
                  <?php foreach ($user_notes as $note): ?>
                    <?php
                      $ts   = (int) $note['video_timestamp'];
                      $fmt  = sprintf('%02d:%02d', floor($ts / 60), $ts % 60);
                    ?>
                    <div class="note-item" data-note-id="<?php echo (int) $note['id']; ?>">
                      <button type="button" class="note-time-pill" data-seek="<?php echo $ts; ?>">
                        &#9654; <?php echo clean_output($fmt); ?>
                      </button>
                      <div class="note-content"><?php echo clean_output($note['note_text']); ?></div>
                      <button type="button" class="note-del-btn" data-note-id="<?php echo (int) $note['id']; ?>" aria-label="Delete note">&times;</button>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- WHAT YOU WILL LEARN -->
          <?php if (!empty($learn_points)): ?>
            <div class="card">
              <h3 style="margin-top:0;">What you&apos;ll learn</h3>
              <ul class="learn-list">
                <?php foreach ($learn_points as $point): ?>
                  <li>&#10004; <?php echo clean_output($point); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </div>

        <!-- SIDEBAR: AUTO-UPDATING PROGRESS BAR, CERTIFICATE & SYLLABUS -->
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
                Progress updates automatically as each lecture finishes playing.
              </p>

              <!-- Verified Printable Certificate Card (Zero SVG illustrations) -->
              <div
                id="certificateCard"
                class="certificate-card"
                style="<?php echo ((int) $enrollment['progress_percent'] >= 100) ? '' : 'display:none;'; ?>"
              >
                <div class="cert-mini-photo-wrap">
                  <img
                    src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=600&q=80"
                    alt="University Graduation Credential"
                    style="width:100%;height:110px;object-fit:cover;border-radius:8px;margin-bottom:12px;"
                  >
                </div>
                <strong style="display:block;font-size:16px;margin-bottom:4px;">Verified Certificate Unlocked!</strong>
                <p style="font-size:13px;color:var(--text-muted-on-contrast);margin:0 0 12px;">
                  You completed 100% of <strong><?php echo clean_output($course['title']); ?></strong>.
                </p>
                <a href="certificate.php?course_id=<?php echo (int) $course['id']; ?>" class="btn btn-primary btn-sm btn-block">
                  View &amp; Download Official Certificate
                </a>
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

  <!-- COURSE REVIEWS SECTION -->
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
                  <img src="<?php echo clean_output(resolve_avatar_image($rev['avatar'])); ?>" alt="" class="nav-avatar">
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
