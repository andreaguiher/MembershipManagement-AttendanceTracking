<?php

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

require_once "db.php";
require_once "password-policy.php";
require_once "username-policy.php";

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

$username = is_array($data) && is_string($data["username"] ?? null)
    ? $data["username"]
    : "";
$password = is_array($data) && is_string($data["password"] ?? null)
    ? $data["password"]
    : "";

if ($username === "" && $password === "") {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Username and password are required."
    ]);

    exit;
}

if ($username === "") {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Please enter your username."
    ]);

    exit;
}

if ($password === "") {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Please enter your password."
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

$sql = "select user_id, username, password_hash, membership_access
        from User
        where username = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$username]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user["password_hash"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Invalid username or password."
    ]);

    exit;
}

if (!in_array(strtolower(trim((string) $user["membership_access"])), ["1", "true", "yes", "y", "on"], true)) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "You do not have access to the membership system. Please contact an administrator to request access."
    ]);

    exit;
}

session_start();
session_regenerate_id(true);
$_SESSION["user_id"] = (int) $user["user_id"];
$_SESSION["username"] = $user["username"];

echo json_encode([
    "success" => true,
    "message" => "Login successful!",
    "user_id" => $user["user_id"],
    "username" => $user["username"]
]);