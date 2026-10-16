<?php

require_once "auth.php";
require_authenticated_user(true);

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

require_once "db.php";
require_once "password-policy.php";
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

$email = $data["email"] ?? "";
$username = $data["username"] ?? "";
$password = $data["password"] ?? "";
$churchRoleId = filter_var($data["church_role_id"] ?? null, FILTER_VALIDATE_INT);
$membershipAccess = $data["membership_access"] ?? null;
$financeAccess = $data["finance_access"] ?? null;

if (
    !is_string($email) ||
    !is_string($username) ||
    !is_string($password) ||
    $churchRoleId === false ||
    $churchRoleId === null ||
    $churchRoleId < 1 ||
    !is_bool($membershipAccess) ||
    !is_bool($financeAccess)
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

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sql = "insert into User (
            email,
            username,
            password_hash,
            church_role_id,
            membership_access,
            finance_access
        )
        values (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?
        )";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    $email,
    $username,
    $passwordHash,
    $churchRoleId,
    $membershipAccess ? 1 : 0,
    $financeAccess ? 1 : 0
]);

echo json_encode([
    "success" => true,
    "message" => "Registration successful!"
]);