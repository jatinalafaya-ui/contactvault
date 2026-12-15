<?php

function getConnection(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $host = getenv('DB_HOST') ?: 'localhost';
    $user = getenv('DB_USER');
    $pass = getenv('DB_PASS');
    $name = getenv('DB_NAME');

    if ($user === false || $pass === false || $name === false) {
        throw new RuntimeException('Database environment variables are not set');
    }

    $conn = new mysqli($host, $user, $pass, $name);
    $conn->set_charset('utf8mb4');
    return $conn;
}
