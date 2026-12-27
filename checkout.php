<?php
/**
 * ============================================================================
 * checkout.php
 * Custom Secure Coursera Payment Gateway & Checkout Flow (Zero External SDKs)
 * ============================================================================
 * Supports purchasing:
 *   1. Subscription Plans: checkout.php?plan=plus_monthly | plus_annual | teams_annual
 *   2. Individual Paid Courses: checkout.php?course_id=2
 *
 * Payment methods supported with client RegExp + server validation:
 *   - Credit / Debit Card (Live interactive card preview + brand detection)
 *   - PayPal Express Wallet
 *   - Mobile Wallet (JazzCash / EasyPaisa / Instant Mobile Pay)
 *   - Live AJAX Promo Code discounts (COURSERA50, PLUS20, STUDENT30, SCHOLAR100)
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
require_login();

$pdo     = get_db_connection();
$user_id = (int) $_SESSION['user_id'];

$plan_code = trim($_GET['plan'] ?? '');
$course_id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;
$plans     = get_subscription_plans();

$checkout_item = null;

if ($plan_code !== '' && isset($plans[$plan_code])) {
    $p = $plans[$plan_code];
    $checkout_item = [
        'type'     => 'subscription',
        'code'     => $p['code'],
        'id'       => 0,
        'title'    => $p['name'],
        'subtitle' => 'Coursera Subscription · ' . ucfirst($p['billing_cycle']),
        'price'    => (float) $p['price'],
        'photo'    => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=700&q=80',
        'perks'    => $p['features'],
    ];
} elseif ($course_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ? LIMIT 1');
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();

    if (!$course) {
        set_flash('error', 'Selected course was not found.');
        header('Location: index.php');
        exit;
    }

    // If course is already free, enroll directly
    if ((float) $course['price'] <= 0) {
        $ins = $pdo->prepare('INSERT IGNORE INTO enrollments (user_id, course_id, progress_percent, completed_lessons) VALUES (?, ?, 0, "")');
        $ins->execute([$user_id, $course_id]);
        set_flash('success', 'Enrolled in free course!');
        header('Location: course.php?id=' . $course_id);
        exit;
    }

    $checkout_item = [
        'type'     => 'course',
        'code'     => '',
        'id'       => (int) $course['id'],
        'title'    => $course['title'],
        'subtitle' => $course['partner_name'] . ' · ' . $course['category'] . ' (' . $course['duration'] . ')',
        'price'    => (float) $course['price'],
        'photo'    => resolve_course_image($course['thumbnail']),
        'perks'    => [
            'Full lifetime access to all HD video lectures',
            'Automatic video completion progress tracking',
            'Official verified Coursera completion certificate',
            '14-day refund satisfaction guarantee',
        ],
    ];
} else {
    header('Location: pricing.php');
    exit;
}

$page_title = 'Secure Checkout — ' . $checkout_item['title'] . ' | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main class="section-muted">
  <div class="container">
    <div class="checkout-header-bar">
      <div>
        <span class="section-kicker">256-BIT TLS ENCRYPTED PAYMENT GATEWAY</span>
        <h1 style="margin:4px 0 0;font-size:26px;">Complete your secure checkout</h1>
      </div>
      <div class="secure-lock-pill">
        <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
        <span>PCI-DSS Compliant Gateway</span>
      </div>
    </div>

    <div class="checkout-grid">
      <!-- LEFT COLUMN: MULTI-METHOD PAYMENT GATEWAY FORM -->
      <section class="card checkout-form-card">
        <h2 style="margin-top:0;font-size:20px;">1. Choose payment method</h2>

        <!-- Gateway Decline / Validation Error Alert Box -->
        <div id="gatewayErrorBanner" class="gateway-decline-alert" role="alert">
          <div class="gateway-decline-code" id="gatewayErrorCode">ERR_CARD_DECLINED</div>
          <div id="gatewayErrorText" style="font-weight:600;">Your payment could not be authorized.</div>
        </div>

        <!-- Payment Method Tabs -->
        <div class="gateway-tabs" role="tablist" aria-label="Payment gateway methods">
          <button type="button" class="gateway-tab active" data-method="card">
            <span>Credit / Debit Card</span>
            <small>Visa · MC · Amex</small>
          </button>
          <button type="button" class="gateway-tab" data-method="paypal">
            <span>PayPal Express</span>
            <small>Instant Wallet</small>
          </button>
          <button type="button" class="gateway-tab" data-method="mobile_wallet">
            <span>Mobile Wallet</span>
            <small>JazzCash · EasyPaisa</small>
          </button>
        </div>

        <form id="paymentGatewayForm" novalidate
              data-payment-type="<?php echo clean_output($checkout_item['type']); ?>"
              data-course-id="<?php echo (int) $checkout_item['id']; ?>"
              data-plan-code="<?php echo clean_output($checkout_item['code']); ?>"
              data-subtotal="<?php echo number_format($checkout_item['price'], 2, '.', ''); ?>">

          <input type="hidden" id="selected_gateway_method" name="gateway_method" value="card">
          <input type="hidden" id="applied_coupon_code" name="coupon_code" value="">

          <!-- METHOD A: INTERACTIVE CREDIT / DEBIT CARD PANEL -->
          <div class="gateway-panel active" id="panel_card">
            <!-- 1-Click Test Card Scenarios (Approved vs Bank Declines) -->
            <div class="test-cards-bar">
              <strong style="color:var(--text-dark);">Quick Gateway Test Scenarios (Click to auto-fill):</strong>
              <div class="test-cards-btns">
                <button type="button" class="test-card-chip" data-fill-card="4242 4242 4242 4242" data-fill-exp="08/29" data-fill-cvv="424">
                  &#10004; Approved Visa (4242)
                </button>
                <button type="button" class="test-card-chip chip-decline" data-fill-card="4000 0000 0000 9995" data-fill-exp="08/29" data-fill-cvv="321">
                  &#10007; Decline: Insufficient Funds
                </button>
                <button type="button" class="test-card-chip chip-decline" data-fill-card="4000 0000 0000 0069" data-fill-exp="08/29" data-fill-cvv="911">
                  &#10007; Decline: Bank Blocked
                </button>
                <button type="button" class="test-card-chip chip-decline" data-fill-card="4242 4242 4242 4242" data-fill-exp="01/23" data-fill-cvv="123">
                  &#10007; Expired Card (01/23)
                </button>
              </div>
            </div>

            <!-- Live Visual Credit Card Preview -->
            <div class="virtual-card-preview" id="virtualCardPreview">
              <div class="vcard-top">
                <span class="vcard-chip"></span>
                <span class="vcard-brand" id="vcardBrand">VISA</span>
              </div>
              <div class="vcard-number" id="vcardNumber">&bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; 4242</div>
              <div class="vcard-bottom">
                <div>
                  <small>CARDHOLDER</small>
                  <div id="vcardHolder"><?php echo clean_output(strtoupper($_SESSION['user_name'] ?? 'LEARNER NAME')); ?></div>
                </div>
                <div>
                  <small>EXPIRES</small>
                  <div id="vcardExpiry">12/29</div>
                </div>
              </div>
            </div>

            <div class="form-group">
              <label for="card_holder">Cardholder Full Name</label>
              <input
                type="text"
                id="card_holder"
                class="form-control"
                placeholder="Name on card"
                value="<?php echo clean_output($_SESSION['user_name'] ?? ''); ?>"
              >
              <span class="field-error"></span>
            </div>

            <div class="form-group">
              <label for="card_number">Card Number (16 Digits)</label>
              <input
                type="text"
                id="card_number"
                class="form-control"
                placeholder="4242 4242 4242 4242"
                maxlength="19"
                inputmode="numeric"
              >
              <span class="field-error"></span>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="card_expiry">Expiry Date (MM/YY)</label>
                <input
                  type="text"
                  id="card_expiry"
                  class="form-control"
                  placeholder="08/29"
                  maxlength="5"
                >
                <span class="field-error"></span>
              </div>

              <div class="form-group">
                <label for="card_cvv">Security Code (CVV)</label>
                <input
                  type="password"
                  id="card_cvv"
                  class="form-control"
                  placeholder="123"
                  maxlength="4"
                  inputmode="numeric"
                >
                <span class="field-error"></span>
              </div>
            </div>
          </div>

          <!-- METHOD B: PAYPAL EXPRESS PANEL -->
          <div class="gateway-panel" id="panel_paypal" style="display:none;">
            <div class="wallet-info-banner">
              <strong>PayPal Express Checkout</strong>
              <p style="margin:4px 0 0;font-size:13px;color:var(--text-muted);">
                Enter your PayPal email address to authorize instant payment without sharing card details.
              </p>
            </div>
            <div class="form-group">
              <label for="paypal_email">PayPal Account Email</label>
              <input
                type="email"
                id="paypal_email"
                class="form-control"
                placeholder="account@paypal-user.com"
                value="<?php echo clean_output($_SESSION['user_email'] ?? ''); ?>"
              >
              <span class="field-error"></span>
            </div>
          </div>

          <!-- METHOD C: MOBILE WALLET (JAZZCASH / EASYPAISA) PANEL -->
          <div class="gateway-panel" id="panel_mobile_wallet" style="display:none;">
            <div class="wallet-info-banner">
              <strong>Instant Mobile Wallet Gateway (JazzCash / EasyPaisa)</strong>
              <p style="margin:4px 0 0;font-size:13px;color:var(--text-muted);">
                Enter your 11-digit mobile wallet number and 4-digit MPIN to authorize the transaction.
              </p>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="wallet_phone">Mobile Number (03XXXXXXXXX)</label>
                <input
                  type="text"
                  id="wallet_phone"
                  class="form-control"
                  placeholder="03001234567"
                  maxlength="11"
                  inputmode="numeric"
                >
                <span class="field-error"></span>
              </div>
              <div class="form-group">
                <label for="wallet_mpin">4-Digit Wallet MPIN</label>
                <input
                  type="password"
                  id="wallet_mpin"
                  class="form-control"
                  placeholder="****"
                  maxlength="4"
                  inputmode="numeric"
                >
                <span class="field-error"></span>
              </div>
            </div>
          </div>

          <button type="submit" id="payNowSubmitBtn" class="btn btn-primary btn-block" style="padding:14px;font-size:16px;margin-top:8px;">
            Pay $<span id="payBtnAmountText"><?php echo number_format($checkout_item['price'], 2); ?></span> &amp; Unlock Access
          </button>

          <p style="font-size:12px;color:var(--text-muted);text-align:center;margin:12px 0 0;">
            Protected by 256-bit TLS encryption. Raw card numbers are never stored on our servers.
          </p>
        </form>
      </section>

      <!-- RIGHT COLUMN: ORDER SUMMARY & LIVE PROMO CODE ENGINE -->
      <aside class="card checkout-summary-card">
        <h2 style="margin-top:0;font-size:19px;">2. Order summary</h2>

        <div class="checkout-item-box">
          <img
            src="<?php echo clean_output($checkout_item['photo']); ?>"
            alt="<?php echo clean_output($checkout_item['title']); ?>"
            class="checkout-item-photo"
          >
          <div>
            <div style="font-weight:700;font-size:15px;line-height:1.35;"><?php echo clean_output($checkout_item['title']); ?></div>
            <div style="font-size:12px;color:var(--text-muted);margin-top:4px;"><?php echo clean_output($checkout_item['subtitle']); ?></div>
          </div>
        </div>

        <!-- Promo / Coupon Code Input -->
        <div class="coupon-box">
          <label for="couponInput" style="font-size:13px;font-weight:600;display:block;margin-bottom:6px;">
            Have a promo or scholarship code?
          </label>
          <div style="display:flex;gap:8px;">
            <input
              type="text"
              id="couponInput"
              class="form-control"
              placeholder="Try COURSERA50 or PLUS20"
              style="text-transform:uppercase;"
            >
            <button type="button" id="applyCouponBtn" class="btn btn-outline btn-sm">Apply</button>
          </div>
          <div id="couponFeedback" style="font-size:12px;margin-top:6px;"></div>
        </div>

        <!-- Price Breakdown -->
        <div class="price-breakdown">
          <div class="price-row">
            <span>Original Price</span>
            <strong>$<?php echo number_format($checkout_item['price'], 2); ?></strong>
          </div>
          <div class="price-row" id="discountRow" style="display:none;color:var(--success);">
            <span id="discountLabel">Promo Discount</span>
            <strong id="discountAmount">-$0.00</strong>
          </div>
          <div class="price-row total-row">
            <span>Total Due Today</span>
            <strong id="finalTotalText">$<?php echo number_format($checkout_item['price'], 2); ?></strong>
          </div>
        </div>

        <ul class="pricing-features" style="margin-top:16px;">
          <?php foreach ($checkout_item['perks'] as $perk): ?>
            <li>&#10004; <?php echo clean_output($perk); ?></li>
          <?php endforeach; ?>
        </ul>
      </aside>
    </div>
  </div>

  <!-- ANIMATED PAYMENT GATEWAY PROCESSING OVERLAY -->
  <div id="gatewayProcessingModal" class="gateway-modal-overlay" style="display:none;" role="dialog" aria-modal="true">
    <div class="gateway-modal-box">
      <div class="gateway-spinner" id="gatewaySpinner"></div>
      <h3 id="gatewayStageTitle" style="margin:16px 0 6px;">Connecting to Secure Gateway...</h3>
      <p id="gatewayStageSub" style="margin:0;font-size:14px;color:var(--text-muted);">
        Encrypting transaction payload via 256-bit TLS. Please do not close this tab.
      </p>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
