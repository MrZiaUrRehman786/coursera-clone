<?php
/**
 * ============================================================================
 * includes/helpers.php
 * Reusable Security, Session, Validation, and File Upload Helper Functions
 * ============================================================================
 * Every function is short, clearly named, and heavily commented so it is easy
 * to understand and modify during a presentation or code review.
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Sanitizes any user-generated text before outputting it into HTML.
 * Prevents Cross-Site Scripting (XSS) attacks using htmlspecialchars().
 *
 * @param string|null $text Raw text from database or user input
 * @return string HTML-safe escaped string
 */
function clean_output(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/**
 * Starts the PHP session safely and enforces the inactivity session timeout.
 * If the user has been inactive for longer than SESSION_TIMEOUT seconds,
 * the session is destroyed and the user is redirected to login.php.
 *
 * @param bool $is_api Set to true for JSON API endpoints (returns 401 instead of redirect)
 * @return void
 */
function start_secure_session(bool $is_api = false): void
{
    // Send standard browser security headers + per-request trace ID
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 1; mode=block');
        header('X-Request-Id: ' . bin2hex(random_bytes(8)));
    }

    if (session_status() === PHP_SESSION_NONE) {
        // Configure secure session cookie flags (HttpOnly, SameSite, Secure on HTTPS)
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            ini_set('session.cookie_secure', '1');
        }
        session_start();
    }

    // Check inactivity timeout only if a user is currently logged in
    if (isset($_SESSION['user_id'])) {
        $now = time();
        $last_activity = $_SESSION['last_activity'] ?? $now;

        if (($now - $last_activity) > SESSION_TIMEOUT) {
            // Session has timed out -> clear all session data
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();

            if ($is_api) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error'   => 'Your session has expired due to inactivity. Please log in again.',
                    'timeout' => true,
                ]);
                exit;
            }

            // Redirect to login page with timeout notice
            header('Location: login.php?timeout=1');
            exit;
        }

        // User is active -> refresh last activity timestamp
        $_SESSION['last_activity'] = $now;
    }
}

/**
 * Returns true if a user is currently logged in.
 *
 * @return bool
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Returns true if the logged-in user has the 'instructor' role.
 *
 * @return bool
 */
function is_instructor(): bool
{
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'instructor');
}

/**
 * Forces the visitor to be logged in to view a protected page.
 * Redirects to login.php if not authenticated.
 *
 * @return void
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php?auth_required=1');
        exit;
    }
}

/**
 * Forces the visitor to be logged in as an instructor.
 * Redirects to index.php with an error message if not an instructor.
 *
 * @return void
 */
function require_instructor(): void
{
    require_login();
    if (!is_instructor()) {
        set_flash('error', 'Instructor access is required to manage courses.');
        header('Location: index.php');
        exit;
    }
}

/**
 * Stores a one-time flash message in the session to show on the next page load.
 *
 * @param string $type    'success', 'error', or 'info'
 * @param string $message Text to display
 * @return void
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and removes the one-time flash message from the session.
 *
 * @return array|null ['type' => ..., 'message' => ...] or null
 */
function get_flash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generates a cryptographically secure 6-digit numeric OTP code.
 *
 * @return string 6-digit OTP (e.g., "482910")
 */
function generate_otp(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Generates or retrieves a CSRF token stored in the user's session.
 * Used in HTML forms to protect against Cross-Site Request Forgery.
 *
 * @return string Hex CSRF token
 */
function get_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted CSRF token against the session token.
 *
 * @param string|null $token Submitted token from POST
 * @return bool True if valid
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Formats a numeric course price nicely ("Free" or "$39.00").
 *
 * @param float|string $price Course price
 * @return string Formatted display string
 */
function format_price($price): string
{
    $amount = (float) $price;
    if ($amount <= 0) {
        return 'Free';
    }
    return '$' . number_format($amount, 2);
}

/**
 * Generates simple Unicode star icons for a rating (e.g., 4.7 -> ★★★★★).
 *
 * @param float $rating Average rating between 0 and 5
 * @return string Star string
 */
function render_stars(float $rating): string
{
    $rounded = (int) round($rating);
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= $rounded) ? '★' : '☆';
    }
    return $stars;
}

/**
 * Safely validates and saves an uploaded image or video file.
 * Checks upload errors, file size, allowed file extensions, and MIME type.
 *
 * @param array  $file         Entry from $_FILES (e.g. $_FILES['thumbnail'])
 * @param string $target_dir   Relative upload folder (e.g. 'uploads/thumbnails/')
 * @param array  $allowed_exts Whitelist of lowercase extensions
 * @param int    $max_size     Maximum allowed size in bytes
 * @param string $type         'image' or 'video'
 * @return array ['success' => bool, 'path' => string|null, 'error' => string|null]
 */
