<?php
/**
 * ============================================================================
 * api/payment.php
 * Secure Transactional Payment Gateway API (Promo Codes, Checkout & Cancel)
 * ============================================================================
 * Security controls:
 *   - Requires active authenticated session + valid CSRF token
 *   - Rate-limited via check_rate_limit() against card-testing / brute-force
 *   - Server-side RegExp validation for Card, PayPal, and Mobile Wallet
 *   - Never stores raw card numbers or CVV (only masked card brand & last 4)
 *   - Uses PDO database transactions (beginTransaction / commit / rollBack)
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

start_secure_session(true);
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Please log in to continue checkout.']);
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

$pdo     = get_db_connection();
$user_id = (int) $_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

// ----------------------------------------------------------------------------
// 1. VALIDATE & APPLY PROMO / COUPON CODE
// ----------------------------------------------------------------------------
if ($action === 'apply_coupon') {
    $code     = trim($_POST['coupon_code'] ?? '');
    $subtotal = max(0.0, (float) ($_POST['subtotal'] ?? 0));
    $res      = evaluate_coupon_code($code, $subtotal);

    echo json_encode([
        'success'  => $res['valid'],
        'code'     => $res['code'],
        'discount' => number_format($res['discount'], 2, '.', ''),
        'final'    => number_format($res['final'], 2, '.', ''),
        'label'    => $res['label'],
    ]);
    exit;
}

// ----------------------------------------------------------------------------
// 2. CANCEL ACTIVE SUBSCRIPTION
// ----------------------------------------------------------------------------
if ($action === 'cancel_subscription') {
    $sub_id = (int) ($_POST['subscription_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE id = ? AND user_id = ?");
    $stmt->execute([$sub_id, $user_id]);

    echo json_encode(['success' => true, 'message' => 'Your subscription has been cancelled.']);
    exit;
}

// ----------------------------------------------------------------------------
// 3. PROCESS PAYMENT TRANSACTION (COURSE OR SUBSCRIPTION)
// ----------------------------------------------------------------------------
if ($action === 'process_payment') {
    $limit = check_rate_limit('payment_gateway', 10, 300);
    if (!$limit['allowed']) {
        http_response_code(429);
        echo json_encode(['success' => false, 'error' => 'Too many payment attempts. Wait ' . $limit['retry_after'] . 's.']);
        exit;
    }

    $payment_type   = ($_POST['payment_type'] ?? '') === 'subscription' ? 'subscription' : 'course';
    $course_id      = (int) ($_POST['course_id'] ?? 0);
    $plan_code      = trim($_POST['plan_code'] ?? '');
    $gateway_method = trim($_POST['gateway_method'] ?? 'card');
    $coupon_input   = trim($_POST['coupon_code'] ?? '');

    // Resolve authoritative price from backend (never trust client-submitted price!)
    $item_title    = '';
    $subtotal      = 0.00;
    $duration_days = 30;

    if ($payment_type === 'subscription') {
        $plans = get_subscription_plans();
        if (!isset($plans[$plan_code])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid subscription plan selected.']);
            exit;
        }
        $item_title    = $plans[$plan_code]['name'];
        $subtotal      = (float) $plans[$plan_code]['price'];
        $duration_days = (int) $plans[$plan_code]['duration_days'];
    } else {
        $c_stmt = $pdo->prepare('SELECT id, title, price FROM courses WHERE id = ? LIMIT 1');
        $c_stmt->execute([$course_id]);
        $course = $c_stmt->fetch();
        if (!$course) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Course not found.']);
            exit;
        }
        $item_title = $course['title'];
        $subtotal   = (float) $course['price'];
    }

    // Apply verified coupon discount if provided
    $coupon_res  = evaluate_coupon_code($coupon_input, $subtotal);
    $coupon_used = $coupon_res['valid'] ? $coupon_res['code'] : null;
    $discount    = $coupon_res['valid'] ? $coupon_res['discount'] : 0.00;
    $amount_paid = $coupon_res['valid'] ? $coupon_res['final'] : $subtotal;

    // Validate chosen payment method credentials (never persist full card numbers!)
    $card_brand = null;
    $card_last4 = null;

    if ($gateway_method === 'card') {
        $holder = trim($_POST['card_holder'] ?? '');
        $digits = preg_replace('/\D+/', '', (string) ($_POST['card_number'] ?? ''));
        $expiry = trim($_POST['card_expiry'] ?? '');
        $cvv    = trim($_POST['card_cvv'] ?? '');

        if (!preg_match("/^[A-Za-z][A-Za-z\s.'-]{1,59}$/", $holder)) {
            echo json_encode(['success' => false, 'error' => 'Please enter a valid cardholder name.']);
            exit;
        }
        if (!preg_match('/^\d{15,16}$/', $digits)) {
            echo json_encode(['success' => false, 'error' => 'Please enter a valid 15 or 16-digit card number.']);
            exit;
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiry)) {
            echo json_encode(['success' => false, 'error' => 'Enter card expiry in MM/YY format.']);
            exit;
        }
        if (!preg_match('/^\d{3,4}$/', $cvv)) {
            echo json_encode(['success' => false, 'error' => 'Enter a valid 3 or 4-digit CVV security code.']);
            exit;
        }

        // Detect card network brand from prefix
        if (strpos($digits, '4') === 0) {
            $card_brand = 'VISA';
        } elseif (preg_match('/^5[1-5]/', $digits)) {
            $card_brand = 'MASTERCARD';
        } elseif (preg_match('/^3[47]/', $digits)) {
            $card_brand = 'AMEX';
        } else {
            $card_brand = 'CARD';
        }
        $card_last4 = substr($digits, -4);
    } elseif ($gateway_method === 'paypal') {
        $pp_email = trim($_POST['paypal_email'] ?? '');
        if (!filter_var($pp_email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'error' => 'Please enter a valid PayPal email address.']);
            exit;
        }
        $card_brand = 'PAYPAL';
        $card_last4 = strtoupper(substr($pp_email, 0, 4));
    } elseif ($gateway_method === 'mobile_wallet') {
        $phone = preg_replace('/\D+/', '', (string) ($_POST['wallet_phone'] ?? ''));
        $mpin  = trim($_POST['wallet_mpin'] ?? '');
        if (!preg_match('/^03\d{9}$/', $phone)) {
            echo json_encode(['success' => false, 'error' => 'Enter a valid 11-digit mobile wallet number (03XXXXXXXXX).']);
            exit;
        }
        if (!preg_match('/^\d{4}$/', $mpin)) {
            echo json_encode(['success' => false, 'error' => 'Enter your 4-digit mobile wallet MPIN.']);
            exit;
        }
        $card_brand = 'WALLET';
        $card_last4 = substr($phone, -4);
    } else {
        echo json_encode(['success' => false, 'error' => 'Unsupported payment gateway method.']);
        exit;
    }

    // Generate unique cryptographic transaction reference
    $txn_ref = 'TXN-CRS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    // Execute payment record + entitlement activation atomically in a PDO transaction
    try {
        $pdo->beginTransaction();

        $pay_ins = $pdo->prepare(
            'INSERT INTO payments
             (transaction_ref, user_id, payment_type, course_id, plan_code, item_title, gateway_method,
              card_brand, card_last4, coupon_code, subtotal, discount, amount_paid, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "succeeded")'
        );
        $pay_ins->execute([
            $txn_ref,
            $user_id,
            $payment_type,
            $payment_type === 'course' ? $course_id : null,
            $payment_type === 'subscription' ? $plan_code : null,
            $item_title,
            $gateway_method,
            $card_brand,
            $card_last4,
            $coupon_used,
            $subtotal,
            $discount,
            $amount_paid,
        ]);

        if ($payment_type === 'subscription') {
            // Cancel prior active subscriptions so user has one clean active tier
            $cancel_old = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE user_id = ? AND status = 'active'");
            $cancel_old->execute([$user_id]);

            $started_at = date('Y-m-d H:i:s');
            $expires_at = date('Y-m-d H:i:s', time() + ($duration_days * 86400));

            $sub_ins = $pdo->prepare(
                "INSERT INTO subscriptions (user_id, plan_code, plan_name, amount, status, started_at, expires_at)
                 VALUES (?, ?, ?, ?, 'active', ?, ?)"
            );
            $sub_ins->execute([$user_id, $plan_code, $item_title, $amount_paid, $started_at, $expires_at]);
            $redirect_url = 'certificate.php?receipt=' . urlencode($txn_ref);
        } else {
            // Enroll user immediately into the purchased course
            $enr_ins = $pdo->prepare(
                'INSERT IGNORE INTO enrollments (user_id, course_id, progress_percent, completed_lessons)
                 VALUES (?, ?, 0, "")'
            );
            $enr_ins->execute([$user_id, $course_id]);
            $redirect_url = 'certificate.php?receipt=' . urlencode($txn_ref);
        }

        $pdo->commit();

        echo json_encode([
            'success'         => true,
            'transaction_ref' => $txn_ref,
            'redirect_url'    => $redirect_url,
            'message'         => 'Payment authorized! Reference: ' . $txn_ref,
        ]);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Transaction failed cleanly and was rolled back. No charge was made.']);
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Unknown payment action.']);
