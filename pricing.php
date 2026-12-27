<?php
/**
 * ============================================================================
 * pricing.php
 * Coursera Plus & Subscription Plans Comparison Page
 * ============================================================================
 * Features:
 *   - Real online photography hero banner
 *   - Interactive Monthly / Annual Coursera Plus billing toggle
 *   - 3 subscription tiers connected directly to checkout.php payment gateway
 *   - Full feature comparison matrix & interactive FAQ accordion
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
$pdo        = get_db_connection();
$plans      = get_subscription_plans();
$active_sub = is_logged_in() ? get_active_subscription($pdo, (int) $_SESSION['user_id']) : null;

$page_title = 'Coursera Plus & Subscription Plans | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main>
  <!-- PRICING HERO BANNER WITH REAL PHOTOGRAPHY -->
  <section class="pricing-hero">
    <div class="container pricing-hero-grid">
      <div>
        <span class="plus-pill-sm" style="margin-bottom:14px;display:inline-block;">COURSERA PLUS</span>
        <h1>Unlimited access to 7,000+ world-class courses</h1>
        <p>
          Invest in your career with one flexible subscription. Learn from Google, Meta, Stanford, IBM, Yale, and DeepLearning.AI — and earn unlimited verified certificates at your own pace.
        </p>

        <?php if ($active_sub): ?>
          <div class="alert alert-success" style="max-width:520px;margin-top:18px;">
            <span>
              &#10004; Your <strong><?php echo clean_output($active_sub['plan_name']); ?></strong> plan is active until
              <strong><?php echo clean_output(date('M j, Y', strtotime($active_sub['expires_at']))); ?></strong>.
            </span>
          </div>
        <?php else: ?>
          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:22px;">
            <a href="checkout.php?plan=plus_annual" class="btn btn-primary" style="background:#FFFFFF;color:#0056D2;">
              Get Annual Plan (Save $309)
            </a>
            <a href="checkout.php?plan=plus_monthly" class="btn hero-ghost-btn">
              Start Monthly ($59/mo)
            </a>
          </div>
        <?php endif; ?>
      </div>

      <div class="img-skeleton-wrap pricing-hero-photo-box">
        <img
          src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=950&q=85"
          alt="Learners studying with Coursera Plus"
          class="pricing-hero-photo lazy-fade-img"
        >
      </div>
    </div>
  </section>

  <!-- SUBSCRIPTION PLANS CARDS -->
  <section class="section-muted">
    <div class="container">
      <div style="text-align:center;max-width:660px;margin:0 auto 28px;">
        <h2 class="section-title">Select your learning plan</h2>
        <p class="section-subtitle">Tip: Apply promo code <code>COURSERA50</code> at checkout for 50% off your first billing cycle.</p>

        <div class="billing-toggle-wrap" id="homeBillingToggle">
          <button type="button" class="billing-tab active" data-cycle="monthly">Monthly Billing</button>
          <button type="button" class="billing-tab" data-cycle="annual">Annual Billing <span class="save-pill">Save $309</span></button>
        </div>
      </div>

      <div class="pricing-grid">
        <!-- Single Course -->
        <article class="pricing-card">
          <div class="pricing-tier-name">Single Learning Program</div>
          <p class="pricing-tier-desc">Purchase individual paid courses one at a time with lifetime video access.</p>
          <div class="pricing-amount">$29 &ndash; $59 <small>/ course</small></div>
          <p class="pricing-subnote">Pay once per course &middot; No recurring charge</p>
          <a href="index.php#catalogSection" class="btn btn-outline btn-block">Browse Catalog</a>
          <ul class="pricing-features">
            <li>&#10004; Full HD lecture videos &amp; auto-progress</li>
            <li>&#10004; Timestamped personal study notes</li>
            <li>&#10004; Official printable course certificate</li>
            <li>&#10004; Card, PayPal &amp; Mobile Wallet checkout</li>
          </ul>
        </article>

        <!-- Coursera Plus -->
        <article class="pricing-card featured">
          <div class="pricing-popular-ribbon">MOST POPULAR &middot; UNLIMITED CATALOG</div>
          <div class="pricing-tier-name" id="plusCardTitle">Coursera Plus Monthly</div>
          <p class="pricing-tier-desc"><?php echo clean_output($plans['plus_monthly']['description']); ?></p>
          <div class="pricing-amount">
            <span id="plusCardPrice">$59</span>
            <small id="plusCardCycle">/ month</small>
          </div>
          <p class="pricing-subnote" id="plusCardSubnote">Cancel anytime &middot; Instant access to all paid courses</p>
          <a href="checkout.php?plan=plus_monthly" id="plusCardCta" class="btn btn-primary btn-block">
            Continue to Secure Checkout
          </a>
          <ul class="pricing-features">
            <?php foreach ($plans['plus_monthly']['features'] as $feat): ?>
              <li>&#10004; <?php echo clean_output($feat); ?></li>
            <?php endforeach; ?>
          </ul>
        </article>

        <!-- Teams -->
        <article class="pricing-card">
          <div class="pricing-tier-name"><?php echo clean_output($plans['teams_annual']['name']); ?></div>
          <p class="pricing-tier-desc"><?php echo clean_output($plans['teams_annual']['description']); ?></p>
          <div class="pricing-amount">$<?php echo number_format($plans['teams_annual']['price'], 0); ?> <small>/ user / yr</small></div>
          <p class="pricing-subnote">Billed annually &middot; Corporate invoice included</p>
          <a href="checkout.php?plan=teams_annual" class="btn btn-outline btn-block">Subscribe Team</a>
          <ul class="pricing-features">
            <?php foreach ($plans['teams_annual']['features'] as $feat): ?>
              <li>&#10004; <?php echo clean_output($feat); ?></li>
            <?php endforeach; ?>
          </ul>
        </article>
      </div>
    </div>
  </section>

  <!-- FEATURE COMPARISON MATRIX TABLE -->
  <section class="section">
    <div class="container">
      <h2 class="section-title" style="text-align:center;margin-bottom:26px;">Compare plan benefits</h2>
      <div class="card data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Feature</th>
              <th>Single Program</th>
              <th>Coursera Plus</th>
              <th>Coursera for Teams</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Access to Free Courses</strong></td>
              <td>&#10004; Included</td>
              <td>&#10004; Included</td>
              <td>&#10004; Included</td>
            </tr>
            <tr>
              <td><strong>7,000+ Paid Courses &amp; Specializations</strong></td>
              <td>Pay per course</td>
              <td><strong>&#10004; Unlimited ($0 extra)</strong></td>
              <td><strong>&#10004; Unlimited ($0 extra)</strong></td>
            </tr>
            <tr>
              <td><strong>Verified Shareable Certificates</strong></td>
              <td>1 per purchase</td>
              <td><strong>&#10004; Unlimited</strong></td>
              <td><strong>&#10004; Unlimited</strong></td>
            </tr>
            <tr>
              <td><strong>Timestamped Video Lecture Notes</strong></td>
              <td>&#10004; Included</td>
              <td>&#10004; Included</td>
              <td>&#10004; Included</td>
            </tr>
            <tr>
              <td><strong>Official Payment Gateway Receipt</strong></td>
              <td>&#10004; Instant PDF/Print</td>
              <td>&#10004; Instant PDF/Print</td>
              <td>&#10004; Corporate Tax Receipt</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- FREQUENTLY ASKED QUESTIONS ACCORDION -->
  <section class="section-muted">
    <div class="container" style="max-width:820px;">
      <h2 class="section-title" style="text-align:center;margin-bottom:24px;">Frequently asked questions</h2>

      <details class="faq-item" open>
        <summary>How does Coursera Plus unlock paid courses?</summary>
        <p>As soon as your Coursera Plus subscription is activated through our checkout gateway, every paid course in the catalog automatically switches to 1-click instant enrollment at $0 additional cost.</p>
      </details>

      <details class="faq-item">
        <summary>Which payment methods and promo codes are supported?</summary>
        <p>Our secure payment gateway accepts Credit/Debit Cards (Visa, Mastercard, American Express), PayPal Express, and Mobile Wallets (JazzCash / EasyPaisa). You can also test promo codes like <code>COURSERA50</code> (50% off), <code>PLUS20</code> (20% off), or <code>SCHOLAR100</code> (100% financial aid scholarship).</p>
      </details>

      <details class="faq-item">
        <summary>Can I cancel my subscription anytime?</summary>
        <p>Yes! Open <strong>My Learning &rarr; Billing &amp; Subscriptions</strong> at any time to cancel with one click and view or print all past payment receipts.</p>
      </details>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
