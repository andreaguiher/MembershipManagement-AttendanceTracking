<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");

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
    $stmt = $pdo->query(
        "select user_id, username, email, church_role_id, membership_access, finance_access
         from User
         order by username, user_id"
    );
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as &$user) {
        $user["membership_access"] = (bool) $user["membership_access"];
        $user["finance_access"] = (bool) $user["finance_access"];
    }
    unset($user);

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
