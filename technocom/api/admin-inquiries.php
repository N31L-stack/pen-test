<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
require_admin();

$query = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$pageInput = $_GET['page'] ?? '1';
if (!is_string($pageInput) && !is_int($pageInput)) {
    json_response(422, ['error' => 'Page must be a positive number.']);
}
$page = filter_var($pageInput, FILTER_VALIDATE_INT);
if ($page === false || $page < 1) {
    json_response(422, ['error' => 'Page must be a positive number.']);
}
if (strlen($query) > 200) {
    json_response(422, ['error' => 'Search text must be 200 characters or fewer.']);
}
$pageSize = 50;
$offset = ($page - 1) * $pageSize;

try {
    $pdo = database();

    if ($query === '') {
        $countStatement = $pdo->query('SELECT COUNT(*) FROM inquiries');
        $total = (int) $countStatement->fetchColumn();
        $statement = $pdo->prepare(
            'SELECT id, name, email, address, product, privacy_consent, created_at
             FROM inquiries
             ORDER BY created_at DESC, id DESC
             LIMIT :page_size OFFSET :offset'
        );
    } else {
        $escapedQuery = strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $pattern = '%' . $escapedQuery . '%';
        $where = "name LIKE :name ESCAPE '!' OR email LIKE :email ESCAPE '!'"
            . " OR address LIKE :address ESCAPE '!' OR product LIKE :product ESCAPE '!'";
        $countStatement = $pdo->prepare("SELECT COUNT(*) FROM inquiries WHERE {$where}");
        $countStatement->execute([
            ':name' => $pattern,
            ':email' => $pattern,
            ':address' => $pattern,
            ':product' => $pattern,
        ]);
        $total = (int) $countStatement->fetchColumn();

        $statement = $pdo->prepare(
            "SELECT id, name, email, address, product, privacy_consent, created_at
             FROM inquiries
             WHERE {$where}
             ORDER BY created_at DESC, id DESC
             LIMIT :page_size OFFSET :offset"
        );
        $statement->bindValue(':name', $pattern);
        $statement->bindValue(':email', $pattern);
        $statement->bindValue(':address', $pattern);
        $statement->bindValue(':product', $pattern);
    }

    $statement->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
    $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    $inquiries = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Administrator inquiry query failed (SQLSTATE ' . $exception->getCode() . ').');
    json_response(503, ['error' => 'Consultation records are unavailable right now.']);
} catch (RuntimeException $exception) {
    error_log($exception->getMessage());
    json_response(503, ['error' => 'The database is not configured. Please contact the site administrator.']);
}

json_response(200, [
    'inquiries' => $inquiries,
    'page' => $page,
    'page_size' => $pageSize,
    'total' => $total,
]);
