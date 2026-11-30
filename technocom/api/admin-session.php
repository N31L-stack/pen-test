<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
start_admin_session();

if (!is_admin_authenticated()) {
    json_response(200, ['authenticated' => false]);
}

json_response(200, [
    'authenticated' => true,
    'username' => $_SESSION['admin_username'],
]);
