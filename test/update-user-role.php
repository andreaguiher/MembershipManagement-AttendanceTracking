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

$data = json_decode(file_get_contents("php://input"), true);
$userId = filter_var($data["user_id"] ?? null, FILTER_VALIDATE_INT);
$churchRoleId = filter_var($data["church_role_id"] ?? null, FILTER_VALIDATE_INT);

if (
    $userId === false ||
    $userId === null ||
    $userId < 1 ||
    $churchRoleId === false ||
    $churchRoleId === null ||
    $churchRoleId < 1
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A valid user ID and church role are required."
    ]);

    exit;
}

require_once "db.php";
require_non_light_user($pdo);
require_once "church-role-data.php";

try {
    $metadata = get_church_role_metadata($pdo);
    $rolePrimaryKey = str_replace("`", "``", $metadata["primary_key"]);
    $roleCheck = $pdo->prepare("SELECT 1 FROM CHURCH_ROLE WHERE `$rolePrimaryKey` = ?");
    $roleCheck->execute([$churchRoleId]);
    if (!$roleCheck->fetchColumn()) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Select a valid church role."
        ]);

        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE User SET church_role_id = ? WHERE user_id = ?"
    );
    $stmt->execute([$churchRoleId, $userId]);

    if ($stmt->rowCount() === 0) {
        $userCheck = $pdo->prepare("SELECT 1 FROM User WHERE user_id = ?");
        $userCheck->execute([$userId]);
        if (!$userCheck->fetchColumn()) {
            http_response_code(404);

            echo json_encode([
                "success" => false,
                "message" => "The selected user could not be found."
            ]);

            exit;
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Church role updated successfully.",
        "church_role_id" => $churchRoleId
    ]);
} catch (PDOException | RuntimeException $e) {
    error_log("Unable to update user church role: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to update the church role."
    ]);
}
