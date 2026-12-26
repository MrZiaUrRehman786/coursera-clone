<?php
/**
 * ============================================================================
 * verify_otp.php
 * 6-Digit Email OTP Account Verification Page
 * ============================================================================
 * Validates the 6-digit OTP sent to the user's email address, activates the
 * account (is_verified = 1), clears the used OTP, and logs the user in.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();

$pending_email = $_SESSION['pending_verify_email'] ?? ($_GET['email'] ?? '');
$pending_email = strtolower(trim($pending_email));

if (empty($pending_email)) {
    set_flash('info', 'Please sign up or log in to verify your email.');
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $limit = check_rate_limit('verify_otp', 10, 300);
    if (!$limit['allowed']) {
        $error = 'Too many OTP verification attempts. Please wait ' . $limit['retry_after'] . ' seconds.';
    } elseif (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form token. Please try again.';
    } else {
        $otp_input = trim($_POST['otp_code'] ?? '');

        if (!preg_match('/^\d{6}$/', $otp_input)) {
            $error = 'Please enter a valid 6-digit numeric OTP code.';
        } else {
            $pdo = get_db_connection();

            // Look up user and OTP record via prepared statement
            $stmt = $pdo->prepare(
                'SELECT id, full_name, email, role, avatar, otp_code, otp_expires_at, is_verified
                 FROM users WHERE email = ? LIMIT 1'
            );
            $stmt->execute([$pending_email]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'Account not found. Please sign up again.';
            } elseif ((int) $user['is_verified'] === 1) {
                set_flash('info', 'Your email is already verified. You can log in now.');
                header('Location: login.php');
                exit;
            } elseif ($user['otp_code'] !== $otp_input) {
                $error = 'Incorrect OTP code. Please check your inbox and try again.';
            } elseif (strtotime($user['otp_expires_at']) < time()) {
                $error = 'This OTP code has expired. Click "Resend OTP" below to receive a new code.';
            } else {
                // Mark account verified and clear OTP fields
                $update = $pdo->prepare(
                    'UPDATE users SET is_verified = 1, otp_code = NULL, otp_expires_at = NULL WHERE id = ?'
                );
                $update->execute([$user['id']]);

                // Automatically log the newly verified user in
                session_regenerate_id(true);
                $_SESSION['user_id']       = (int) $user['id'];
                $_SESSION['user_name']     = $user['full_name'];
                $_SESSION['user_email']    = $user['email'];
                $_SESSION['user_role']     = $user['role'];
                $_SESSION['user_avatar']   = $user['avatar'] ?: 'assets/images/default-avatar.svg';
                $_SESSION['last_activity'] = time();
                unset($_SESSION['pending_verify_email']);

                set_flash('success', 'Email verified successfully! Welcome to Coursera, ' . $user['full_name'] . '.');
                header('Location: ' . ($user['role'] === 'instructor' ? 'instructor.php' : 'my_learning.php'));
                exit;
            }
        }
    }
}

$page_title = 'Verify Email OTP | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container">
  <section class="auth-wrapper">
    <h1 class="auth-title">Verify Your Email</h1>
    <p class="auth-subtitle">
      Enter the 6-digit OTP code sent to<br>
      <strong><?php echo clean_output($pending_email); ?></strong>
    </p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <span><?php echo clean_output($error); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="verify_otp.php" id="otpForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">

      <div class="form-group">
        <label for="otp_code">6-Digit OTP Code</label>
        <input
          type="text"
          id="otp_code"
          name="otp_code"
          class="form-control otp-input"
          maxlength="6"
          inputmode="numeric"
          placeholder="000000"
          required
        >
        <span class="field-error"></span>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Verify &amp; Activate Account</button>
    </form>

    <div class="auth-footer">
      <p style="margin-bottom:10px;">Didn't receive the email? Check your Spam folder or resend:</p>
      <button
        type="button"
        id="resendOtpBtn"
        class="btn btn-outline btn-sm"
        data-email="<?php echo clean_output($pending_email); ?>"
      >
        Resend OTP
      </button>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
