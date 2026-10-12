<?php

header("Content-Type: application/json; charset=utf-8");
session_start();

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

try {
    $stmt = $pdo->query("select user_id, username, email from User order by username, user_id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "users" => $users,
        "current_user_id" => isset($_SESSION["user_id"]) ? (int) $_SESSION["user_id"] : null
    ]);
} catch (PDOException $e) {
    error_log("Unable to retrieve users: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve users."
    ]);
}
