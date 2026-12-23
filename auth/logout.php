<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init_session.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $cookieParameters = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParameters['path'],
        $cookieParameters['domain'],
        (bool) $cookieParameters['secure'],
        (bool) $cookieParameters['httponly']
    );
}

session_destroy();
header('Location: ' . APP_BASE_URL . '/auth/login.php');
exit;
