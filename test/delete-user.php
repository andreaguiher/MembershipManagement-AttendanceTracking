<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: POST");

    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);

    exit;
}

require_once "db.php";
require_non_light_user($pdo);
require_once "password-policy.php";

$data = json_decode(file_get_contents("php://input"), true);
$userId = filter_var($data["user_id"] ?? null, FILTER_VALIDATE_INT);
$currentPassword = $data["current_password"] ?? null;

if (
    $userId === false ||
    $userId === null ||
    $userId < 1 ||
    !is_string($currentPassword) ||
    $currentPassword === ""
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "User ID and current password are required."
    ]);

    exit;
}

if (!password_is_within_limit($currentPassword)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => password_length_message()
    ]);

    exit;
}

try {
    if ((int) $_SESSION["user_id"] === $userId) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "message" => "You cannot delete the account you are currently signed in with."
        ]);

        exit;
    }

    $stmt = $pdo->prepare("select username, password_hash from User where user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($currentPassword, $user["password_hash"])) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "The current password is incorrect."
        ]);

        exit;
    }

    $stmt = $pdo->prepare("delete from User where user_id = ?");
    $stmt->execute([$userId]);

    echo json_encode([
        "success" => true,
        "message" => "User deleted successfully.",
        "username" => $user["username"]
    ]);
} catch (PDOException $e) {
    error_log("Unable to delete user: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to delete this user. The account may still be linked to other records."
    ]);
}
