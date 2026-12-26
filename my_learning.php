<?php
/**
 * ============================================================================
 * my_learning.php
 * Student Learning Dashboard
 * ============================================================================
 * Displays all courses the logged-in user is enrolled in, along with their
 * progress bars and quick links to resume watching video lectures.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
require_login();

$pdo     = get_db_connection();
$user_id = (int) $_SESSION['user_id'];

// Fetch all courses the student is enrolled in (PDO prepared statement)
$stmt = $pdo->prepare(
    'SELECT c.*, e.progress_percent, e.enrolled_at
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     WHERE e.user_id = ?
     ORDER BY e.enrolled_at DESC'
);
$stmt->execute([$user_id]);
$enrolled_courses = $stmt->fetchAll();

$page_title = 'My Learning | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container section">
  <div class="section-header">
    <div>
      <h1 class="section-title">My Learning</h1>
      <p class="section-subtitle">
        Welcome back, <?php echo clean_output($_SESSION['user_name']); ?>. Keep building your skills!
      </p>
    </div>
    <a href="index.php" class="btn btn-outline btn-sm">Browse More Courses</a>
  </div>

  <?php if (empty($enrolled_courses)): ?>
    <div class="empty-state">
      <h3>You haven't enrolled in any courses yet</h3>
      <p>Explore our catalog of courses from top universities and companies to get started.</p>
      <a href="index.php" class="btn btn-primary" style="margin-top:10px;">Explore Catalog</a>
    </div>
  <?php else: ?>
    <div class="course-grid">
      <?php foreach ($enrolled_courses as $course): ?>
        <article class="course-card">
          <a href="course.php?id=<?php echo (int) $course['id']; ?>" class="course-thumb-wrap">
            <img src="<?php echo clean_output($course['thumbnail']); ?>" alt="<?php echo clean_output($course['title']); ?>" class="course-thumb">
            <span class="course-price-badge"><?php echo (int) $course['progress_percent']; ?>% Done</span>
          </a>

          <div class="course-body">
            <div class="course-partner"><?php echo clean_output($course['partner_name']); ?></div>
            <h3 class="course-title">
              <a href="course.php?id=<?php echo (int) $course['id']; ?>">
                <?php echo clean_output($course['title']); ?>
              </a>
            </h3>

            <div style="margin:8px 0 14px;">
              <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text-muted);">
                <span>Course Progress</span>
                <strong><?php echo (int) $course['progress_percent']; ?>%</strong>
              </div>
              <div class="progress-bar-track">
                <div class="progress-bar-fill" style="width: <?php echo (int) $course['progress_percent']; ?>%;"></div>
              </div>
            </div>

            <div class="course-meta">
              <span style="font-size:12px;">Enrolled <?php echo clean_output(date('M j, Y', strtotime($course['enrolled_at']))); ?></span>
              <a href="course.php?id=<?php echo (int) $course['id']; ?>" class="btn btn-primary btn-sm">Continue</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
