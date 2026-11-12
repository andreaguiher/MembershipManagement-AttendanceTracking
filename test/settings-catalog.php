<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
session_start();

$respond = static function (int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

if (!isset($_SESSION["user_id"])) {
    $respond(401, [
        "success" => false,
        "message" => "Please sign in to manage settings."
    ]);
}

$method = $_SERVER["REQUEST_METHOD"];
if (!in_array($method, ["GET", "POST", "PUT", "DELETE"], true)) {
    header("Allow: GET, POST, PUT, DELETE");
    $respond(405, [
        "success" => false,
        "message" => "This request method is not supported."
    ]);
}

$catalogs = [
    "roles" => [
        "table" => "`FAMILY_ROLE`",
        "table_name" => "FAMILY_ROLE",
        "id" => "FAMILY_ROLE_ID",
        "name" => null,
        "description" => "FAMILY_ROLE_DESCRIPTION",
        "mapping_table" => "FAMILY_MAPPING",
        "mapping_column" => "FAMILY_ROLE_ID",
        "item_label" => "family role"
    ],
    "groups" => [
        "table" => "`GROUP`",
        "table_name" => "GROUP",
        "id" => "GROUP_ID",
        "name" => "GROUP_NAME",
        "description" => "GROUP_DESCRIPTION",
        "mapping_table" => "GROUPS_MAPPING",
        "mapping_column" => "GROUP_ID",
        "item_label" => "group"
    ]
];
$type = $_GET["type"] ?? "";
if (!is_string($type) || !isset($catalogs[$type])) {
    $respond(400, [
        "success" => false,
        "message" => "Select a valid settings catalog."
    ]);
}
$catalog = $catalogs[$type];

require_once "db.php";
require_non_light_user($pdo);

try {
    $columns = $pdo->query("SHOW COLUMNS FROM {$catalog["table"]}")->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, "Field");
    $requiredColumns = array_filter([$catalog["id"], $catalog["name"], $catalog["description"]]);
    if (array_diff($requiredColumns, $columnNames)) {
        error_log("Settings catalog {$catalog["table_name"]} is missing required columns.");
        $respond(500, [
            "success" => false,
            "message" => "The selected settings table is missing a required column."
        ]);
    }

    $limits = ["name" => 255, "description" => 255];
    foreach ($columns as $column) {
        foreach (["name" => $catalog["name"], "description" => $catalog["description"]] as $field => $columnName) {
            if (
                $columnName !== null &&
                $column["Field"] === $columnName &&
                preg_match('/^(?:var)?char\((\d+)\)/i', $column["Type"], $matches) === 1
            ) {
                $limits[$field] = (int) $matches[1];
            }
        }
    }

    if ($method === "GET") {
        $selectName = $catalog["name"] === null
            ? "NULL AS name"
            : "{$catalog["name"]} AS name";
        $items = $pdo->query(
            "SELECT {$catalog["id"]} AS id, {$selectName}, {$catalog["description"]} AS description
             FROM {$catalog["table"]}
             ORDER BY {$catalog["description"]}, {$catalog["id"]}"
        )->fetchAll(PDO::FETCH_ASSOC);

        $respond(200, [
            "success" => true,
            "items" => $items,
            "max_name_length" => $limits["name"],
            "max_description_length" => $limits["description"]
        ]);
    }

    $data = json_decode(file_get_contents("php://input"), true);
    if (!is_array($data)) {
        $respond(400, [
            "success" => false,
            "message" => "A valid JSON request body is required."
        ]);
    }

    if ($method === "POST" || $method === "PUT") {
        $description = $data["description"] ?? null;
        $name = $catalog["name"] === null ? null : ($data["name"] ?? null);
        if (!is_string($description) || ($catalog["name"] !== null && !is_string($name))) {
            $respond(400, [
                "success" => false,
                "message" => "Enter all required values for this {$catalog["item_label"]}."
            ]);
        }

        $description = trim($description);
        $descriptionLength = preg_match_all("/[\\s\\S]/u", $description);
        $name = $name === null ? null : trim($name);
        $nameLength = $name === null ? null : preg_match_all("/[\\s\\S]/u", $name);
        if (
            $description === "" ||
            $descriptionLength === false ||
            $descriptionLength > $limits["description"] ||
            ($catalog["name"] !== null && (
                $name === "" ||
                $nameLength === false ||
                $nameLength > $limits["name"]
            ))
        ) {
            $respond(400, [
                "success" => false,
                "message" => "Enter values within the allowed field lengths."
            ]);
        }

        if ($method === "POST") {
            if ($catalog["name"] === null) {
                $stmt = $pdo->prepare(
                    "INSERT INTO {$catalog["table"]} ({$catalog["description"]}) VALUES (?)"
                );
                $stmt->execute([$description]);
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO {$catalog["table"]} ({$catalog["name"]}, {$catalog["description"]}) VALUES (?, ?)"
                );
                $stmt->execute([$name, $description]);
            }

            $respond(201, [
                "success" => true,
                "message" => ucfirst($catalog["item_label"]) . " added.",
                "item" => [
                    "id" => (int) $pdo->lastInsertId(),
                    "name" => $name,
                    "description" => $description
                ]
            ]);
        }

        $id = filter_var($data["id"] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            $respond(400, [
                "success" => false,
                "message" => "A valid item ID is required."
            ]);
        }

        if ($catalog["name"] === null) {
            $stmt = $pdo->prepare(
                "UPDATE {$catalog["table"]} SET {$catalog["description"]} = ? WHERE {$catalog["id"]} = ?"
            );
            $stmt->execute([$description, $id]);
        } else {
            $stmt = $pdo->prepare(
                "UPDATE {$catalog["table"]}
                 SET {$catalog["name"]} = ?, {$catalog["description"]} = ?
                 WHERE {$catalog["id"]} = ?"
            );
            $stmt->execute([$name, $description, $id]);
        }

        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare(
                "SELECT 1 FROM {$catalog["table"]} WHERE {$catalog["id"]} = ?"
            );
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                $respond(404, [
                    "success" => false,
                    "message" => "The selected {$catalog["item_label"]} could not be found."
                ]);
            }
        }

        $respond(200, [
            "success" => true,
            "message" => ucfirst($catalog["item_label"]) . " updated.",
            "item" => [
                "id" => $id,
                "name" => $name,
                "description" => $description
            ]
        ]);
    }

    $id = filter_var($data["id"] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        $respond(400, [
            "success" => false,
            "message" => "A valid item ID is required."
        ]);
    }

    $mappingColumn = $pdo->prepare(
        "SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?"
    );
    $mappingColumn->execute([$catalog["mapping_table"], $catalog["mapping_column"]]);
    if ((int) $mappingColumn->fetchColumn() > 0) {
        $mappingUse = $pdo->prepare(
            "SELECT COUNT(*) FROM `{$catalog["mapping_table"]}` WHERE `{$catalog["mapping_column"]}` = ?"
        );
        $mappingUse->execute([$id]);
        if ((int) $mappingUse->fetchColumn() > 0) {
            $respond(409, [
                "success" => false,
                "message" => "This {$catalog["item_label"]} is still assigned and cannot be deleted."
            ]);
        }
    }

    $stmt = $pdo->prepare(
        "DELETE FROM {$catalog["table"]} WHERE {$catalog["id"]} = ?"
    );
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        $respond(404, [
            "success" => false,
            "message" => "The selected {$catalog["item_label"]} could not be found."
        ]);
    }

    $respond(200, [
        "success" => true,
        "message" => ucfirst($catalog["item_label"]) . " deleted."
    ]);
} catch (PDOException $e) {
    error_log("Unable to manage settings catalog {$catalog["table_name"]}: " . $e->getMessage());
    $isReferencedItem = $method === "DELETE" && $e->getCode() === "23000";
    $respond($isReferencedItem ? 409 : 500, [
        "success" => false,
        "message" => $isReferencedItem
            ? "This item is still referenced by another record and cannot be deleted."
            : "Unable to manage this settings list. Please try again."
    ]);
}
