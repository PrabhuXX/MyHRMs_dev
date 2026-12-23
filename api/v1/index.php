<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/ApiKernel.php';

$securityHeaders = [
    'X-Content-Type-Options: nosniff',
    'X-Frame-Options: DENY',
    'Referrer-Policy: no-referrer',
    'Cache-Control: no-store',
];
foreach ($securityHeaders as $header) {
    header($header);
}
header('Content-Type: application/json; charset=utf-8');

$allowOrigin = getenv('HRMS_API_CORS_ALLOW_ORIGIN');
$allowOrigin = $allowOrigin === false ? '' : trim($allowOrigin);
$corsEnabled = $allowOrigin !== '';
if ($corsEnabled) {
    header('Access-Control-Allow-Origin: ' . $allowOrigin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    header('Access-Control-Max-Age: 86400');
}

if ($method === 'OPTIONS' && $corsEnabled) {
    http_response_code(204);
    exit;
}

function apiRespond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$rawBody = file_get_contents('php://input');
if ($rawBody === false) {
    apiRespond(400, ['error' => ['code' => 'invalid_request', 'message' => 'Unable to read request body.']]);
}
if (strlen($rawBody) > 1024 * 1024) {
    apiRespond(413, ['error' => ['code' => 'payload_too_large', 'message' => 'Request body exceeds 1 MiB.']]);
}

$body = [];
if ($rawBody !== '') {
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') {
        apiRespond(415, ['error' => ['code' => 'unsupported_media_type', 'message' => 'Use application/json.']]);
    }
    $decoded = json_decode($rawBody, true);
    if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
        apiRespond(400, ['error' => ['code' => 'invalid_json', 'message' => 'Request body must be a JSON object.']]);
    }
    $body = $decoded;
}

if (getenv('HRMS_API_REQUIRE_HTTPS') === '1' && empty($_SERVER['HTTPS'])) {
    apiRespond(400, ['error' => ['code' => 'https_required', 'message' => 'HTTPS is required.']]);
}

$dsn = getenv('HRMS_API_DSN');
if (!is_string($dsn) || trim($dsn) === '') {
    apiRespond(503, ['error' => ['code' => 'service_unavailable', 'message' => 'API database configuration is missing.']]);
}

try {
    $user = getenv('HRMS_API_DB_USER');
    $password = getenv('HRMS_API_DB_PASSWORD');
    $pdo = new PDO(
        $dsn,
        $user === false ? null : $user,
        $password === false ? null : $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $kernel = new ApiKernel($pdo);
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    if (!is_array($headers)) {
        $headers = [];
    }
    if (isset($_SERVER['HTTP_AUTHORIZATION']) && !isset($headers['Authorization'])) {
        $headers['Authorization'] = $_SERVER['HTTP_AUTHORIZATION'];
    }
    $response = $kernel->handle(
        $method,
        $_SERVER['REQUEST_URI'] ?? '/',
        $headers,
        $body,
        $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
    );
    http_response_code((int) $response['status']);
    foreach (($response['headers'] ?? []) as $name => $value) {
        header($name . ': ' . $value);
    }
    echo json_encode($response['body'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('HRMS API bootstrap failed: ' . get_class($e));
    apiRespond(503, ['error' => ['code' => 'service_unavailable', 'message' => 'The API is temporarily unavailable.']]);
}