function handle_file_upload(array $file, string $target_dir, array $allowed_exts, int $max_size, string $type = 'image'): array
{
    // If no file was selected, treat as optional (caller decides if required)
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'error' => 'File upload failed (error code ' . $file['error'] . ').'];
    }

    if ($file['size'] > $max_size) {
        $mb = round($max_size / (1024 * 1024), 1);
        return ['success' => false, 'path' => null, 'error' => "File is too large. Maximum allowed size is {$mb} MB."];
    }

    // Validate extension against whitelist
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts, true)) {
        return [
            'success' => false,
            'path'    => null,
            'error'   => 'Invalid file type. Allowed formats: ' . implode(', ', $allowed_exts) . '.',
        ];
    }

    // Validate real MIME type using PHP's built-in fileinfo
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if ($type === 'image' && strpos((string) $mime, 'image/') !== 0) {
        return ['success' => false, 'path' => null, 'error' => 'Uploaded file is not a valid image.'];
    }
    if ($type === 'video' && strpos((string) $mime, 'video/') !== 0) {
        return ['success' => false, 'path' => null, 'error' => 'Uploaded file is not a valid video.'];
    }

    // Create destination directory if it does not exist yet
    $abs_dir = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $target_dir);
    if (!is_dir($abs_dir)) {
        mkdir($abs_dir, 0755, true);
    }

    // Generate a unique, safe filename to avoid collisions or path traversal
    $new_filename = $type . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $abs_path = $abs_dir . $new_filename;
    $relative_path = $target_dir . $new_filename;

    if (!move_uploaded_file($file['tmp_name'], $abs_path)) {
        return ['success' => false, 'path' => null, 'error' => 'Could not save uploaded file on server.'];
    }

    return ['success' => true, 'path' => $relative_path, 'error' => null];
}

/**
 * Hashes a user password securely using Argon2id (with PASSWORD_DEFAULT fallback).
 * Compatible with password_verify() alongside existing bcrypt hashes.
 *
 * @param string $password Plain-text password
 * @return string Secure password hash
 */
function hash_user_password(string $password): string
{
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    return password_hash($password, $algo);
}

/**
 * Simple sliding-window rate limiter (pure PHP, zero external dependencies).
 * Protects login, signup, and OTP endpoints from brute-force or spam requests.
 *
 * @param string $bucket         Unique action name (e.g., 'login', 'resend_otp')
 * @param int    $max_attempts   Maximum allowed requests within the time window
 * @param int    $window_seconds Window length in seconds (e.g., 300 = 5 minutes)
 * @return array ['allowed' => bool, 'retry_after' => int]
 */
function check_rate_limit(string $bucket, int $max_attempts = 10, int $window_seconds = 300): array
{
    $now = time();
    if (!isset($_SESSION['rate_limits'][$bucket])) {
        $_SESSION['rate_limits'][$bucket] = [];
    }

    // Keep only timestamps within the active window
    $timestamps = array_values(array_filter(
        $_SESSION['rate_limits'][$bucket],
        static fn($ts) => ($now - (int) $ts) < $window_seconds
    ));

    if (count($timestamps) >= $max_attempts) {
        $oldest      = (int) $timestamps[0];
        $retry_after = max(1, $window_seconds - ($now - $oldest));
        $_SESSION['rate_limits'][$bucket] = $timestamps;
        return ['allowed' => false, 'retry_after' => $retry_after];
    }

    $timestamps[] = $now;
    $_SESSION['rate_limits'][$bucket] = $timestamps;

    return ['allowed' => true, 'retry_after' => 0];
}

/**
 * Returns remaining session seconds before inactivity timeout.
 *
 * @return int Seconds remaining
 */
function get_session_remaining_seconds(): int
{
    if (!is_logged_in()) {
        return 0;
    }
    $elapsed = time() - ($_SESSION['last_activity'] ?? time());
    return max(0, SESSION_TIMEOUT - $elapsed);
}

/**
 * Ensures any legacy .svg course thumbnail path resolves to a real online photograph.
 * Uploaded user images (uploads/thumbnails/...) or full https:// URLs pass through intact.
 *
 * @param string|null $thumbnail Stored thumbnail path or URL
 * @return string Valid online photograph or uploaded image path
 */
function resolve_course_image(?string $thumbnail): string
{
    $thumb = trim((string) $thumbnail);
    $fallbacks = [
        'assets/images/course-web.svg'      => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80',
        'assets/images/course-data.svg'     => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80',
        'assets/images/course-ai.svg'       => 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?auto=format&fit=crop&w=800&q=80',
        'assets/images/course-cyber.svg'    => 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&w=800&q=80',
        'assets/images/course-php.svg'      => 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80',
        'assets/images/course-business.svg' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=800&q=80',
    ];
    if ($thumb === '' || isset($fallbacks[$thumb]) || substr($thumb, -4) === '.svg') {
        return $fallbacks[$thumb] ?? 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80';
    }
    return $thumb;
}

