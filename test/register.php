<?php

require_once "auth.php";
require_authenticated_user(true);

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

set_exception_handler(static function (Throwable $exception): void {
    error_log("Unhandled user registration error: " . $exception);
    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: application/json; charset=utf-8");
        header("Cache-Control: no-store");
    }

    echo json_encode([
        "success" => false,
        "message" => "The registration request could not be completed. Please contact an administrator."
    ]);
});

require_once "db.php";
require_non_light_user($pdo);
require_once "password-policy.php";
require_once "username-policy.php";
require_once "church-role-data.php";

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);

    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "A valid JSON request body is required."
    ]);
    exit;
}

$email = $data["email"] ?? "";
$username = $data["username"] ?? "";
$password = $data["password"] ?? "";
$churchRoleId = filter_var($data["church_role_id"] ?? null, FILTER_VALIDATE_INT);
$membershipAccess = $data["membership_access"] ?? null;
$financeAccess = $data["finance_access"] ?? null;
$memberId = $data["member_id"] ?? null;

if (
    !is_string($email) ||
    !is_string($username) ||
    !is_string($password) ||
    $churchRoleId === false ||
    $churchRoleId === null ||
    $churchRoleId < 1 ||
    !is_bool($membershipAccess) ||
    !is_bool($financeAccess) ||
    ($memberId !== null && !is_string($memberId) && !is_int($memberId)) ||
    (is_string($memberId) && trim($memberId) === "")
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Email, username, password, church role, and system access selections are required."
    ]);

    exit;
}

$email = trim($email);

if (
    $email === "" ||
    strlen($email) > 254 ||
    filter_var($email, FILTER_VALIDATE_EMAIL) === false ||
    $username === "" ||
    $password === ""
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A valid email, username, and password are required."
    ]);

    exit;
}

if (!username_is_within_limit($username)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => username_length_message()
    ]);

    exit;
}

if (!password_is_within_limit($password)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => password_length_message()
    ]);

    exit;
}

if (!password_meets_requirements($password)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => password_requirements_message()
    ]);

    exit;
}

$roleMetadata = get_church_role_metadata($pdo);
$rolePrimaryKey = str_replace("`", "``", $roleMetadata["primary_key"]);
$roleStmt = $pdo->prepare("SELECT 1 FROM CHURCH_ROLE WHERE `$rolePrimaryKey` = ?");
$roleStmt->execute([$churchRoleId]);

if (!$roleStmt->fetchColumn()) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Select a valid church role."
    ]);

    exit;
}

$sql = "select user_id
        from User
        where username = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$username]);

if ($stmt->fetch()) {
    http_response_code(409);

    echo json_encode([
        "success" => false,
        "message" => "Username already exists."
    ]);

    exit;
}

$stmt = $pdo->prepare("SELECT 1 FROM User WHERE email = ? LIMIT 1");
$stmt->execute([$email]);

if ($stmt->fetchColumn()) {
    http_response_code(409);

    echo json_encode([
        "success" => false,
        "message" => "Email address already in use."
    ]);

    exit;
}

$memberPrimaryKey = null;
$memberUserIdField = null;
if ($memberId !== null) {
    try {
        $memberColumns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($memberColumns as $column) {
            $normalizedField = strtolower((string) preg_replace("/[^a-z0-9]/i", "", $column["Field"]));
            if ($column["Key"] === "PRI" && $memberPrimaryKey === null) {
                $memberPrimaryKey = (string) $column["Field"];
            }
            if ($normalizedField === "userid") {
                $memberUserIdField = (string) $column["Field"];
            }
        }
    } catch (PDOException $exception) {
        error_log("Unable to inspect member account links: " . $exception->getMessage());
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to verify the selected member."
        ]);
        exit;
    }

    if ($memberPrimaryKey === null || $memberUserIdField === null) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "Member account linking is not available in the current database."
        ]);
        exit;
    }
}

$quoteIdentifier = static function (string $identifier): string {
    return "`" . str_replace("`", "``", $identifier) . "`";
};
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();
    if ($memberId !== null) {
        $memberStmt = $pdo->prepare(
            "SELECT " . $quoteIdentifier($memberUserIdField)
            . " FROM `MEMBER` WHERE " . $quoteIdentifier($memberPrimaryKey) . " = ? FOR UPDATE"
        );
        $memberStmt->execute([trim((string) $memberId)]);
        $linkedUserId = $memberStmt->fetchColumn();
        if ($linkedUserId === false) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode([
                "success" => false,
                "message" => "The selected member could not be found."
            ]);
            exit;
        }
        if ($linkedUserId !== null && $linkedUserId !== "") {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode([
                "success" => false,
                "message" => "The selected member is already linked to a user account."
            ]);
            exit;
        }
    }

    $sql = "insert into User (
                email,
                username,
                password_hash,
                church_role_id,
                membership_access,
                finance_access
            )
            values (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $email,
        $username,
        $passwordHash,
        $churchRoleId,
        $membershipAccess ? 1 : 0,
        $financeAccess ? 1 : 0
    ]);
    $userId = $pdo->lastInsertId();

    if ($memberId !== null) {
        $linkStmt = $pdo->prepare(
            "UPDATE `MEMBER` SET " . $quoteIdentifier($memberUserIdField)
            . " = ? WHERE " . $quoteIdentifier($memberPrimaryKey)
            . " = ? AND (" . $quoteIdentifier($memberUserIdField) . " IS NULL OR "
            . $quoteIdentifier($memberUserIdField) . " = '')"
        );
        $linkStmt->execute([$userId, trim((string) $memberId)]);
        if ($linkStmt->rowCount() !== 1) {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode([
                "success" => false,
                "message" => "The selected member could not be linked. Search again and choose an available member."
            ]);
            exit;
        }
    }

    $pdo->commit();
    echo json_encode([
        "success" => true,
        "message" => "Registration successful!"
    ]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "That username or email is already in use."
        ]);
        exit;
    }
    error_log("Unable to create user: " . $exception->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to create the user account."
    ]);
}