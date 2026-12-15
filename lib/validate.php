<?php

// Character count without needing the mbstring extension. Returns PHP_INT_MAX
// for invalid UTF-8 so bad input fails the length check instead of slipping through.
function textLength(string $value): int
{
    $count = preg_match_all('/./su', $value);
    return $count === false ? PHP_INT_MAX : $count;
}

function cleanString(array $data, string $key): string
{
    $value = $data[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return trim($value);
}

function validateContact(array $data): array
{
    $contact = [
        'firstName' => cleanString($data, 'firstName'),
        'lastName' => cleanString($data, 'lastName'),
        'phone' => cleanString($data, 'phone'),
        'email' => cleanString($data, 'email'),
    ];

    if ($contact['firstName'] === '') {
        sendError(400, 'First name is required');
    }
    if (textLength($contact['firstName']) > 50 || textLength($contact['lastName']) > 50) {
        sendError(400, 'Names must be 50 characters or fewer');
    }
    if ($contact['phone'] === '' && $contact['email'] === '') {
        sendError(400, 'Enter a phone number or an email address');
    }
    if ($contact['phone'] !== '' && !preg_match('/^\+?[0-9 ()\-.]{7,20}$/', $contact['phone'])) {
        sendError(400, 'Phone number can only contain digits, spaces, and ( ) - . +');
    }
    if ($contact['email'] !== '' && (textLength($contact['email']) > 100 || !filter_var($contact['email'], FILTER_VALIDATE_EMAIL))) {
        sendError(400, 'Email address is not valid');
    }

    return $contact;
}

function validateContactId(mixed $value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        sendError(400, 'A valid contact id is required');
    }
    return $id;
}
