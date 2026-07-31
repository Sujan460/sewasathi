<?php
/**
 * SewaSathi - Database Connection
 * Uses PDO with prepared statements only (see SRS NFR-2: Security).
 */

$DB_HOST = "localhost";
$DB_NAME = "sewasathi";
$DB_USER = "root";
$DB_PASS = "";          // WAMP default is empty. Change for production.

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}
