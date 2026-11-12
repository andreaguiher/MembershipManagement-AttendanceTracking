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
$membershipAccess = $data["membership_access"] ?? null;
$financeAccess = $data["finance_access"] ?? null;

if (
    $userId === false ||
    $userId === null ||
    $userId < 1 ||
    !is_bool($membershipAccess) ||
    !is_bool($financeAccess)
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A valid user ID and both access selections are required."
    ]);

    exit;
}

if ((int) $_SESSION["user_id"] === $userId && !$membershipAccess) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "You cannot remove Membership access from your own account. This would sign you out of the Membership program."
    ]);

    exit;
}

require_once "db.php";
require_non_light_user($pdo);

try {
    $stmt = $pdo->prepare(
        "update User
         set membership_access = ?, finance_access = ?
         where user_id = ?"
    );
    $stmt->execute([
        $membershipAccess ? 1 : 0,
        $financeAccess ? 1 : 0,
        $userId
    ]);

    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare("select 1 from User where user_id = ?");
        $check->execute([$userId]);
        if (!$check->fetchColumn()) {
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
        "message" => "System access updated successfully.",
        "membership_access" => $membershipAccess,
        "finance_access" => $financeAccess
    ]);
} catch (PDOException $e) {
    error_log("Unable to update user access: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to update system access."
    ]);
}
