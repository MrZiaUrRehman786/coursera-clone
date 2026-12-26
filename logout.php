<?php
/**
 * ============================================================================
 * logout.php
 * Secure Session Termination & Logout
 * ============================================================================
 * Clears all session variables, expires the session cookie, destroys the
 * session on the server, and redirects the user to login.php.
 */

require_once __DIR__ . '/includes/helpers.php';
start_secure_session();

// Wipe session data
$_SESSION = [];

// Delete the session cookie in the browser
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

// Start a fresh session just to show the logout confirmation message
session_start();
set_flash('info', 'You have been logged out safely.');
header('Location: login.php');
exit;
