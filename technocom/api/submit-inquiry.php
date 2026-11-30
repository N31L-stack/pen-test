<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Only POST requests are accepted.']);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== 0) {
    respond(415, ['error' => 'Send the inquiry as JSON.']);
}

$rawBody = file_get_contents('php://input', false, null, 0, 8193);
if ($rawBody === false || strlen($rawBody) > 8192) {
    respond(413, ['error' => 'The inquiry is too large.']);
}

try {
    $input = json_decode($rawBody, true, 16, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    respond(400, ['error' => 'The inquiry data is not valid JSON.']);
}

if (!is_array($input)) {
    respond(400, ['error' => 'The inquiry data must be an object.']);
}

$name = trim(is_string($input['name'] ?? null) ? $input['name'] : '');
$email = trim(is_string($input['email'] ?? null) ? $input['email'] : '');
$address = trim(is_string($input['address'] ?? null) ? $input['address'] : '');
$product = is_string($input['product'] ?? null) ? $input['product'] : '';
$privacyConsent = ($input['privacy_consent'] ?? null) === true;

$characterLength = static function (string $value): int {
    $count = preg_match_all('/./us', $value);
    return $count === false ? PHP_INT_MAX : $count;
};

$products = [
    'IP PABX / PBX and Nurse Call',
    'CCTV / Surveillance Security',
    'Fire and Burglar Alarm (FDAS)',
    'Public Address / Audio',
    'Data Networking / Structured Cabling',
    'Biometrics / Queuing / Synchro-Clock',
    'Other',
];

foreach ([$name, $email, $address] as $value) {
    if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value) === 1) {
        respond(422, ['error' => 'Remove unsupported control characters from the inquiry.']);
    }
}

if ($name === '' || $characterLength($name) > 120) {
    respond(422, ['error' => 'Enter a name of 1 to 120 characters.']);
}
if ($email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    respond(422, ['error' => 'Enter a valid email address (maximum 254 characters).']);
}
if ($address === '' || $characterLength($address) > 500) {
    respond(422, ['error' => 'Enter an address of 1 to 500 characters.']);
}
if (!in_array($product, $products, true)) {
    respond(422, ['error' => 'Choose a product or system from the list.']);
}
if (!$privacyConsent) {
    respond(422, ['error' => 'Consent is required to store and respond to this inquiry.']);
}

$dbHost = getenv('DB_HOST');
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPassword = getenv('DB_PASSWORD');

if ($dbHost === false || $dbName === false || $dbUser === false || $dbPassword === false) {
    error_log('Inquiry endpoint is missing one or more DB_HOST, DB_NAME, DB_USER, or DB_PASSWORD settings.');
    respond(503, ['error' => 'Inquiry storage is not configured. Please contact the site administrator.']);
}

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $statement = $pdo->prepare(
        'INSERT INTO inquiries (name, email, address, product, privacy_consent)
         VALUES (:name, :email, :address, :product, :privacy_consent)'
    );
    $statement->execute([
        ':name' => $name,
        ':email' => $email,
        ':address' => $address,
        ':product' => $product,
        ':privacy_consent' => 1,
    ]);
} catch (PDOException $exception) {
    error_log('Inquiry database operation failed (SQLSTATE ' . $exception->getCode() . ').');
    respond(503, ['error' => 'We could not save your inquiry right now. Please try again later.']);
}

respond(201, ['message' => 'Thank you. Your inquiry has been received.']);
