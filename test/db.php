<?php

$host = getenv("DB_HOST");
$dbname = getenv("DB_NAME");
$username = getenv("DB_USER");
$password = getenv("DB_PASSWORD");

if (
    $host === false ||
    $dbname === false ||
    $username === false ||
    $password === false ||
    $host === "" ||
    $dbname === "" ||
    $username === ""
) {
    error_log("Database connection is not configured. Set DB_HOST, DB_NAME, DB_USER, and DB_PASSWORD.");
    http_response_code(500);
    die("Database connection is not configured.");
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    die("Database connection failed.");
}
