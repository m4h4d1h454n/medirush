<?php
/**
 * MediRush.BD — Logout
 */

declare(strict_types=1);

session_start([
    'save_path'        => '/var/lib/php/session_medirush',
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

// Clear session data
$_SESSION = [];

// Remove session cookie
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

$isTimeout = ($_GET['timeout'] ?? '') === '1';
header('Location: login.php' . ($isTimeout ? '?timeout=1' : ''));
exit;
