<?php
/**
 * ============================================================================
 * profile.php
 * Coursera-Style Learner / Instructor Profile & Account Settings Page
 * ============================================================================
 * Features:
 *   - Profile hero banner with live learning stats from MySQL (PDO)
 *   - Clickable circular avatar with camera icon overlay & live client preview
 *   - Structured multi-section form (Personal Identity, Bio, Security & Password)
 *   - Server-side validation, MIME-checked image upload, and bcrypt password hash
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
require_login();

$pdo     = get_db_connection();
$user_id = (int) $_SESSION['user_id'];
$errors  = [];

// Fetch current user profile
$stmt = $pdo->prepare('SELECT id, full_name, email, role, avatar, bio, is_verified, created_at FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

// Fetch live profile stats using PDO prepared statements
$enr_stmt = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(ROUND(AVG(progress_percent)), 0) AS avg_prog FROM enrollments WHERE user_id = ?');
$enr_stmt->execute([$user_id]);
$enr_stats = $enr_stmt->fetch();

$rev_stmt = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = ?');
$rev_stmt->execute([$user_id]);
$reviews_count = (int) $rev_stmt->fetchColumn();

$pub_count = 0;
if ($user['role'] === 'instructor') {
    $pub_stmt = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE instructor_id = ?');
    $pub_stmt->execute([$user_id]);
    $pub_count = (int) $pub_stmt->fetchColumn();
}

// Handle profile update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    }

    $full_name = trim($_POST['full_name'] ?? '');
    $bio       = trim($_POST['bio'] ?? '');
    $new_pass  = $_POST['new_password'] ?? '';

    if (!preg_match("/^[A-Za-z][A-Za-z\s.'-]{1,59}$/", $full_name)) {
        $errors[] = 'Please enter a valid full name (2-60 letters).';
    }
    if (strlen($bio) > 300) {
        $errors[] = 'Bio cannot exceed 300 characters.';
    }
    if ($new_pass !== '' && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $new_pass)) {
        $errors[] = 'New password must be at least 8 characters with uppercase, lowercase, and a number.';
    }

    // Handle optional avatar image upload (triggered by clicking the camera icon on the avatar)
    $avatar_path = $user['avatar'];
    if (empty($errors) && isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = handle_file_upload($_FILES['avatar'], UPLOAD_AVATAR_DIR, ALLOWED_IMAGE_EXTS, MAX_IMAGE_SIZE, 'image');
        if (!$upload['success']) {
            $errors[] = $upload['error'];
        } else {
            $avatar_path = $upload['path'];
        }
    }

    if (empty($errors)) {
        if ($new_pass !== '') {
            $hash = hash_user_password($new_pass);
            $upd  = $pdo->prepare('UPDATE users SET full_name = ?, bio = ?, avatar = ?, password_hash = ? WHERE id = ?');
            $upd->execute([$full_name, $bio, $avatar_path, $hash, $user_id]);
        } else {
            $upd = $pdo->prepare('UPDATE users SET full_name = ?, bio = ?, avatar = ? WHERE id = ?');
            $upd->execute([$full_name, $bio, $avatar_path, $user_id]);
        }

        // Sync updated info to current session
        $_SESSION['user_name']   = $full_name;
        $_SESSION['user_avatar'] = $avatar_path;

        set_flash('success', 'Your profile & account settings have been saved!');
        header('Location: profile.php');
        exit;
    }
}

$page_title = 'Account & Profile Settings | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main>
  <form method="POST" action="profile.php" enctype="multipart/form-data" id="profileForm" novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">

    <!-- PROFILE HERO BANNER WITH INTERACTIVE AVATAR CAMERA OVERLAY -->
    <section class="profile-hero">
      <div class="container profile-hero-inner">
        <div class="profile-identity">
          <!-- Clickable Avatar with Camera Icon Overlay (No ugly file input box!) -->
          <div class="avatar-upload-wrap">
            <img
              id="profileAvatarPreview"
              src="<?php echo clean_output($user['avatar'] ?: 'assets/images/default-avatar.svg'); ?>"
              alt="Profile Picture"
              class="profile-avatar-lg"
            >
            <label for="avatar" class="avatar-edit-btn" title="Change profile photo" aria-label="Change profile photo">
              <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
              </svg>
            </label>
            <input type="file" id="avatar" name="avatar" class="sr-only-file" accept="image/jpeg,image/png,image/gif,image/webp">
          </div>

          <div>
            <h1 style="margin:0;font-size:28px;line-height:1.2;"><?php echo clean_output($user['full_name']); ?></h1>
            <p style="margin:4px 0 0;font-size:14px;color:rgba(255,255,255,0.85);">
              <?php echo clean_output($user['email']); ?> &middot; Joined <?php echo clean_output(date('F Y', strtotime($user['created_at']))); ?>
            </p>
            <div class="profile-badges">
              <span class="profile-pill" style="text-transform:capitalize;">
                <?php echo clean_output($user['role']); ?> Account
              </span>
              <?php if ((int) $user['is_verified'] === 1): ?>
                <span class="profile-pill verified">
                  <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                  OTP Verified
                </span>
              <?php endif; ?>
            </div>
            <div id="avatarSelectedHint" style="display:none;margin-top:8px;font-size:12px;color:#FDE68A;font-weight:600;">
              New photo selected &mdash; click "Save Profile Changes" below to apply.
            </div>
          </div>
        </div>

        <!-- Live Learning / Teaching Stats Strip -->
        <div class="profile-stats-strip">
          <div class="profile-stat-box">
            <div class="profile-stat-num"><?php echo (int) $enr_stats['total']; ?></div>
            <div class="profile-stat-lbl">Enrolled</div>
          </div>
          <div class="profile-stat-box">
            <div class="profile-stat-num"><?php echo (int) $enr_stats['avg_prog']; ?>%</div>
            <div class="profile-stat-lbl">Avg Progress</div>
          </div>
          <div class="profile-stat-box">
            <div class="profile-stat-num"><?php echo $reviews_count; ?></div>
            <div class="profile-stat-lbl">Reviews</div>
          </div>
          <?php if ($user['role'] === 'instructor'): ?>
            <div class="profile-stat-box">
              <div class="profile-stat-num"><?php echo $pub_count; ?></div>
              <div class="profile-stat-lbl">Published</div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- STRUCTURED TWO-COLUMN ACCOUNT SETTINGS BODY -->
    <section class="section-muted">
      <div class="container">
        <?php if (!empty($errors)): ?>
          <div class="alert alert-error" role="alert">
            <div>
              <?php foreach ($errors as $err): ?>
                <div>&bull; <?php echo clean_output($err); ?></div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="profile-layout">
          <!-- Left Sidebar Navigation -->
          <aside class="profile-sidebar-card">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:var(--text-muted);margin-bottom:10px;">
              Account Settings
            </div>
            <ul class="profile-nav-list">
              <li>
                <a href="#sectionIdentity">
                  <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                  <span>Personal Identity</span>
                </a>
              </li>
              <li>
                <a href="#sectionSecurity">
                  <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                  <span>Security &amp; Password</span>
                </a>
              </li>
              <li>
                <a href="my_learning.php">
                  <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
                  <span>My Learning</span>
                </a>
              </li>
              <?php if (is_instructor()): ?>
                <li>
                  <a href="instructor.php">
                    <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                    <span>Instructor Studio</span>
                  </a>
                </li>
              <?php endif; ?>
            </ul>
          </aside>

          <!-- Right Column: Structured Form Sections -->
          <div>
            <!-- SECTION 1: PERSONAL IDENTITY & BIO -->
            <section class="card" id="sectionIdentity">
              <div class="form-section-header">
                <svg class="icon-md" style="color:var(--primary);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <div>
                  <h2>Personal Identity &amp; Bio</h2>
                  <p class="form-section-desc">This information appears on your course reviews, certificates, and learner profile.</p>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="profile_full_name">Full Name</label>
                  <div class="input-with-icon">
                    <span class="input-icon-left" aria-hidden="true">
                      <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    </span>
                    <input
                      type="text"
                      id="profile_full_name"
                      name="full_name"
                      class="form-control"
                      value="<?php echo clean_output($user['full_name']); ?>"
                      required
                    >
                  </div>
                  <span class="field-error"></span>
                </div>

                <div class="form-group">
                  <label for="profile_email_readonly">Verified Email Address</label>
                  <div class="input-with-icon">
                    <span class="input-icon-left" aria-hidden="true">
                      <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    </span>
                    <input
                      type="email"
                      id="profile_email_readonly"
                      class="form-control"
                      value="<?php echo clean_output($user['email']); ?>"
                      disabled
                    >
                  </div>
                  <span class="form-hint">Click the camera icon on your profile photo above to update your picture.</span>
                </div>
              </div>

              <div class="form-group" style="margin-bottom:0;">
                <label for="bio">About Me &amp; Learning Goals</label>
                <textarea
                  id="bio"
                  name="bio"
                  rows="4"
                  maxlength="300"
                  class="form-control"
                  placeholder="Share your background, current role, and what skills you are building on Coursera..."
                ><?php echo clean_output($user['bio'] ?? ''); ?></textarea>
                <div class="bio-counter-row">
                  <span>Shown on your public learner/instructor profile.</span>
                  <span><strong id="bioCharCount"><?php echo strlen((string) ($user['bio'] ?? '')); ?></strong> / 300</span>
                </div>
              </div>
            </section>

            <!-- SECTION 2: ACCOUNT SECURITY & PASSWORD -->
            <section class="card" id="sectionSecurity">
              <div class="form-section-header">
                <svg class="icon-md" style="color:var(--primary);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                <div>
                  <h2>Security &amp; Password</h2>
                  <p class="form-section-desc">Manage your password and review your account protection status.</p>
                </div>
              </div>

              <div class="security-status-grid">
                <div class="security-item">
                  <svg class="icon-sm" style="color:var(--success);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                  <div>
                    <strong>Email OTP Verification</strong>
                    <div style="font-size:12px;color:var(--text-muted);">Active &amp; Verified</div>
                  </div>
                </div>
                <div class="security-item">
                  <svg class="icon-sm" style="color:var(--primary);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                  <div>
                    <strong>Session Timeout Protection</strong>
                    <div style="font-size:12px;color:var(--text-muted);">Auto logout after <?php echo (int) round(SESSION_TIMEOUT / 60); ?> min idle</div>
                  </div>
                </div>
              </div>

              <div class="form-group" style="margin-bottom:0;">
                <label for="profile_new_password">Change Password (Optional)</label>
                <div class="input-with-icon has-right-btn">
                  <span class="input-icon-left" aria-hidden="true">
                    <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                  </span>
                  <input type="password" id="profile_new_password" name="new_password" class="form-control" placeholder="Leave blank to keep your current password">
                  <button type="button" class="password-toggle-btn" data-target="profile_new_password" aria-label="Show password" title="Show password">
                    <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                  </button>
                </div>
                <span class="field-error"></span>
                <span class="form-hint">Must be 8+ characters with uppercase, lowercase, and a number. Stored with bcrypt hashing.</span>
              </div>
            </section>

            <!-- SAVE ACTION BAR -->
            <div style="display:flex;justify-content:flex-end;gap:12px;">
              <a href="my_learning.php" class="btn btn-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary">Save Profile Changes</button>
            </div>
          </div>
        </div>
      </div>
    </section>
  </form>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
