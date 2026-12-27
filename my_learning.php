<?php
/**
 * ============================================================================
 * my_learning.php
 * Coursera Learner Hub — Enrolled Courses, Wishlist, Subscriptions & Receipts
 * ============================================================================
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
require_login();

$pdo     = get_db_connection();
$user_id = (int) $_SESSION['user_id'];

// 1. Enrolled courses
$stmt = $pdo->prepare(
    'SELECT c.*, e.progress_percent, e.enrolled_at
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     WHERE e.user_id = ?
     ORDER BY e.enrolled_at DESC'
);
$stmt->execute([$user_id]);
$enrolled_courses = $stmt->fetchAll();

// 2. Saved / Wishlisted courses
$w_stmt = $pdo->prepare(
    'SELECT c.*, w.created_at AS saved_at
     FROM wishlists w
     JOIN courses c ON c.id = w.course_id
     WHERE w.user_id = ?
     ORDER BY w.created_at DESC'
);
$w_stmt->execute([$user_id]);
$saved_courses = $w_stmt->fetchAll();

// 3. Active subscription & payment history
$active_sub = get_active_subscription($pdo, $user_id);

$p_stmt = $pdo->prepare('SELECT * FROM payments WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
$p_stmt->execute([$user_id]);
$payments = $p_stmt->fetchAll();

$page_title = 'My Learning, Subscriptions & Billing | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container section">
  <div class="section-header">
    <div>
      <h1 class="section-title">My Learning</h1>
      <p class="section-subtitle">
        Welcome back, <?php echo clean_output($_SESSION['user_name']); ?>. Track your courses, certificates, saved wishlist, and billing.
      </p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <?php if (!$active_sub): ?>
        <a href="pricing.php" class="btn btn-primary btn-sm">Upgrade to Coursera Plus</a>
      <?php endif; ?>
      <a href="index.php#catalogSection" class="btn btn-outline btn-sm">Browse Catalog</a>
    </div>
  </div>

  <!-- ACTIVE SUBSCRIPTION BANNER -->
  <?php if ($active_sub): ?>
    <section class="card" style="border-left:5px solid var(--primary);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
      <div>
        <span class="plus-tag" style="margin-bottom:6px;display:inline-block;">ACTIVE SUBSCRIPTION</span>
        <h2 style="margin:0;font-size:20px;"><?php echo clean_output($active_sub['plan_name']); ?></h2>
        <p style="margin:4px 0 0;font-size:13px;color:var(--text-muted);">
          Unlimited catalog access active through <strong><?php echo clean_output(date('F j, Y', strtotime($active_sub['expires_at']))); ?></strong>.
        </p>
      </div>
      <button
        type="button"
        id="cancelSubBtn"
        class="btn btn-secondary btn-sm"
        data-subscription-id="<?php echo (int) $active_sub['id']; ?>"
      >
        Cancel Auto-Renewal
      </button>
    </section>
  <?php endif; ?>

  <!-- 1. ENROLLED COURSES -->
  <h2 style="margin-top:8px;font-size:22px;">In Progress &amp; Completed (<?php echo count($enrolled_courses); ?>)</h2>
  <?php if (empty($enrolled_courses)): ?>
    <div class="empty-state" style="margin-bottom:36px;">
      <h3>You haven&apos;t enrolled in any courses yet</h3>
      <p>Explore our catalog of courses from Google, Meta, Stanford, and IBM to begin learning.</p>
      <a href="index.php#catalogSection" class="btn btn-primary" style="margin-top:10px;">Explore Catalog</a>
    </div>
  <?php else: ?>
    <div class="course-grid" style="margin-bottom:44px;">
      <?php foreach ($enrolled_courses as $course): ?>
        <article class="course-card">
          <a href="course.php?id=<?php echo (int) $course['id']; ?>" class="course-thumb-wrap img-skeleton-wrap">
            <img
              src="<?php echo clean_output(resolve_course_image($course['thumbnail'])); ?>"
              alt="<?php echo clean_output($course['title']); ?>"
              class="course-thumb lazy-fade-img"
              loading="lazy"
            >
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
              <?php if ((int) $course['progress_percent'] >= 100): ?>
                <a href="certificate.php?course_id=<?php echo (int) $course['id']; ?>" class="btn btn-outline btn-sm">Certificate</a>
              <?php else: ?>
                <span style="font-size:12px;">Enrolled <?php echo clean_output(date('M j', strtotime($course['enrolled_at']))); ?></span>
              <?php endif; ?>
              <a href="course.php?id=<?php echo (int) $course['id']; ?>" class="btn btn-primary btn-sm">Continue</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- 2. SAVED / WISHLISTED COURSES -->
  <section id="savedSection" style="margin-bottom:44px;">
    <h2 style="font-size:22px;">Saved Wishlist (<?php echo count($saved_courses); ?>)</h2>
    <?php if (empty($saved_courses)): ?>
      <div class="card" style="color:var(--text-muted);font-size:14px;">
        Click the heart icon (&#9825;) on any catalog course card to bookmark it here for later.
      </div>
    <?php else: ?>
      <div class="course-grid">
        <?php foreach ($saved_courses as $sc): ?>
          <article class="course-card">
            <div class="course-thumb-wrap img-skeleton-wrap">
              <a href="course.php?id=<?php echo (int) $sc['id']; ?>" class="course-thumb-link">
                <img
                  src="<?php echo clean_output(resolve_course_image($sc['thumbnail'])); ?>"
                  alt="<?php echo clean_output($sc['title']); ?>"
                  class="course-thumb lazy-fade-img"
                  loading="lazy"
                >
              </a>
              <span class="course-price-badge"><?php echo clean_output(format_price($sc['price'])); ?></span>
              <button
                type="button"
                class="wishlist-heart-btn saved"
                data-course-id="<?php echo (int) $sc['id']; ?>"
                title="Remove from Wishlist"
              >&#9829;</button>
            </div>
            <div class="course-body">
              <div class="course-partner"><?php echo clean_output($sc['partner_name']); ?></div>
              <h3 class="course-title">
                <a href="course.php?id=<?php echo (int) $sc['id']; ?>"><?php echo clean_output($sc['title']); ?></a>
              </h3>
              <div class="course-meta">
                <span><?php echo clean_output($sc['level']); ?></span>
                <a href="course.php?id=<?php echo (int) $sc['id']; ?>" class="btn btn-outline btn-sm">View Course</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- 3. BILLING & PAYMENT GATEWAY RECEIPTS -->
  <section id="billingSection">
    <h2 style="font-size:22px;">Billing &amp; Payment Receipts (<?php echo count($payments); ?>)</h2>
    <div class="card data-table-wrap">
      <?php if (empty($payments)): ?>
        <p style="margin:0;color:var(--text-muted);font-size:14px;">
          No payment transactions yet. Purchases of Coursera Plus or paid courses appear here with printable receipts.
        </p>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Reference</th>
              <th>Item</th>
              <th>Method</th>
              <th>Paid</th>
              <th>Date</th>
              <th>Receipt</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($payments as $pay): ?>
              <tr>
                <td><code><?php echo clean_output($pay['transaction_ref']); ?></code></td>
                <td><strong><?php echo clean_output($pay['item_title']); ?></strong></td>
                <td>
                  <?php echo clean_output(strtoupper($pay['card_brand'] ?: $pay['gateway_method'])); ?>
                  <?php if (!empty($pay['card_last4'])): ?>
                    &bull;&bull;&bull;&bull; <?php echo clean_output($pay['card_last4']); ?>
                  <?php endif; ?>
                </td>
                <td><strong>$<?php echo number_format((float) $pay['amount_paid'], 2); ?></strong></td>
                <td><?php echo clean_output(date('M j, Y', strtotime($pay['created_at']))); ?></td>
                <td>
                  <a href="certificate.php?receipt=<?php echo urlencode($pay['transaction_ref']); ?>" class="btn btn-outline btn-sm">
                    View Receipt
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
