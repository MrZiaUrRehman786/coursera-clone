<?php
/**
 * ============================================================================
 * includes/mailer.php
 * Pure Native PHP SMTP Email Sender (Zero External Libraries!)
 * ============================================================================
 * Connects directly to Gmail SMTP (smtp.gmail.com:587) using PHP's built-in
 * stream_socket_client() and upgrades the connection with STARTTLS encryption.
 *
 * Why written from scratch?
 * The project rules prohibit third-party libraries (like PHPMailer), so this
 * clean, step-by-step SMTP client implements the standard SMTP handshake
 * directly in ~100 lines of easy-to-read PHP.
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Reads a full response (including multi-line replies) from the SMTP server.
 *
 * @param resource $socket Open SMTP socket stream
 * @return string Full server response
 */
function smtp_read_response($socket): string
{
    $response = '';
    while ($line = fgets($socket, 515)) {
        $response .= $line;
        // SMTP multi-line replies have a hyphen after the 3-digit code (e.g., "250-...")
        // The final line has a space (e.g., "250 OK")
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $response;
}

/**
 * Sends a single SMTP command and checks that the server returned an expected
 * 3-digit status code.
 *
 * @param resource $socket        Open SMTP socket stream
 * @param string   $command       SMTP command line (without CRLF)
 * @param int      $expected_code Expected 3-digit reply code (e.g., 250, 220, 334)
 * @return array ['ok' => bool, 'response' => string]
 */
function smtp_send_command($socket, string $command, int $expected_code): array
{
    fwrite($socket, $command . "\r\n");
    $response = smtp_read_response($socket);
    $code = (int) substr($response, 0, 3);

    return [
        'ok'       => ($code === $expected_code),
        'response' => trim($response),
    ];
}

/**
 * Sends an HTML email via SMTP with STARTTLS and AUTH LOGIN.
 *
 * @param string $to_email  Recipient email address
 * @param string $to_name   Recipient full name
 * @param string $subject   Email subject line
 * @param string $html_body HTML content of the email
 * @return array ['success' => bool, 'error' => string|null]
 */
function send_smtp_email(string $to_email, string $to_name, string $subject, string $html_body): array
{
    // Step 1: Open TCP connection to SMTP server (e.g., smtp.gmail.com:587)
    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false,
        ],
    ]);

    $socket = @stream_socket_client(
        'tcp://' . SMTP_HOST . ':' . SMTP_PORT,
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if (!$socket) {
        return ['success' => false, 'error' => "Could not connect to SMTP server: {$errstr} ({$errno})"];
    }

    stream_set_timeout($socket, 15);

    // Step 2: Read initial server greeting (expects 220)
    $greeting = smtp_read_response($socket);
    if ((int) substr($greeting, 0, 3) !== 220) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP greeting error: ' . trim($greeting)];
    }

    // Step 3: Say EHLO to the SMTP server
    $res = smtp_send_command($socket, 'EHLO localhost', 250);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'error' => 'EHLO failed: ' . $res['response']];
    }

    // Step 4: Upgrade connection to TLS encryption if SMTP_USE_TLS is enabled
    if (SMTP_USE_TLS) {
        $res = smtp_send_command($socket, 'STARTTLS', 220);
        if (!$res['ok']) {
            fclose($socket);
            return ['success' => false, 'error' => 'STARTTLS failed: ' . $res['response']];
        }

        // Enable TLS encryption on the open socket
        $crypto_ok = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
        if (!$crypto_ok) {
            fclose($socket);
            return ['success' => false, 'error' => 'Failed to enable TLS encryption with SMTP server.'];
        }

        // Send EHLO again after starting TLS (required by SMTP standard)
        $res = smtp_send_command($socket, 'EHLO localhost', 250);
        if (!$res['ok']) {
            fclose($socket);
            return ['success' => false, 'error' => 'Post-TLS EHLO failed: ' . $res['response']];
        }
    }

    // Step 5: Authenticate using AUTH LOGIN (base64 username & app password)
    $res = smtp_send_command($socket, 'AUTH LOGIN', 334);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'error' => 'AUTH LOGIN failed: ' . $res['response']];
    }

    $res = smtp_send_command($socket, base64_encode(SMTP_USER), 334);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP username rejected: ' . $res['response']];
    }

    $res = smtp_send_command($socket, base64_encode(SMTP_PASSWORD), 235);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP password rejected: ' . $res['response']];
    }

    // Step 6: Set sender (MAIL FROM) and recipient (RCPT TO)
    $res = smtp_send_command($socket, 'MAIL FROM:<' . SMTP_FROM_EMAIL . '>', 250);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'error' => 'MAIL FROM failed: ' . $res['response']];
    }

    $res = smtp_send_command($socket, 'RCPT TO:<' . $to_email . '>', 250);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'error' => 'RCPT TO failed: ' . $res['response']];
    }

    // Step 7: Begin email data transmission (DATA expects 354)
    $res = smtp_send_command($socket, 'DATA', 354);
    if (!$res['ok']) {
        fclose($socket);
        return ['success' => false, 'error' => 'DATA command failed: ' . $res['response']];
    }

    // Build standard MIME headers + HTML body
    $safe_to_name   = str_replace(["\r", "\n"], '', $to_name);
    $safe_subject   = str_replace(["\r", "\n"], '', $subject);
    $encoded_body   = base64_encode($html_body);

    $headers  = 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . ">\r\n";
    $headers .= 'To: ' . $safe_to_name . ' <' . $to_email . ">\r\n";
    $headers .= 'Subject: ' . $safe_subject . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: base64\r\n";
    $headers .= 'Date: ' . date('r') . "\r\n";

    // End DATA with a single dot on its own line ("\r\n.\r\n")
    fwrite($socket, $headers . "\r\n" . chunk_split($encoded_body) . "\r\n.\r\n");
    $data_response = smtp_read_response($socket);

    // Step 8: Close connection cleanly with QUIT
    smtp_send_command($socket, 'QUIT', 221);
    fclose($socket);

    if ((int) substr($data_response, 0, 3) !== 250) {
        return ['success' => false, 'error' => 'Email delivery failed: ' . trim($data_response)];
    }

    return ['success' => true, 'error' => null];
}

