<?php
/**
 * ============================================================================
 * forgot_password.php
 * Password Reset Flow using Email OTP (Gmail SMTP)
 * ============================================================================
 * Step 1: User enters their email -> receives a 6-digit OTP via SMTP.
 * Step 2: User enters the OTP + a new strong password -> password is re-hashed
 *         with password_hash() and saved in MySQL.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/mailer.php';

start_secure_session();

$step  = $_SESSION['reset_email'] ?? '' ? 2 : 1;
$error = '';
$info  = '';

// Allow starting over
if (isset($_GET['restart'])) {
    unset($_SESSION['reset_email']);
    header('Location: forgot_password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $limit = check_rate_limit('forgot_password', 8, 300);
    if (!$limit['allowed']) {
        $error = 'Too many password reset requests. Please wait ' . $limit['retry_after'] . ' seconds.';
    } elseif (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form token. Please try again.';
    } elseif (($_POST['form_step'] ?? '') === 'request') {
        // STEP 1: Request OTP email
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('SELECT id, full_name, email FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'No account was found with that email address.';
            } else {
                $otp_code       = generate_otp();
                $otp_expires_at = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));

                $upd = $pdo->prepare('UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?');
                $upd->execute([$otp_code, $otp_expires_at, $user['id']]);

                $mail = send_otp_email($user['email'], $user['full_name'], $otp_code, 'reset');
                if ($mail['success']) {
                    $_SESSION['reset_email'] = $user['email'];
                    $step = 2;
                    $info = 'A 6-digit reset OTP has been sent to ' . $user['email'] . '.';
                } else {
                    $error = 'Failed to send reset email: ' . $mail['error'];
                }
            }
        }
    } elseif (($_POST['form_step'] ?? '') === 'confirm') {
        // STEP 2: Verify OTP & save new hashed password
        $reset_email = $_SESSION['reset_email'] ?? '';
        $otp_input   = trim($_POST['otp_code'] ?? '');
        $new_pass    = $_POST['new_password'] ?? '';

        if (!preg_match('/^\d{6}$/', $otp_input)) {
            $error = 'OTP must be 6 digits.';
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $new_pass)) {
            $error = 'New password must be 8+ characters with uppercase, lowercase, and a number.';
        } else {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('SELECT id, otp_code, otp_expires_at FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$reset_email]);
            $user = $stmt->fetch();

            if (!$user || $user['otp_code'] !== $otp_input) {
                $error = 'Invalid OTP code.';
            } elseif (strtotime($user['otp_expires_at']) < time()) {
                $error = 'OTP code has expired. Please start over.';
            } else {
                $new_hash = hash_user_password($new_pass);
                $upd = $pdo->prepare(
                    'UPDATE users SET password_hash = ?, otp_code = NULL, otp_expires_at = NULL, is_verified = 1 WHERE id = ?'
                );
                $upd->execute([$new_hash, $user['id']]);

                unset($_SESSION['reset_email']);
                set_flash('success', 'Your password has been reset! You can now log in.');
                header('Location: login.php');
                exit;
            }
        }
    }
}

$page_title = 'Reset Password | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container">
  <section class="auth-wrapper">
    <h1 class="auth-title">Reset Password</h1>
    <p class="auth-subtitle">Verify your identity with an Email OTP code.</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><span><?php echo clean_output($error); ?></span></div>
    <?php endif; ?>
    <?php if ($info !== ''): ?>
      <div class="alert alert-success"><span><?php echo clean_output($info); ?></span></div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
      <form method="POST" action="forgot_password.php" id="resetRequestForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">
        <input type="hidden" name="form_step" value="request">

        <div class="form-group">
          <label for="reset_email">Registered Email Address</label>
          <div class="input-with-icon">
            <span class="input-icon-left" aria-hidden="true">
              <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
            </span>
            <input type="email" id="reset_email" name="email" class="form-control" placeholder="name@email.com" required>
          </div>
          <span class="field-error"></span>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Send Reset OTP</button>
      </form>
    <?php else: ?>
      <p style="font-size:14px;text-align:center;margin-bottom:18px;">
        Resetting password for <strong><?php echo clean_output($_SESSION['reset_email']); ?></strong>
      </p>
      <form method="POST" action="forgot_password.php" id="resetConfirmForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">
        <input type="hidden" name="form_step" value="confirm">

        <div class="form-group">
          <label for="reset_otp">6-Digit OTP Code</label>
          <input type="text" id="reset_otp" name="otp_code" class="form-control otp-input" maxlength="6" placeholder="000000" required>
          <span class="field-error"></span>
        </div>

        <div class="form-group">
          <label for="new_password">New Password</label>
          <div class="input-with-icon has-right-btn">
            <span class="input-icon-left" aria-hidden="true">
              <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </span>
            <input type="password" id="new_password" name="new_password" class="form-control" placeholder="8+ chars, upper, lower, number" required>
            <button type="button" class="password-toggle-btn" data-target="new_password" aria-label="Show password" title="Show password">
              <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
          </div>
          <span class="field-error"></span>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Update Password</button>
      </form>
      <div class="auth-footer">
        <a href="forgot_password.php?restart=1">Use a different email</a>
      </div>
    <?php endif; ?>

    <div class="auth-footer">
      <a href="login.php">&larr; Back to Log In</a>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
