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
    preg_match('/\A([A-Za-z0-9_-]+)\.([a-f0-9]{64})\z/', $token, $tokenParts) !== 1 ||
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
    $encodedClaims = strtr($tokenParts[1], "-_", "+/");
    $encodedClaims .= str_repeat("=", (4 - strlen($encodedClaims) % 4) % 4);
    $claimsJson = base64_decode($encodedClaims, true);
    $claims = is_string($claimsJson) ? json_decode($claimsJson, true) : null;

    if (
        !is_array($claims) ||
        !isset($claims["user_id"], $claims["expires_at"], $claims["nonce"]) ||
        !is_int($claims["user_id"]) ||
        $claims["user_id"] < 1 ||
        !is_int($claims["expires_at"]) ||
        $claims["expires_at"] <= time() ||
        !is_string($claims["nonce"]) ||
        preg_match('/\A[a-f0-9]{32}\z/', $claims["nonce"]) !== 1
    ) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This reset link is invalid or has expired. Request a new one."
        ]);

        exit;
    }

    $stmt = $pdo->prepare("select user_id, password_hash from User where user_id = ?");
    $stmt->execute([$claims["user_id"]]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $expectedSignature = $user
        ? hash_hmac("sha256", $tokenParts[1], $user["password_hash"])
        : "";

    if (!$user || !hash_equals($expectedSignature, $tokenParts[2])) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "This reset link is invalid or has expired. Request a new one."
        ]);

        exit;
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $pdo->prepare("update User set password_hash = ? where user_id = ?");
    $update->execute([$passwordHash, $claims["user_id"]]);

    echo json_encode([
        "success" => true,
        "message" => "Your password has been changed. You can now sign in."
    ]);
} catch (Throwable $e) {
    error_log("Unable to complete password reset: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to change the password. Please try again later."
    ]);
}
