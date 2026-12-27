<?php
/**
 * ============================================================================
 * certificate.php
 * Official Printable Coursera Verified Course Certificate & Payment Receipt
 * ============================================================================
 * Modes:
 *   1. certificate.php?course_id=1    -> Verified Course Completion Certificate
 *   2. certificate.php?receipt=TXN-.. -> Official Payment Gateway Receipt
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
require_login();

$pdo        = get_db_connection();
$user_id    = (int) $_SESSION['user_id'];
$receipt_id = trim($_GET['receipt'] ?? '');
$course_id  = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;

$payment     = null;
$cert_course = null;

if ($receipt_id !== '') {
    $stmt = $pdo->prepare('SELECT * FROM payments WHERE transaction_ref = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$receipt_id, $user_id]);
    $payment = $stmt->fetch();
    if (!$payment) {
        set_flash('error', 'Payment receipt not found.');
        header('Location: my_learning.php');
        exit;
    }
} elseif ($course_id > 0) {
    $stmt = $pdo->prepare(
        'SELECT c.*, u.full_name AS instructor_name, e.progress_percent, e.enrolled_at
         FROM enrollments e
         JOIN courses c ON c.id = e.course_id
         JOIN users u ON u.id = c.instructor_id
         WHERE e.user_id = ? AND e.course_id = ?
         LIMIT 1'
    );
    $stmt->execute([$user_id, $course_id]);
    $cert_course = $stmt->fetch();

    if (!$cert_course || (int) $cert_course['progress_percent'] < 100) {
        set_flash('info', 'Complete 100% of the course lessons to unlock your verified certificate.');
        header('Location: course.php?id=' . $course_id);
        exit;
    }
} else {
    header('Location: my_learning.php');
    exit;
}

$page_title = $payment ? ('Payment Receipt ' . $payment['transaction_ref']) : ('Verified Certificate — ' . $cert_course['title']);
require_once __DIR__ . '/includes/header.php';
?>

<main class="section-muted">
  <div class="container" style="max-width:880px;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;" class="no-print">
      <a href="my_learning.php" class="btn btn-secondary btn-sm">&larr; Back to My Learning</a>
      <div style="display:flex;gap:10px;">
        <?php if ($payment && $payment['payment_type'] === 'course' && !empty($payment['course_id'])): ?>
          <a href="course.php?id=<?php echo (int) $payment['course_id']; ?>" class="btn btn-primary btn-sm">Start Learning Now &rarr;</a>
        <?php elseif ($payment && $payment['payment_type'] === 'subscription'): ?>
          <a href="index.php#catalogSection" class="btn btn-primary btn-sm">Explore Unlocked Catalog &rarr;</a>
        <?php endif; ?>
        <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">Print / Save PDF</button>
      </div>
    </div>

    <?php if ($payment): ?>
      <!-- OFFICIAL COURSERA PAYMENT GATEWAY RECEIPT -->
      <section class="card receipt-paper">
        <div class="receipt-top">
          <div>
            <div class="brand-logo"><span class="logo-word">coursera</span><sub class="logo-sub">clone</sub></div>
            <p style="margin:6px 0 0;font-size:13px;color:var(--text-muted);">Official Payment Gateway Receipt</p>
          </div>
          <div style="text-align:right;">
            <span class="receipt-paid-badge">PAID &amp; VERIFIED</span>
            <div style="font-size:13px;color:var(--text-muted);margin-top:6px;">
              <?php echo clean_output(date('F j, Y · g:i A', strtotime($payment['created_at']))); ?>
            </div>
          </div>
        </div>

        <div class="receipt-meta-grid">
          <div>
            <small>TRANSACTION REFERENCE</small>
            <strong><?php echo clean_output($payment['transaction_ref']); ?></strong>
          </div>
          <div>
            <small>BILLED TO</small>
            <strong><?php echo clean_output($_SESSION['user_name']); ?></strong>
            <div style="font-size:12px;color:var(--text-muted);"><?php echo clean_output($_SESSION['user_email']); ?></div>
          </div>
          <div>
            <small>PAYMENT METHOD</small>
            <strong>
              <?php echo clean_output(strtoupper($payment['card_brand'] ?: $payment['gateway_method'])); ?>
              <?php if (!empty($payment['card_last4'])): ?>
                &bull;&bull;&bull;&bull; <?php echo clean_output($payment['card_last4']); ?>
              <?php endif; ?>
            </strong>
          </div>
        </div>

        <table class="data-table" style="margin:22px 0;">
          <thead>
            <tr>
              <th>Description</th>
              <th>Type</th>
              <th style="text-align:right;">Amount</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong><?php echo clean_output($payment['item_title']); ?></strong></td>
              <td style="text-transform:capitalize;"><?php echo clean_output($payment['payment_type']); ?></td>
              <td style="text-align:right;">$<?php echo number_format((float) $payment['subtotal'], 2); ?></td>
            </tr>
            <?php if ((float) $payment['discount'] > 0): ?>
              <tr>
                <td>Promo Code Applied (<code><?php echo clean_output($payment['coupon_code']); ?></code>)</td>
                <td>Discount</td>
                <td style="text-align:right;color:var(--success);">-$<?php echo number_format((float) $payment['discount'], 2); ?></td>
              </tr>
            <?php endif; ?>
            <tr>
              <td colspan="2" style="text-align:right;"><strong>Total Charged (USD)</strong></td>
              <td style="text-align:right;font-size:18px;"><strong>$<?php echo number_format((float) $payment['amount_paid'], 2); ?></strong></td>
            </tr>
          </tbody>
        </table>

        <p style="font-size:12px;color:var(--text-muted);margin:0;">
          Thank you for learning with Coursera Clone. Keep this receipt for your academic or reimbursement records.
        </p>
      </section>
    <?php else: ?>
      <!-- OFFICIAL VERIFIED COURSE COMPLETION CERTIFICATE -->
      <section class="official-certificate-frame">
        <div class="official-certificate-inner">
          <div class="cert-header-row">
            <div>
              <div class="cert-partner-title"><?php echo clean_output($cert_course['partner_name']); ?></div>
              <div class="cert-sub">ONLINE CREDENTIAL &amp; CONTINUING EDUCATION</div>
            </div>
            <div class="brand-logo"><span class="logo-word">coursera</span><sub class="logo-sub">clone</sub></div>
          </div>

          <div class="cert-body-center">
            <div class="cert-date-line"><?php echo clean_output(date('F j, Y')); ?></div>
            <h1 class="cert-learner-name"><?php echo clean_output($_SESSION['user_name']); ?></h1>
            <p class="cert-statement">has successfully completed 100% of the curriculum and video assessments for</p>
            <h2 class="cert-course-name"><?php echo clean_output($cert_course['title']); ?></h2>
            <p class="cert-statement">
              an online non-credit <?php echo clean_output($cert_course['level']); ?> program authorized by
              <strong><?php echo clean_output($cert_course['partner_name']); ?></strong> and offered through Coursera.
            </p>
          </div>

          <div class="cert-footer-row">
            <div class="cert-sig-block">
              <div class="cert-signature-script"><?php echo clean_output($cert_course['instructor_name']); ?></div>
              <div class="cert-sig-line"></div>
              <small>Lead Instructor, <?php echo clean_output($cert_course['partner_name']); ?></small>
            </div>

            <div class="cert-seal-badge">
              <span>VERIFIED</span>
              <strong>COURSERA</strong>
              <small><?php echo date('Y'); ?></small>
            </div>

            <div class="cert-verify-id">
              <small>CERTIFICATE ID</small>
              <code>CERT-CRS-<?php echo (int) $cert_course['id'] . '-' . $user_id . '-' . substr(md5($cert_course['title'] . $user_id), 0, 6); ?></code>
            </div>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
