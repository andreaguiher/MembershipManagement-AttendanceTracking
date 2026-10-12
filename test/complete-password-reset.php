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
    preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1 ||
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

if (!password_meets_requirements($newPassword)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => password_requirements_message()
    ]);

    exit;
}

try {
    $pdo->beginTransaction();

    $tokenHash = hash("sha256", $token);
    $stmt = $pdo->prepare(
        "select user_id from UserPasswordReset
         where token_hash = ? and expires_at > UTC_TIMESTAMP()
         for update"
    );
    $stmt->execute([$tokenHash]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset) {
        $pdo->rollBack();
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This reset link is invalid or has expired. Request a new one."
        ]);

        exit;
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $pdo->prepare("update User set password_hash = ? where user_id = ?");
    $update->execute([$passwordHash, $reset["user_id"]]);
    if ($update->rowCount() !== 1) {
        $pdo->rollBack();
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This reset link is invalid. Request a new one."
        ]);

        exit;
    }

    $delete = $pdo->prepare("delete from UserPasswordReset where token_hash = ?");
    $delete->execute([$tokenHash]);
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
