<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../api/bootstrap.php';

$username = trim(getenv('ADMIN_USERNAME') ?: '');
$password = getenv('ADMIN_INITIAL_PASSWORD');
if ($username === '' || strlen($username) > 80) {
    fwrite(STDERR, "Set ADMIN_USERNAME to a name of 1 to 80 characters.\n");
    exit(1);
}
if ($password === false || strlen($password) < 14 || strlen($password) > 72) {
    fwrite(STDERR, "Set ADMIN_INITIAL_PASSWORD to a unique password of 14 to 72 bytes.\n");
    exit(1);
}

try {
    $pdo = database();
    $count = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    if ($count !== 0) {
        fwrite(STDERR, "An administrator already exists. This setup script only creates the initial admin.\n");
        exit(1);
    }

    $statement = $pdo->prepare(
        'INSERT INTO admin_users (username, password_hash) VALUES (:username, :password_hash)'
    );
    $statement->execute([
        ':username' => $username,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
} catch (PDOException $exception) {
    $driverCode = $exception->errorInfo[1] ?? 'unknown';
    $details = $exception->errorInfo[2] ?? $exception->getMessage();
    error_log(
        'Initial administrator setup failed (SQLSTATE ' . $exception->getCode()
        . ', driver code ' . $driverCode . '): ' . $details
    );
    fwrite(
        STDERR,
        'Database operation failed (SQLSTATE ' . $exception->getCode()
        . ', driver code ' . $driverCode . '): ' . $details . "\n"
    );
    exit(1);
} catch (RuntimeException $exception) {
    error_log($exception->getMessage());
    fwrite(STDERR, "Database settings are incomplete.\n");
    exit(1);
} finally {
    putenv('ADMIN_INITIAL_PASSWORD');
}

fwrite(STDOUT, "Initial administrator created.\n");
