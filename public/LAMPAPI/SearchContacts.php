<?php

require_once __DIR__ . '/../../lib/http.php';

const MAX_RESULTS = 100;
const MAX_TERMS = 5;

function escapeLike(string $term): string
{
    return addcslashes($term, '\\%_');
}

runEndpoint(function () {
    requireMethod('GET');
    $userId = requireUserId();

    $search = trim((string) ($_GET['search'] ?? ''));
    if (textLength($search) > 100) {
        sendError(400, 'Search text must be 100 characters or fewer');
    }

    // Each word has to match somewhere (first, last, email, or phone), so
    // "jo smi" finds "John Smith". Digit-only words also match the phone
    // number with its formatting stripped, so "4075551" finds "(407) 555-1234".
    $terms = array_slice(preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY), 0, MAX_TERMS);

    $sql = 'SELECT ID, FirstName, LastName, Phone, Email FROM Contacts WHERE UserID = ?';
    $types = 'i';
    $params = [$userId];

    foreach ($terms as $term) {
        $like = '%' . escapeLike($term) . '%';
        $sql .= ' AND (FirstName LIKE ? OR LastName LIKE ? OR Email LIKE ? OR Phone LIKE ?';
        $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);

        if (ctype_digit($term)) {
            $sql .= " OR REGEXP_REPLACE(Phone, '[^0-9]', '') LIKE ?";
            $types .= 's';
            $params[] = $like;
        }
        $sql .= ')';
    }
    $sql .= ' ORDER BY LastName, FirstName, ID LIMIT ' . MAX_RESULTS;

    $conn = getConnection();
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result();

    $results = [];
    while ($row = $rows->fetch_assoc()) {
        $results[] = [
            'id' => (int) $row['ID'],
            'firstName' => $row['FirstName'],
            'lastName' => $row['LastName'],
            'phone' => $row['Phone'],
            'email' => $row['Email'],
        ];
    }
    $stmt->close();
    $conn->close();

    sendJson(200, ['results' => $results, 'count' => count($results), 'error' => '']);
});
