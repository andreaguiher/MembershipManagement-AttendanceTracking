<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$respond = static function (int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    $respond(405, [
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
}

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    $respond(400, [
        "success" => false,
        "message" => "A valid JSON request body is required."
    ]);
}

$memberId = $data["member_id"] ?? null;
$familyId = $data["family_id"] ?? null;
if (
    (!is_string($memberId) && !is_int($memberId)) ||
    trim((string) $memberId) === "" ||
    ($familyId !== null && !is_string($familyId) && !is_int($familyId)) ||
    (is_string($familyId) && trim($familyId) === "")
) {
    $respond(400, [
        "success" => false,
        "message" => "Choose a valid member and household assignment."
    ]);
}

require_once "db.php";

$quoteIdentifier = static function (string $identifier): string {
    return "`" . str_replace("`", "``", $identifier) . "`";
};
$normalizeField = static function (string $field): string {
    return strtolower((string) preg_replace("/[^a-z0-9]/i", "", $field));
};

try {
    $columns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $primaryKey = null;
    $familyField = null;
    foreach ($columns as $column) {
        if ($column["Key"] === "PRI" && $primaryKey === null) {
            $primaryKey = (string) $column["Field"];
        }
        if ($normalizeField((string) $column["Field"]) === "familyid") {
            $familyField = (string) $column["Field"];
        }
    }

    if ($primaryKey === null || $familyField === null) {
        error_log("Member family assignment requires MEMBER primary-key and FAMILY_ID columns.");
        $respond(409, [
            "success" => false,
            "message" => "Family assignments are not available in the current member table."
        ]);
    }

    $pdo->beginTransaction();
    $memberQuery = $pdo->prepare(
        "SELECT " . $quoteIdentifier($familyField)
        . " FROM `MEMBER` WHERE " . $quoteIdentifier($primaryKey) . " = ? FOR UPDATE"
    );
    $memberQuery->execute([trim((string) $memberId)]);
    if ($memberQuery->fetch(PDO::FETCH_ASSOC) === false) {
        $pdo->rollBack();
        $respond(404, [
            "success" => false,
            "message" => "The selected member could not be found."
        ]);
    }

    if ($familyId !== null) {
        $existingHousehold = $pdo->prepare(
            "SELECT 1 FROM `MEMBER` WHERE " . $quoteIdentifier($familyField) . " = ? LIMIT 1"
        );
        $existingHousehold->execute([trim((string) $familyId)]);
        if ($existingHousehold->fetchColumn() === false) {
            $pdo->rollBack();
            $respond(400, [
                "success" => false,
                "message" => "Choose an existing household."
            ]);
        }
    }

    $updateMember = $pdo->prepare(
        "UPDATE `MEMBER` SET " . $quoteIdentifier($familyField) . " = ?"
        . " WHERE " . $quoteIdentifier($primaryKey) . " = ?"
    );
    $updateMember->execute([
        $familyId === null ? null : trim((string) $familyId),
        trim((string) $memberId)
    ]);
    $pdo->commit();

    $respond(200, [
        "success" => true,
        "message" => "Household assignment updated successfully."
    ]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Unable to update family assignment: " . $exception->getMessage());
    $respond(500, [
        "success" => false,
        "message" => "Unable to update the household assignment."
    ]);
}
