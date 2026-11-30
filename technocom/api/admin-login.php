<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

start_admin_session();

$input = json_decode(file_get_contents('php://input') ?: '', true) ?? [];
$username = trim((string) ($input['username'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($username === '' || $password === '') {
    json_response(422, ['error' => 'Username and password are required.']);
}

$statement = database()->prepare(
    'SELECT username, password_hash FROM admin_users WHERE username = :username LIMIT 1'
);
$statement->execute([':username' => $username]);
$admin = $statement->fetch();

if (!$admin || !password_verify($password, $admin['password_hash'])) {
    json_response(401, ['error' => 'Invalid credentials.']);
}

$_SESSION['admin_username'] = $admin['username'];
json_response(200, ['username' => $admin['username']]);