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

$data = json_decode(file_get_contents("php://input"), true);
$username = is_array($data) ? ($data["username"] ?? null) : null;
$email = is_array($data) ? ($data["email"] ?? null) : null;
$baseUrl = getenv("PASSWORD_RESET_BASE_URL");

if (
    !is_string($username) ||
    trim($username) === "" ||
    strlen($username) > 191 ||
    !is_string($email) ||
    strlen($email) > 254 ||
    filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Enter a valid username and email address."
    ]);

    exit;
}

$baseUrlParts = is_string($baseUrl) ? parse_url($baseUrl) : false;
if (
    !is_array($baseUrlParts) ||
    filter_var($baseUrl, FILTER_VALIDATE_URL) === false ||
    !isset($baseUrlParts["scheme"], $baseUrlParts["host"]) ||
    !in_array(strtolower($baseUrlParts["scheme"]), ["http", "https"], true) ||
    isset($baseUrlParts["user"]) ||
    isset($baseUrlParts["pass"]) ||
    isset($baseUrlParts["query"]) ||
    isset($baseUrlParts["fragment"])
) {
    error_log("Password reset is unavailable because PASSWORD_RESET_BASE_URL is not configured with an absolute HTTP(S) URL.");
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Password reset is temporarily unavailable. Please contact your administrator."
    ]);

    exit;
}

$genericResponse = [
    "success" => true,
    "message" => "If the username and email match an account, a password-reset link will be sent."
];

try {
    $stmt = $pdo->prepare("select user_id, email from User where username = ? and email = ?");
    $stmt->execute([trim($username), trim($email)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode($genericResponse);
        exit;
    }

    $recentRequest = $pdo->prepare(
        "select 1 from UserPasswordReset
         where user_id = ? and created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE)
         limit 1"
    );
    $recentRequest->execute([$user["user_id"]]);
    if ($recentRequest->fetchColumn()) {
        echo json_encode($genericResponse);
        exit;
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash("sha256", $token);
    $pdo->beginTransaction();

    $delete = $pdo->prepare("delete from UserPasswordReset where user_id = ?");
    $delete->execute([$user["user_id"]]);

    $insert = $pdo->prepare(
        "insert into UserPasswordReset (user_id, token_hash, expires_at)
         values (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR))"
    );
    $insert->execute([$user["user_id"], $tokenHash]);
    $pdo->commit();

    $resetUrl = rtrim($baseUrl, "/") . "/reset-password.html?token=" . rawurlencode($token);
    $subject = "Reset your Messiah Lutheran Church password";
    $message = "A password reset was requested for your account.\n\n"
        . "Use the link below within one hour to choose a new password:\n"
        . $resetUrl
        . "\n\nIf you did not request this change, you can ignore this email.";
    $headers = [
        "Content-Type: text/plain; charset=UTF-8",
        "X-Mailer: PHP/" . phpversion()
    ];

    if (!mail($user["email"], $subject, $message, implode("\r\n", $headers))) {
        $deleteToken = $pdo->prepare("delete from UserPasswordReset where token_hash = ?");
        $deleteToken->execute([$tokenHash]);
        error_log("PHP mail() could not send a password reset message.");
    }

    echo json_encode($genericResponse);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Unable to process password reset request: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Password reset is temporarily unavailable. Please try again later."
    ]);
}
