<?php
/**
 * ============================================================================
 * login.php
 * User Login with Password Verification & Session Management
 * ============================================================================
 * Authenticates users with PDO prepared statements + password_verify().
 * If an account has not verified its OTP email yet, generates a fresh OTP
 * and redirects to verify_otp.php.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/mailer.php';

start_secure_session();

if (is_logged_in()) {
    header('Location: my_learning.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $limit = check_rate_limit('login', 10, 300);
    if (!$limit['allowed']) {
        $error = 'Too many login attempts. Please wait ' . $limit['retry_after'] . ' seconds before trying again.';
    } elseif (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form token. Please refresh and try again.';
    } else {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter both a valid email address and your password.';
        } else {
            $pdo = get_db_connection();

            // Fetch user by email using PDO prepared statement
            $stmt = $pdo->prepare(
                'SELECT id, full_name, email, password_hash, role, avatar, is_verified
                 FROM users WHERE email = ? LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid email or password.';
            } elseif ((int) $user['is_verified'] !== 1) {
                // Account exists but OTP not verified yet -> send a new OTP
                $otp_code       = generate_otp();
                $otp_expires_at = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));

                $upd = $pdo->prepare('UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?');
                $upd->execute([$otp_code, $otp_expires_at, $user['id']]);

                send_otp_email($user['email'], $user['full_name'], $otp_code, 'verify');
                $_SESSION['pending_verify_email'] = $user['email'];

                set_flash('info', 'Please verify your email first. A fresh 6-digit OTP was sent to ' . $user['email'] . '.');
                header('Location: verify_otp.php');
                exit;
            } else {
                // Login successful -> prevent session fixation & start activity timer
                session_regenerate_id(true);
                $_SESSION['user_id']       = (int) $user['id'];
                $_SESSION['user_name']     = $user['full_name'];
                $_SESSION['user_email']    = $user['email'];
                $_SESSION['user_role']     = $user['role'];
                $_SESSION['user_avatar']   = $user['avatar'] ?: 'assets/images/default-avatar.svg';
                $_SESSION['last_activity'] = time();

                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
                header('Location: ' . ($user['role'] === 'instructor' ? 'instructor.php' : 'my_learning.php'));
                exit;
            }
        }
    }
}

$page_title = 'Log In | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container">
  <section class="auth-wrapper">
    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-subtitle">Log in to continue your learning journey.</p>

    <?php if (isset($_GET['timeout'])): ?>
      <div class="alert alert-info" role="alert">
        <span>Your session expired due to inactivity. Please log in again.</span>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['auth_required'])): ?>
      <div class="alert alert-info" role="alert">
        <span>Please log in to access that page.</span>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <span><?php echo clean_output($error); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php" id="loginForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">

      <div class="form-group">
        <label for="email">Email Address</label>
        <div class="input-with-icon">
          <span class="input-icon-left" aria-hidden="true">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
          </span>
          <input
            type="email"
            id="email"
            name="email"
            class="form-control"
            placeholder="name@email.com"
            value="<?php echo clean_output($email); ?>"
            required
          >
        </div>
        <span class="field-error"></span>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-with-icon has-right-btn">
          <span class="input-icon-left" aria-hidden="true">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
          </span>
          <input
            type="password"
            id="password"
            name="password"
            class="form-control"
            placeholder="Enter your password"
            required
          >
          <button type="button" class="password-toggle-btn" data-target="password" aria-label="Show password" title="Show password">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </button>
        </div>
        <span class="field-error"></span>
        <div style="text-align:right;margin-top:6px;">
          <a href="forgot_password.php" style="font-size:13px;">Forgot password?</a>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Log In</button>
    </form>

    <div class="auth-footer">
      New to Coursera? <a href="signup.php"><strong>Sign up</strong></a>
      <div style="margin-top:14px;padding:10px;background:var(--bg-subtle);color:var(--text-dark);border:1px solid var(--border);border-radius:6px;font-size:12px;text-align:left;">
        <strong>Demo Accounts (password: <code>password</code>):</strong><br>
        Instructor: <code>instructor@coursera.demo</code><br>
        Student: <code>student@coursera.demo</code>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
