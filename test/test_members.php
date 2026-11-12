<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    header("Allow: GET");

    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are allowed."
    ]);

    exit;
}

require_once "db.php";
require_non_light_user($pdo);

try {
    $columns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $memberCount = (int) $pdo->query("SELECT COUNT(*) FROM MEMBER")->fetchColumn();

    echo json_encode([
        "success" => true,
        "database_connection" => "successful",
        "member_table" => "accessible",
        "member_count" => $memberCount,
        "columns" => array_column($columns, "Field")
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $e) {
    error_log("Unable to test MEMBER table access: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "database_connection" => "successful",
        "member_table" => "inaccessible",
        "message" => "The database connected, but the MEMBER table could not be read."
    ]);
}
