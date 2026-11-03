<?php

require_once "auth.php";
require_authenticated_user(true);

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
require_once "member-auto-fill.php";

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

    $memberFields = [];
    foreach ($columns as $column) {
        $normalizedField = strtolower((string) preg_replace(
            '/[_\-\s]/',
            '',
            (string) $column["Field"]
        ));
        $memberFields[$normalizedField] = (string) $column["Field"];
    }

    $orderFields = [];
    foreach (["lastname", "firstname", "membershipstartdate"] as $field) {
        if (isset($memberFields[$field])) {
            $orderFields[] = "`" . str_replace("`", "``", $memberFields[$field]) . "`";
        }
    }

    $orderBy = $orderFields === [] ? "" : " order by " . implode(", ", $orderFields);
    $stmt = $pdo->query("select * from MEMBER" . $orderBy);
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
            $isAutoFill = is_member_auto_fill_date($column);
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
                "auto_fill" => $isAutoFill,
                "insertable" => !$isAutoIncrement && !$isGenerated && !$isBinary && !$isPhoto,
                "enum_values" => $enumValues,
                "editable" => $column["Key"] !== "PRI"
                    && !$isGenerated
                    && !$isBinary
                    && !$isPhoto
                    && !$isAutoFill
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
