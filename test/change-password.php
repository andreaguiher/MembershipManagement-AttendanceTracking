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
require_once "password-policy.php";

$data = json_decode(file_get_contents("php://input"), true);

$userId = filter_var($data["user_id"] ?? null, FILTER_VALIDATE_INT);
$currentPassword = $data["current_password"] ?? null;
$newPassword = $data["new_password"] ?? null;
$confirmPassword = $data["confirm_password"] ?? null;

if (
    $userId === false ||
    $userId === null ||
    $userId < 1 ||
    !is_string($currentPassword) ||
    $currentPassword === "" ||
    !is_string($newPassword) ||
    $newPassword === "" ||
    !is_string($confirmPassword) ||
    $confirmPassword === ""
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "User ID, current password, and new password are required."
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

if ($newPassword !== $confirmPassword) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "The new passwords do not match."
    ]);

    exit;
}

if (!password_is_within_limit($newPassword)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => password_length_message()
    ]);

    exit;
}

if (!password_meets_requirements($newPassword)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => password_requirements_message()
    ]);

    exit;
}

try {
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

    $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("update User set password_hash = ? where user_id = ?");
    $stmt->execute([$newPasswordHash, $userId]);

    echo json_encode([
        "success" => true,
        "message" => "Password changed successfully.",
        "username" => $user["username"]
    ]);
} catch (PDOException $e) {
    error_log("Unable to change user password: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to change the password."
    ]);
}