/**
 * Ensures any legacy .svg avatar resolves to a real online portrait photograph.
 *
 * @param string|null $avatar Stored avatar path or URL
 * @return string Valid online portrait URL or uploaded avatar path
 */
function resolve_avatar_image(?string $avatar): string
{
    $av = trim((string) $avatar);
    if ($av === '' || $av === 'assets/images/default-avatar.svg' || substr($av, -4) === '.svg') {
        return 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=240&q=80';
    }
    return $av;
}

/**
 * Returns the catalog of Coursera Subscription Plans available in the payment gateway.
 *
 * @return array Associative array keyed by plan_code
 */
function get_subscription_plans(): array
{
    return [
        'plus_monthly' => [
            'code'          => 'plus_monthly',
            'name'          => 'Coursera Plus Monthly',
            'badge'         => 'Most Flexible',
            'price'         => 59.00,
            'billing_cycle' => 'per month',
            'duration_days' => 30,
            'description'   => 'Unlimited access to 7,000+ world-class courses, hands-on projects, and job-ready certificate programs.',
            'features'      => [
                'Unlimited access to all paid courses & specializations',
                'Earn unlimited verified completion certificates',
                '1,000+ guided hands-on career projects',
                'Cancel anytime with zero penalty',
            ],
        ],
        'plus_annual' => [
            'code'          => 'plus_annual',
            'name'          => 'Coursera Plus Annual',
            'badge'         => 'Best Value — Save $309',
            'price'         => 399.00,
            'billing_cycle' => 'per year ($33.25/mo)',
            'duration_days' => 365,
            'description'   => 'Maximum flexibility and savings for long-term career switchers and lifelong learners.',
            'features'      => [
                'Everything in Coursera Plus Monthly included',
                'Save $309 compared to monthly billing',
                '14-day money-back satisfaction guarantee',
                'Priority access to new AI & Cloud specializations',
            ],
        ],
        'teams_annual' => [
            'code'          => 'teams_annual',
            'name'          => 'Coursera for Teams',
            'badge'         => 'For Organizations',
            'price'         => 319.00,
            'billing_cycle' => 'per user / year',
            'duration_days' => 365,
            'description'   => 'Upskill teams of 5 to 125 employees with analytics dashboards and curated Academies.',
            'features'      => [
                'Unlimited access to business, tech & data academies',
                'Team skill benchmarking & progress analytics',
                'Verified employer-ready credentials for staff',
                'Dedicated billing receipts & invoice management',
            ],
        ],
    ];
}

/**
 * Checks if a user currently holds an active, non-expired Coursera Plus / Teams subscription.
 *
 * @param PDO $pdo     Active PDO connection
 * @param int $user_id User ID
 * @return array|null Active subscription row or null
 */
function get_active_subscription(PDO $pdo, int $user_id): ?array
{
    if ($user_id <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT * FROM subscriptions
         WHERE user_id = ? AND status = 'active' AND expires_at > NOW()
         ORDER BY expires_at DESC LIMIT 1"
    );
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Validates promotional coupon codes for the custom payment gateway.
 *
 * @param string $code     Entered promo code
 * @param float  $subtotal Original price
 * @return array ['valid' => bool, 'code' => string, 'discount' => float, 'final' => float, 'label' => string]
 */
function evaluate_coupon_code(string $code, float $subtotal): array
{
    $clean = strtoupper(trim($code));
    $coupons = [
        'COURSERA50' => ['pct' => 50,  'label' => '50% Welcome Discount'],
        'PLUS20'     => ['pct' => 20,  'label' => '20% Learner Savings'],
        'STUDENT30'  => ['pct' => 30,  'label' => '30% Academic Discount'],
        'SCHOLAR100' => ['pct' => 100, 'label' => '100% Financial Aid Scholarship'],
    ];

    if ($clean === '' || !isset($coupons[$clean])) {
        return [
            'valid'    => false,
            'code'     => $clean,
            'discount' => 0.00,
            'final'    => round($subtotal, 2),
            'label'    => 'Invalid or expired promo code.',
        ];
    }

    $pct      = $coupons[$clean]['pct'];
    $discount = round($subtotal * ($pct / 100), 2);
    $final    = max(0.00, round($subtotal - $discount, 2));

    return [
        'valid'    => true,
        'code'     => $clean,
        'discount' => $discount,
        'final'    => $final,
        'label'    => $coupons[$clean]['label'] . " (-{$pct}%)",
    ];
}
