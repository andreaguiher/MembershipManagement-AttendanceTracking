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

$data = json_decode(file_get_contents("php://input"), true);
$primaryKey = $data["primary_key"] ?? null;
$primaryValue = $data["primary_value"] ?? null;
$updates = $data["fields"] ?? null;

if (
    !is_string($primaryKey) ||
    $primaryKey === "" ||
    (!is_string($primaryValue) && !is_int($primaryValue)) ||
    !is_array($updates) ||
    $updates === []
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A member identifier and at least one field update are required."
    ]);

    exit;
}

require_once "db.php";

try {
    $columns = $pdo->query("show columns from MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $primaryColumn = null;
    $allowedColumns = [];

    foreach ($columns as $column) {
        $allowedColumns[$column["Field"]] = $column;
        if ($column["Key"] === "PRI") {
            $primaryColumn = $column["Field"];
        }
    }

    if ($primaryColumn === null) {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "The MEMBER table needs a primary key before member details can be saved."
        ]);

        exit;
    }

    if ($primaryColumn !== $primaryKey) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "The member identifier is invalid."
        ]);

        exit;
    }

    $setClauses = [];
    $values = [];

    foreach ($updates as $field => $value) {
        if (
            !is_string($field) ||
            !isset($allowedColumns[$field]) ||
            $field === $primaryColumn ||
            stripos($allowedColumns[$field]["Extra"], "generated") !== false ||
            stripos($allowedColumns[$field]["Type"], "blob") !== false ||
            stripos($allowedColumns[$field]["Type"], "binary") !== false ||
            (!is_string($value) && $value !== null && !is_int($value) && !is_float($value))
        ) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "One or more member fields are invalid."
            ]);

            exit;
        }

        $columnName = str_replace("`", "``", $field);
        $setClauses[] = "`$columnName` = ?";
        $values[] = $value;
    }

    $quotedPrimaryColumn = str_replace("`", "``", $primaryColumn);
    $values[] = $primaryValue;
    $stmt = $pdo->prepare(
        "update MEMBER set " . implode(", ", $setClauses) . " where `$quotedPrimaryColumn` = ?"
    );
    $stmt->execute($values);

    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare("select 1 from MEMBER where `$quotedPrimaryColumn` = ?");
        $check->execute([$primaryValue]);

        if (!$check->fetchColumn()) {
            http_response_code(404);

            echo json_encode([
                "success" => false,
                "message" => "The selected member could not be found."
            ]);

            exit;
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Member details saved successfully."
    ]);
} catch (PDOException $e) {
    error_log("Unable to update member: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save member details."
    ]);
}
