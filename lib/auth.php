<?php

const TOKEN_LIFETIME_SECONDS = 8 * 60 * 60;

function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data): string|false
{
    $padded = str_pad(strtr($data, '-_', '+/'), strlen($data) + (4 - strlen($data) % 4) % 4, '=');
    return base64_decode($padded, true);
}

function getJwtSecret(): string
{
    $secret = getenv('JWT_SECRET');
    if ($secret === false || strlen($secret) < 32) {
        throw new RuntimeException('JWT_SECRET is missing or shorter than 32 characters');
    }
    return $secret;
}

// Standard HS256 JWT: header.payload.signature
function createToken(int $userId, string $firstName, string $lastName): string
{
    $now = time();
    $header = base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64UrlEncode(json_encode([
        'sub' => $userId,
        'firstName' => $firstName,
        'lastName' => $lastName,
        'iat' => $now,
        'exp' => $now + TOKEN_LIFETIME_SECONDS,
    ]));
    $signature = base64UrlEncode(hash_hmac('sha256', "$header.$payload", getJwtSecret(), true));

    return "$header.$payload.$signature";
}

function verifyToken(string $token): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }
    [$header, $payload, $signature] = $parts;

    $expected = base64UrlEncode(hash_hmac('sha256', "$header.$payload", getJwtSecret(), true));
    if (!hash_equals($expected, $signature)) {
        return null;
    }

    $headerData = json_decode((string) base64UrlDecode($header), true);
    if (!is_array($headerData) || ($headerData['alg'] ?? '') !== 'HS256') {
        return null;
    }

    $claims = json_decode((string) base64UrlDecode($payload), true);
    if (!is_array($claims) || !isset($claims['sub'], $claims['exp'])) {
        return null;
    }
    if ((int) $claims['exp'] < time()) {
        return null;
    }
    return $claims;
}

// The user ID always comes from the verified token, never from the request body,
// so one user can't read or change another user's contacts by editing a request.
function getAuthorizationHeader(): string
{
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return $_SERVER['HTTP_AUTHORIZATION'];
    }
    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    // Apache with mod_php doesn't put Authorization into $_SERVER by default.
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                return $value;
            }
        }
    }
    return '';
}

function requireUserId(): int
{
    $header = getAuthorizationHeader();
    if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
        sendError(401, 'Missing or invalid Authorization header');
    }

    $claims = verifyToken($m[1]);
    if ($claims === null) {
        sendError(401, 'Session expired, please log in again');
    }
    return (int) $claims['sub'];
}
