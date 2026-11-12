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
$primaryKey = $data["primary_key"] ?? null;
$primaryValue = $data["primary_value"] ?? null;

if (
    !is_string($primaryKey) ||
    $primaryKey === "" ||
    (!is_string($primaryValue) && !is_int($primaryValue)) ||
    trim((string) $primaryValue) === ""
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A valid member identifier is required."
    ]);

    exit;
}

require_once "db.php";
require_member_delete_access($pdo);

try {
    $columns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $memberPrimaryKey = null;
    foreach ($columns as $column) {
        if ($column["Key"] === "PRI") {
            $memberPrimaryKey = (string) $column["Field"];
            break;
        }
    }

    if ($memberPrimaryKey === null) {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "The MEMBER table needs a primary key before members can be deleted."
        ]);

        exit;
    }

    if ($memberPrimaryKey !== $primaryKey) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "The member identifier is invalid."
        ]);

        exit;
    }

    $quotedPrimaryKey = "`" . str_replace("`", "``", $memberPrimaryKey) . "`";
    $statement = $pdo->prepare("DELETE FROM MEMBER WHERE $quotedPrimaryKey = ?");
    $statement->execute([$primaryValue]);

    if ($statement->rowCount() === 0) {
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "The selected member could not be found."
        ]);

        exit;
    }

    echo json_encode([
        "success" => true,
        "message" => "Member deleted successfully."
    ]);
} catch (PDOException $exception) {
    error_log("Unable to delete member: " . $exception->getMessage());
    http_response_code(409);

    echo json_encode([
        "success" => false,
        "message" => "Unable to delete this member. The member may still be linked to other records."
    ]);
}
