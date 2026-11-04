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

require_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);
$userId = filter_var($data["user_id"] ?? null, FILTER_VALIDATE_INT);

if (
    $userId === false ||
    $userId === null ||
    $userId < 1
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A valid user ID is required."
    ]);

    exit;
}

try {
    if ((int) $_SESSION["user_id"] === $userId) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "message" => "You cannot delete the account you are currently signed in with."
        ]);

        exit;
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("select username from User where user_id = ? for update");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $pdo->rollBack();
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "User not found."
        ]);

        exit;
    }

    $memberUserIdField = null;
    foreach ($pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC) as $column) {
        if (strtolower((string) preg_replace("/[^a-z0-9]/i", "", $column["Field"])) === "userid") {
            $memberUserIdField = (string) $column["Field"];
            break;
        }
    }

    if ($memberUserIdField !== null) {
        $quotedMemberUserIdField = "`" . str_replace("`", "``", $memberUserIdField) . "`";
        $unlinkMember = $pdo->prepare(
            "UPDATE MEMBER SET $quotedMemberUserIdField = NULL WHERE $quotedMemberUserIdField = ?"
        );
        $unlinkMember->execute([$userId]);
    }

    $stmt = $pdo->prepare("delete from User where user_id = ?");
    $stmt->execute([$userId]);
    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "User deleted successfully.",
        "username" => $user["username"]
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Unable to delete user: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to delete this user. The account may still be linked to other records."
    ]);
}
