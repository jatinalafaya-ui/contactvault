<?php

require_once __DIR__ . '/../../lib/http.php';

runEndpoint(function () {
    requireMethod('PUT');
    $userId = requireUserId();
    $in = readJsonBody();
    $id = validateContactId($in['id'] ?? null);
    $contact = validateContact($in);

    $conn = getConnection();

    // Check ownership first. affected_rows is 0 when nothing changed, so it
    // can't tell "not yours" apart from "saved with the same values".
    $stmt = $conn->prepare('SELECT ID FROM Contacts WHERE ID = ? AND UserID = ?');
    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc() !== null;
    $stmt->close();

    if (!$exists) {
        $conn->close();
        sendError(404, 'Contact not found');
    }

    $stmt = $conn->prepare('UPDATE Contacts SET FirstName = ?, LastName = ?, Phone = ?, Email = ? WHERE ID = ? AND UserID = ?');
    $stmt->bind_param('ssssii', $contact['firstName'], $contact['lastName'], $contact['phone'], $contact['email'], $id, $userId);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    sendJson(200, ['id' => $id] + $contact + ['error' => '']);
});
