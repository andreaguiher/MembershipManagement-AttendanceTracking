<?php

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

require_once "db.php";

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

$username = $data["username"] ?? "";
$password = $data["password"] ?? "";

if ($username === "" || $password === "") {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Username and password are required."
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
            username,
            password_hash
        )
        values (
            ?,
            ?
        )";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    $username,
    $passwordHash
]);

echo json_encode([
    "success" => true,
    "message" => "Registration successful!"
]);