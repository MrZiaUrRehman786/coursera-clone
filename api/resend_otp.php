<?php
/**
 * ============================================================================
 * api/resend_otp.php
 * Asynchronous JSON Endpoint to Resend a 6-Digit Email OTP via Gmail SMTP
 * ============================================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

start_secure_session(true);
header('Content-Type: application/json');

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

$limit = check_rate_limit('resend_otp', 5, 300);
if (!$limit['allowed']) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many OTP requests. Please wait ' . $limit['retry_after'] . 's.']);
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ($_SESSION['pending_verify_email'] ?? '')));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email address.']);
    exit;
}

$pdo = get_db_connection();
$stmt = $pdo->prepare('SELECT id, full_name, email, is_verified FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Account not found.']);
    exit;
}

if ((int) $user['is_verified'] === 1) {
    echo json_encode(['success' => false, 'error' => 'This email is already verified.']);
    exit;
}

// Generate fresh 6-digit OTP and save expiry in MySQL
$otp_code       = generate_otp();
$otp_expires_at = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));

$upd = $pdo->prepare('UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?');
$upd->execute([$otp_code, $otp_expires_at, $user['id']]);

// Send OTP email via pure PHP Gmail SMTP
$mail_result = send_otp_email($user['email'], $user['full_name'], $otp_code, 'verify');

if (!$mail_result['success']) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $mail_result['error']]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'A new 6-digit OTP has been sent to ' . $user['email'] . '.',
]);
