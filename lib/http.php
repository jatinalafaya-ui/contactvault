<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validate.php';

function handleCors(): void
{
    $allowed = array_filter(array_map('trim', explode(',', getenv('CORS_ORIGINS') ?: '')));
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    if ($origin !== '' && in_array($origin, $allowed, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Max-Age: 600');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function requireMethod(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        sendError(405, 'Method not allowed');
    }
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        sendError(400, 'Request body is empty');
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        sendError(400, 'Request body must be a JSON object');
    }
    return $data;
}

function sendJson(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function sendError(int $status, string $message): never
{
    sendJson($status, ['error' => $message]);
}

// Every endpoint runs its body through this so a DB failure never leaks a stack trace to the client.
function runEndpoint(callable $handler): void
{
    handleCors();
    try {
        $handler();
    } catch (mysqli_sql_exception $e) {
        error_log('ContactVault DB error: ' . $e->getMessage());
        sendError(500, 'Database error, please try again');
    } catch (Throwable $e) {
        error_log('ContactVault error: ' . $e->getMessage());
        sendError(500, 'Server error, please try again');
    }
}
