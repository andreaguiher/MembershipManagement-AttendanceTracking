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
require_once "username-policy.php";

$data = json_decode(file_get_contents("php://input"), true);
$username = is_array($data) ? ($data["username"] ?? null) : null;
$email = is_array($data) ? ($data["email"] ?? null) : null;
$baseUrl = getenv("PASSWORD_RESET_BASE_URL");

if (
    !is_string($username) ||
    trim($username) === "" ||
    !username_is_within_limit($username) ||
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

if (!is_string($baseUrl) || trim($baseUrl) === "") {
    $serverName = $_SERVER["SERVER_NAME"] ?? "";
    $requestScheme = strtolower((string) ($_SERVER["REQUEST_SCHEME"] ?? ""));
    $isHttps = isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "" && strtolower($_SERVER["HTTPS"]) !== "off";
    $serverPort = filter_var($_SERVER["SERVER_PORT"] ?? null, FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1, "max_range" => 65535]
    ]);
    $scheme = $isHttps
        ? "https"
        : (in_array($requestScheme, ["http", "https"], true)
            ? $requestScheme
            : ($serverPort === 80 ? "http" : "https"));
    $validHost = filter_var($serverName, FILTER_VALIDATE_IP) !== false
        || preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*\z/i', $serverName) === 1;
    $port = $serverPort === false
        ? ($scheme === "https" ? 443 : 80)
        : $serverPort;

    if (
        $validHost &&
        in_array($scheme, ["http", "https"], true) &&
        $port !== false
    ) {
        $portSuffix = ($scheme === "https" && $port === 443)
            || ($scheme === "http" && $port === 80)
            ? ""
            : ":" . $port;
        $applicationDirectory = dirname(str_replace("\\", "/", $_SERVER["SCRIPT_NAME"] ?? ""));
        $applicationDirectory = $applicationDirectory === "." ? "" : rtrim($applicationDirectory, "/");
        $baseUrl = $scheme . "://" . $serverName . $portSuffix . $applicationDirectory;
    }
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

try {
    $genericResponse = [
        "success" => true,
        "message" => "If an account matches those details and is eligible for a reset, a password-reset link will be sent to its email address."
    ];

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("select user_id, Email as email from User where username = ? and Email = ? for update");
    $stmt->execute([trim($username), trim($email)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $pdo->commit();
        echo json_encode($genericResponse);
        exit;
    }

    $existingToken = $pdo->prepare(
        "select created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE) as is_recent "
        . "from password_reset_tokens where user_id = ? for update"
    );
    $existingToken->execute([(int) $user["user_id"]]);
    $existingTokenRecord = $existingToken->fetch(PDO::FETCH_ASSOC);
    if ($existingTokenRecord && (int) $existingTokenRecord["is_recent"] === 1) {
        $pdo->commit();
        echo json_encode($genericResponse);
        exit;
    }

    $token = rtrim(strtr(base64_encode(random_bytes(32)), "+/", "-_"), "=");
    $tokenHash = hash("sha256", $token);
    $expiresAt = gmdate("Y-m-d H:i:s", time() + 3600);
    if ($existingTokenRecord) {
        $saveToken = $pdo->prepare(
            "update password_reset_tokens set token_hash = ?, expires_at = ?, created_at = UTC_TIMESTAMP() "
            . "where user_id = ?"
        );
        $saveToken->execute([$tokenHash, $expiresAt, (int) $user["user_id"]]);
    } else {
        $saveToken = $pdo->prepare(
            "insert into password_reset_tokens (user_id, token_hash, expires_at, created_at) "
            . "values (?, ?, ?, UTC_TIMESTAMP())"
        );
        $saveToken->execute([(int) $user["user_id"], $tokenHash, $expiresAt]);
    }
    $pdo->commit();

    $resetUrl = rtrim($baseUrl, "/") . "/reset-password.html?token=" . rawurlencode($token);
    $subject = "Reset your Messiah Lutheran Church password";
    $message = "A password reset was requested for your account.\n\n"
        . "Use the link below within one hour to choose a new password:\n"
        . $resetUrl
        . "\n\nIf you did not request this change, you can ignore this email.";
    $headers = [
        "From: Membership Management <MembershipManagement@messiahhbg.org>",
        "Content-Type: text/plain; charset=UTF-8",
        "X-Mailer: PHP/" . phpversion()
    ];

    if (!mail($user["email"], $subject, $message, implode("\r\n", $headers), "-fMembershipManagement@messiahhbg.org")) {
        $revokeToken = $pdo->prepare(
            "delete from password_reset_tokens where user_id = ? and token_hash = ?"
        );
        $revokeToken->execute([(int) $user["user_id"], $tokenHash]);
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
