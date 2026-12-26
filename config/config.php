<?php
/**
 * ============================================================================
 * config/config.php
 * Central Configuration File (Supports Local XAMPP + Cloud Railway/Render)
 * ============================================================================
 * Reads configuration in this priority order:
 *   1. Cloud Environment Variables (Railway MYSQL* vars or standard DB_* / SMTP_*)
 *   2. Optional git-ignored config/local.php (for local development)
 *   3. Safe empty defaults (never hardcode secrets in public git repositories)
 */

$local = file_exists(__DIR__ . '/local.php') ? (require __DIR__ . '/local.php') : [];

/**
 * Helper to read the first non-empty environment variable or local fallback.
 *
 * @param array  $env_keys List of environment variable names to check in order
 * @param string $local_key Key in config/local.php
 * @param mixed  $default  Final fallback value
 * @return mixed
 */
function cfg_value(array $env_keys, string $local_key, $default = '')
{
    foreach ($env_keys as $key) {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
    }
    if (isset($GLOBALS['local'][$local_key])) {
        return $GLOBALS['local'][$local_key];
    }
    return $default;
}

// ----------------------------------------------------------------------------
// 1. DATABASE CONFIGURATION (MySQL via PDO)
// ----------------------------------------------------------------------------
define('DB_HOST', (string) cfg_value(['MYSQLHOST', 'DB_HOST'], 'DB_HOST', '127.0.0.1'));
define('DB_PORT', (string) cfg_value(['MYSQLPORT', 'DB_PORT'], 'DB_PORT', '3306'));
define('DB_NAME', (string) cfg_value(['MYSQLDATABASE', 'MYSQL_DATABASE', 'DB_NAME'], 'DB_NAME', 'coursera_clone'));
define('DB_USER', (string) cfg_value(['MYSQLUSER', 'DB_USER'], 'DB_USER', 'root'));
define('DB_PASS', (string) cfg_value(['MYSQLPASSWORD', 'DB_PASS'], 'DB_PASS', ''));

// ----------------------------------------------------------------------------
// 2. SMTP EMAIL CONFIGURATION (Used for OTP Verification & Password Reset)
// ----------------------------------------------------------------------------
define('SMTP_HOST', (string) cfg_value(['SMTP_HOST'], 'SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int) cfg_value(['SMTP_PORT'], 'SMTP_PORT', 587));
define('SMTP_USER', (string) cfg_value(['SMTP_USER'], 'SMTP_USER', ''));
define('SMTP_PASSWORD', (string) cfg_value(['SMTP_PASSWORD'], 'SMTP_PASSWORD', ''));
define('SMTP_FROM_EMAIL', (string) cfg_value(['SMTP_FROM_EMAIL', 'SMTP_USER'], 'SMTP_FROM_EMAIL', ''));
define('SMTP_FROM_NAME', 'Coursera Clone');
define('SMTP_USE_TLS', true);

// Optional HTTPS Email Relay URL (used on cloud hosts like Railway free tier that block SMTP ports 587/465)
define('MAIL_WEBHOOK_URL', (string) cfg_value(['MAIL_WEBHOOK_URL'], 'MAIL_WEBHOOK_URL', ''));
define('MAIL_WEBHOOK_SECRET', (string) cfg_value(['MAIL_WEBHOOK_SECRET'], 'MAIL_WEBHOOK_SECRET', 'coursera-otp-key'));

// ----------------------------------------------------------------------------
// 3. AUTHENTICATION, OTP & SESSION TIMEOUT SETTINGS
// ----------------------------------------------------------------------------
define('SESSION_TIMEOUT', (int) cfg_value(['SESSION_TIMEOUT'], 'SESSION_TIMEOUT', 1800));
define('OTP_EXPIRY_MINUTES', 10);

// ----------------------------------------------------------------------------
// 4. APPLICATION & FILE UPLOAD SETTINGS
// ----------------------------------------------------------------------------
define('APP_NAME', 'Coursera');
define('BASE_PATH', dirname(__DIR__));

define('UPLOAD_THUMBNAIL_DIR', 'uploads/thumbnails/');
define('UPLOAD_VIDEO_DIR', 'uploads/videos/');
define('UPLOAD_AVATAR_DIR', 'uploads/avatars/');

define('MAX_IMAGE_SIZE', 5 * 1024 * 1024);   // 5 MB for images
define('MAX_VIDEO_SIZE', 50 * 1024 * 1024);  // 50 MB for MP4/WebM videos

define('ALLOWED_IMAGE_EXTS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_VIDEO_EXTS', ['mp4', 'webm', 'ogg']);
