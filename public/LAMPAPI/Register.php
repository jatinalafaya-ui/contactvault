<?php

require_once __DIR__ . '/../../lib/http.php';

runEndpoint(function () {
    requireMethod('POST');
    $in = readJsonBody();

    $firstName = cleanString($in, 'firstName');
    $lastName = cleanString($in, 'lastName');
    $login = cleanString($in, 'login');
    $password = is_string($in['password'] ?? null) ? $in['password'] : '';

    if ($firstName === '' || $lastName === '') {
        sendError(400, 'First and last name are required');
    }
    if (textLength($firstName) > 50 || textLength($lastName) > 50) {
        sendError(400, 'Names must be 50 characters or fewer');
    }
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $login)) {
        sendError(400, 'Username must be 3-50 characters: letters, numbers, dot, dash, or underscore');
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        sendError(400, 'Password must be 8-72 characters');
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $conn = getConnection();

    try {
        $stmt = $conn->prepare('INSERT INTO Users (FirstName, LastName, Login, Password, DateLastLoggedIn) VALUES (?, ?, ?, ?, NOW())');
        $stmt->bind_param('ssss', $firstName, $lastName, $login, $hash);
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            sendError(409, 'That username is already taken');
        }
        throw $e;
    }

    $id = (int) $conn->insert_id;
    $stmt->close();
    $conn->close();

    sendJson(201, [
        'id' => $id,
        'firstName' => $firstName,
        'lastName' => $lastName,
        'token' => createToken($id, $firstName, $lastName),
        'error' => '',
    ]);
});