/**
 * Helper to send a formatted 6-digit OTP verification email with Coursera styling.
 *
 * @param string $to_email Recipient email
 * @param string $to_name  Recipient full name
 * @param string $otp_code 6-digit verification code
 * @param string $purpose  'verify' (signup) or 'reset' (password reset)
 * @return array ['success' => bool, 'error' => string|null]
 */
function send_otp_email(string $to_email, string $to_name, string $otp_code, string $purpose = 'verify'): array
{
    $safe_name = htmlspecialchars($to_name, ENT_QUOTES, 'UTF-8');
    $safe_otp  = htmlspecialchars($otp_code, ENT_QUOTES, 'UTF-8');

    if ($purpose === 'reset') {
        $subject = 'Your Coursera Clone Password Reset Code: ' . $safe_otp;
        $heading = 'Reset Your Password';
        $intro   = 'We received a request to reset your password. Enter the 6-digit verification code below to set a new password.';
    } else {
        $subject = 'Verify Your Coursera Clone Account - OTP: ' . $safe_otp;
        $heading = 'Verify Your Email Address';
        $intro   = 'Welcome to Coursera Clone! Enter the 6-digit One-Time Password (OTP) below to activate your account and start learning.';
    }

    $html = '
    <div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;border:1px solid #e1e4e8;border-radius:10px;overflow:hidden;background:#ffffff;">
      <div style="background:#0056D2;padding:24px 32px;color:#ffffff;">
        <h1 style="margin:0;font-size:24px;letter-spacing:-0.5px;">coursera</h1>
      </div>
      <div style="padding:32px;color:#1f1f1f;">
        <h2 style="margin-top:0;color:#1f1f1f;font-size:20px;">' . $heading . '</h2>
        <p style="font-size:15px;line-height:1.6;">Hi ' . $safe_name . ',</p>
        <p style="font-size:15px;line-height:1.6;">' . $intro . '</p>
        <div style="margin:28px 0;text-align:center;background:#f3f8ff;border:2px dashed #0056D2;border-radius:8px;padding:20px;">
          <span style="font-size:34px;font-weight:bold;letter-spacing:8px;color:#0056D2;">' . $safe_otp . '</span>
        </div>
        <p style="font-size:13px;color:#555555;">This code expires in <strong>' . OTP_EXPIRY_MINUTES . ' minutes</strong>. If you did not request this email, you can safely ignore it.</p>
      </div>
      <div style="background:#f5f7f8;padding:16px 32px;text-align:center;font-size:12px;color:#666666;">
        &copy; ' . date('Y') . ' Coursera Clone &mdash; Online Learning Platform
      </div>
    </div>';

    return send_smtp_email($to_email, $to_name, $subject, $html);
}
