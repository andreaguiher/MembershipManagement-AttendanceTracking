<?php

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
$token = is_array($data) ? ($data["token"] ?? null) : null;
$newPassword = is_array($data) ? ($data["new_password"] ?? null) : null;
$confirmPassword = is_array($data) ? ($data["confirm_password"] ?? null) : null;

if (
    !is_string($token) ||
    preg_match('/\A[A-Za-z0-9_-]{43}\z/', $token) !== 1 ||
    !is_string($newPassword) ||
    $newPassword === "" ||
    !is_string($confirmPassword) ||
    $confirmPassword === ""
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A valid reset link and both password fields are required."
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
    $tokenHash = hash("sha256", $token);
    $pdo->beginTransaction();
    $findToken = $pdo->prepare(
        "select user_id from password_reset_tokens where token_hash = ?"
    );
    $findToken->execute([$tokenHash]);
    $userId = $findToken->fetchColumn();

    if ($userId === false) {
        $pdo->rollBack();
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This reset link is invalid or has expired. Request a new one."
        ]);

        exit;
    }

    $userId = (int) $userId;
    $lockUser = $pdo->prepare("select user_id from User where user_id = ? for update");
    $lockUser->execute([$userId]);
    if ($lockUser->fetchColumn() === false) {
        $pdo->rollBack();
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This reset link is invalid or has expired. Request a new one."
        ]);

        exit;
    }

    $activeToken = $pdo->prepare(
        "select token_hash from password_reset_tokens "
        . "where user_id = ? and token_hash = ? and expires_at > UTC_TIMESTAMP() for update"
    );
    $activeToken->execute([$userId, $tokenHash]);
    if ($activeToken->fetchColumn() === false) {
        $pdo->rollBack();
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This reset link is invalid or has expired. Request a new one."
        ]);

        exit;
    }

    $stmt = $pdo->prepare("select password_hash from User where user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        throw new RuntimeException("The password-reset account disappeared while locked.");
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $pdo->prepare("update User set password_hash = ? where user_id = ?");
    $update->execute([$passwordHash, $userId]);
    $consumeToken = $pdo->prepare(
        "delete from password_reset_tokens where user_id = ? and token_hash = ?"
    );
    $consumeToken->execute([$userId, $tokenHash]);
    if ($consumeToken->rowCount() !== 1) {
        throw new RuntimeException("The password-reset token could not be consumed.");
    }
    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Your password has been changed. You can now sign in."
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Unable to complete password reset: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to change the password. Please try again later."
    ]);
}
