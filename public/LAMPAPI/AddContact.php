<?php

require_once __DIR__ . '/../../lib/http.php';

runEndpoint(function () {
    requireMethod('POST');
    $userId = requireUserId();
    $contact = validateContact(readJsonBody());

    $conn = getConnection();
    $stmt = $conn->prepare('INSERT INTO Contacts (UserID, FirstName, LastName, Phone, Email) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('issss', $userId, $contact['firstName'], $contact['lastName'], $contact['phone'], $contact['email']);
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();
    $conn->close();

    sendJson(201, ['id' => $id] + $contact + ['error' => '']);
});
