<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');
start_admin_session();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => 'Strict',
    ]);
}
session_destroy();

json_response(200, ['message' => 'Signed out.']);
