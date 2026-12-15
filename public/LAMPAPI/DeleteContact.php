<?php

require_once __DIR__ . '/../../lib/http.php';

runEndpoint(function () {
    requireMethod('DELETE');
    $userId = requireUserId();
    $id = validateContactId($_GET['id'] ?? null);

    $conn = getConnection();
    $stmt = $conn->prepare('DELETE FROM Contacts WHERE ID = ? AND UserID = ?');
    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();
    $conn->close();

    if ($deleted === 0) {
        sendError(404, 'Contact not found');
    }
    sendJson(200, ['id' => $id, 'error' => '']);
});
