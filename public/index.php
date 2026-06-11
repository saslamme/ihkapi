<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

header('Content-Type: application/json; charset=utf-8');

function sendJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit;
}

function getHeaderValue(string $name): ?string
{
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

    if (isset($_SERVER[$serverKey]) && is_string($_SERVER[$serverKey])) {
        return $_SERVER[$serverKey];
    }

    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $headerName => $value) {
            if (strcasecmp((string) $headerName, $name) === 0) {
                return (string) $value;
            }
        }
    }

    return null;
}

function loadConfig(): array
{
    $configFile = dirname(__DIR__) . '/config/config.php';

    if (!is_file($configFile)) {
        throw new RuntimeException('Missing config.php');
    }

    $config = require $configFile;

    if (!is_array($config)) {
        throw new RuntimeException('Invalid config.php');
    }

    return $config;
}

function createPdo(array $config): PDO
{
    $database = $config['database'] ?? [];

    $host = (string) ($database['host'] ?? 'localhost');
    $port = (int) ($database['port'] ?? 3306);
    $name = (string) ($database['name'] ?? '');
    $charset = (string) ($database['charset'] ?? 'utf8mb4');
    $user = (string) ($database['user'] ?? '');
    $password = (string) ($database['password'] ?? '');

    if ($name === '' || $user === '') {
        throw new RuntimeException('Incomplete database config');
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

    return new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function extractCardUidFromPath(string $requestUri): ?string
{
    $path = parse_url($requestUri, PHP_URL_PATH);

    if (!is_string($path)) {
        return null;
    }

    $path = rtrim($path, '/');

    if (preg_match('#^/cards/([^/]+)/status$#', $path, $matches) !== 1) {
        return null;
    }

    return rawurldecode($matches[1]);
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        sendJson(405, [
            'status' => 'INVALID_REQUEST',
            'reason' => 'Methode nicht erlaubt',
        ]);
    }

    $cardUid = extractCardUidFromPath((string) ($_SERVER['REQUEST_URI'] ?? ''));

    if ($cardUid === null) {
        sendJson(404, [
            'status' => 'UNKNOWN',
            'reason' => 'Route nicht gefunden',
        ]);
    }

    if ($cardUid === '' || strlen($cardUid) > 32 || preg_match('/\A[0-9A-Fa-f]+\z/', $cardUid) !== 1) {
        sendJson(400, [
            'status' => 'INVALID_REQUEST',
            'reason' => 'Ungültige Karten-ID',
        ]);
    }

    $cardUid = strtoupper($cardUid);
    $config = loadConfig();
    $configuredApiKey = trim((string) ($config['api_key'] ?? ''));

    if ($configuredApiKey !== '') {
        $providedApiKey = getHeaderValue('X-Api-Key');
        if ($providedApiKey === null || !hash_equals($configuredApiKey, $providedApiKey)) {
            sendJson(401, [
                'status' => 'INVALID_REQUEST',
                'reason' => 'Ungültiger API-Key',
            ]);
        }
    }

    $pdo = createPdo($config);
    $statement = $pdo->prepare(
        'SELECT card_uid, status, holder_name, valid_until, reason FROM adr_cards WHERE card_uid = :card_uid LIMIT 1'
    );
    $statement->execute(['card_uid' => $cardUid]);
    $card = $statement->fetch();

    if ($card === false) {
        sendJson(404, [
            'status' => 'UNKNOWN',
            'reason' => 'Karte nicht gefunden',
        ]);
    }

    sendJson(200, [
        'cardUid' => $card['card_uid'],
        'status' => $card['status'],
        'holderName' => $card['holder_name'],
        'validUntil' => $card['valid_until'],
        'reason' => $card['reason'],
    ]);
} catch (Throwable $exception) {
    error_log($exception->getMessage());

    sendJson(500, [
        'status' => 'TECHNICAL_ERROR',
        'reason' => 'Technischer Fehler',
    ]);
}
