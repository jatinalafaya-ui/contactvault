<?php

require_once __DIR__ . '/../../lib/http.php';

runEndpoint(function () {
    requireMethod('POST');
    $in = readJsonBody();

    $login = cleanString($in, 'login');
    $password = is_string($in['password'] ?? null) ? $in['password'] : '';

    if ($login === '' || $password === '') {
        sendError(400, 'Username and password are required');
    }

    $conn = getConnection();
    $stmt = $conn->prepare('SELECT ID, FirstName, LastName, Password FROM Users WHERE Login = ?');
    $stmt->bind_param('s', $login);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Hash against a dummy value when the user doesn't exist so response time
    // doesn't reveal which usernames are registered.
    $storedHash = $user['Password'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    $passwordOk = password_verify($password, $storedHash);

    if (!$user || !$passwordOk) {
        $conn->close();
        sendError(401, 'Incorrect username or password');
    }

    $id = (int) $user['ID'];
    $stmt = $conn->prepare('UPDATE Users SET DateLastLoggedIn = NOW() WHERE ID = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    sendJson(200, [
        'id' => $id,
        'firstName' => $user['FirstName'],
        'lastName' => $user['LastName'],
        'token' => createToken($id, $user['FirstName'], $user['LastName']),
        'error' => '',
    ]);
});
