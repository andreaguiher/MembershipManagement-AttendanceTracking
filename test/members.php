<?php

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    header("Allow: GET");

    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are allowed."
    ]);

    exit;
}

require_once "db.php";

$shouldHideMemberField = static function (string $field): bool {
    $normalizedField = strtolower((string) preg_replace('/[_-]/', '', $field));
    return in_array($normalizedField, ["userid", "familyid", "familyroleid"], true);
};

try {
    $columns = $pdo->query("show columns from MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $columns = array_values(array_filter(
        $columns,
        static fn (array $column): bool => !$shouldHideMemberField((string) $column["Field"])
    ));
    $primaryKey = null;

    foreach ($columns as $column) {
        if ($column["Key"] === "PRI") {
            $primaryKey = $column["Field"];
            break;
        }
    }

    $stmt = $pdo->query("select * from MEMBER order by LAST_NAME, FIRST_NAME, MEMBERSHIP_START_DATE");
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "columns" => array_map(static function (array $column): array {
            $isAutoIncrement = stripos($column["Extra"], "auto_increment") !== false;
            $isGenerated = stripos($column["Extra"], "generated") !== false;
            $isBinary = stripos($column["Type"], "blob") !== false
                || stripos($column["Type"], "binary") !== false;
            $isPhoto = strcasecmp((string) $column["Field"], "PHOTO") === 0;
            $isEnum = preg_match("/^(enum|set)\\(/i", $column["Type"]) === 1;
            $hasCurrentTimeDefault = preg_match(
                "/^(current_timestamp|current_date|current_time)(\\(\\d*\\))?$/i",
                trim((string) $column["Default"])
            ) === 1;
            $isCreatedAt = preg_match("/^created_?at$/i", $column["Field"]) === 1
                && preg_match("/^(date|datetime|timestamp)/i", $column["Type"]) === 1;
            $enumValues = [];

            if ($isEnum && preg_match_all("/'((?:\\\\\\\\.|[^'])*)'/", $column["Type"], $matches)) {
                $enumValues = array_map(
                    static fn (string $value): string => stripcslashes($value),
                    $matches[1]
                );
            }

            return [
                "name" => $column["Field"],
                "type" => $column["Type"],
                "nullable" => $column["Null"] === "YES",
                "default" => $column["Default"],
                "required" => $column["Null"] !== "YES"
                    && $column["Default"] === null
                    && !$isAutoIncrement
                    && !$isGenerated,
                "auto_fill" => $hasCurrentTimeDefault || $isCreatedAt,
                "insertable" => !$isAutoIncrement && !$isGenerated && !$isBinary && !$isPhoto,
                "enum_values" => $enumValues,
                "editable" => $column["Key"] !== "PRI"
                    && !$isGenerated
                    && !$isBinary
                    && !$isPhoto
            ];
        }, $columns),
        "primary_key" => $primaryKey,
        "members" => $members
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $e) {
    error_log("Unable to retrieve members: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve members."
    ]);
}
