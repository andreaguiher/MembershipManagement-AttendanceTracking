<?php

date_default_timezone_set("America/New_York");

$host = "Mysql.finance.messiahhbg.org";
$dbname = "finance_messiahhbg_org";
$username = "financemessiahhb";
$password = "XS8vP9Nc";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET time_zone = 'America/New_York'");

} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");

    echo json_encode([
        "success" => false,
        "message" => "The database is temporarily unavailable. Please check the server configuration."
    ]);

    exit;
}