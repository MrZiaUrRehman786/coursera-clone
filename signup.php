<?php
/**
 * ============================================================================
 * signup.php
 * User Registration with Password Hashing & Gmail SMTP Email OTP Verification
 * ============================================================================
 * Steps performed on POST:
 *   1. Verify CSRF token and validate inputs on the server side (RegExp).
 *   2. Check if email is already registered using a PDO prepared statement.
 *   3. Hash the password securely with password_hash() (bcrypt).
 *   4. Generate a 6-digit OTP code with a 10-minute expiration timestamp.
 *   5. Insert the new user into MySQL and send the OTP email via SMTP.
 *   6. Redirect to verify_otp.php to complete account activation.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/mailer.php';

start_secure_session();

// If already logged in, redirect to My Learning
if (is_logged_in()) {
    header('Location: my_learning.php');
    exit;
}

$errors = [];
$full_name = '';
$email = '';
$role = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $limit = check_rate_limit('signup', 8, 300);
    if (!$limit['allowed']) {
        $errors[] = 'Too many signup attempts. Please wait ' . $limit['retry_after'] . ' seconds and try again.';
    } elseif (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form token. Please try again.';
    }

    $full_name        = trim($_POST['full_name'] ?? '');
    $email            = strtolower(trim($_POST['email'] ?? ''));
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role             = ($_POST['role'] ?? 'student') === 'instructor' ? 'instructor' : 'student';

    // Server-side Regular Expression validation
    if (!preg_match("/^[A-Za-z][A-Za-z\s.'-]{1,59}$/", $full_name)) {
        $errors[] = 'Please enter a valid full name (2-60 letters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
        $errors[] = 'Password must be at least 8 characters with uppercase, lowercase, and a number.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $pdo = get_db_connection();

        // Check if email already exists (PDO prepared statement)
        $stmt = $pdo->prepare('SELECT id, is_verified FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $existing = $stmt->fetch();

        if ($existing) {
            $errors[] = 'An account with this email already exists. Please log in instead.';
        } else {
            // Hash password securely with Argon2id and create 6-digit OTP
            $password_hash  = hash_user_password($password);
            $otp_code       = generate_otp();
            $otp_expires_at = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));

            $insert = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, is_verified, otp_code, otp_expires_at)
                 VALUES (?, ?, ?, ?, 0, ?, ?)'
            );
            $insert->execute([$full_name, $email, $password_hash, $role, $otp_code, $otp_expires_at]);

            // Send OTP verification email via pure PHP Gmail SMTP client
            $mail_result = send_otp_email($email, $full_name, $otp_code, 'verify');

            // Remember pending email in session for verify_otp.php
            $_SESSION['pending_verify_email'] = $email;

            if ($mail_result['success']) {
                set_flash('success', 'Account created! We sent a 6-digit OTP verification code to ' . $email . '.');
            } else {
                set_flash('error', 'Account created, but email sending failed: ' . $mail_result['error']);
            }

            header('Location: verify_otp.php');
            exit;
        }
    }
}

$page_title = 'Join for Free | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container">
  <section class="auth-wrapper">
    <h1 class="auth-title">Sign up</h1>
    <p class="auth-subtitle">Learn on your own time from top universities and businesses.</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">
        <div>
          <?php foreach ($errors as $err): ?>
            <div>&bull; <?php echo clean_output($err); ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="POST" action="signup.php" id="signupForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">

      <div class="form-group">
        <label for="full_name">Full Name</label>
        <div class="input-with-icon">
          <span class="input-icon-left" aria-hidden="true">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
          </span>
          <input
            type="text"
            id="full_name"
            name="full_name"
            class="form-control"
            placeholder="e.g., Ayesha Khan"
            value="<?php echo clean_output($full_name); ?>"
            required
          >
        </div>
        <span class="field-error"></span>
      </div>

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
        <span class="form-hint">We will send a real 6-digit OTP verification code to this email.</span>
      </div>

      <div class="form-group">
        <label for="role">Account Type</label>
        <select id="role" name="role" class="form-control">
          <option value="student" <?php echo $role === 'student' ? 'selected' : ''; ?>>Student (Enroll &amp; Learn Courses)</option>
          <option value="instructor" <?php echo $role === 'instructor' ? 'selected' : ''; ?>>Instructor (Create &amp; Manage Courses)</option>
        </select>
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
            placeholder="Create a strong password"
            required
          >
          <button type="button" class="password-toggle-btn" data-target="password" aria-label="Show password" title="Show password">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </button>
        </div>
        <div class="strength-meter" aria-live="polite">
          <div class="strength-bar"><div id="strengthFill" class="strength-fill"></div></div>
          <span id="strengthLabel" class="strength-label"></span>
        </div>
        <span class="field-error"></span>
        <span class="form-hint">Minimum 8 characters with uppercase, lowercase, and a number.</span>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <div class="input-with-icon has-right-btn">
          <span class="input-icon-left" aria-hidden="true">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
          </span>
          <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            class="form-control"
            placeholder="Re-enter your password"
            required
          >
          <button type="button" class="password-toggle-btn" data-target="confirm_password" aria-label="Show password" title="Show password">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </button>
        </div>
        <span class="field-error"></span>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Join for Free</button>
    </form>

    <div class="auth-footer">
      Already on Coursera? <a href="login.php"><strong>Log in</strong></a>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
