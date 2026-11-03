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

    $isPaginated = isset($_GET["page"]) || isset($_GET["limit"]);
    $page = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1]
    ]);
    $limit = filter_var($_GET["limit"] ?? 100, FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1, "max_range" => 100]
    ]);
    if ($page === false || $limit === false) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "The requested member page is invalid."
        ]);

        exit;
    }

    $search = trim((string) ($_GET["search"] ?? ""));
    if (strlen($search) > 100) {
        $search = substr($search, 0, 100);
    }

    $sort = (string) ($_GET["sort"] ?? "");
    $allowedSorts = ["name-asc", "name-desc", "date-asc", "date-desc"];
    if (!in_array($sort, $allowedSorts, true)) {
        $sort = "";
    }

    $where = "";
    $values = [];
    if ($isPaginated && $search !== "") {
        $nameFields = [];
        $searchFields = [];
        foreach ($memberFields as $normalizedField => $fieldName) {
            $quotedField = "`" . str_replace("`", "``", $fieldName) . "`";
            if (in_array($normalizedField, [
                "prefix", "nameprefix", "firstname", "middlename", "maidenname", "lastname", "suffix", "namesuffix",
                "name", "fullname", "membername"
            ], true)) {
                $nameFields[] = $quotedField;
            }
            if (
                strpos($normalizedField, "email") !== false
                || (strpos($normalizedField, "phone") !== false && strpos($normalizedField, "private") === false)
                || in_array($normalizedField, [
                    "membershipstartdate", "membershipdate", "datejoined", "joindate"
                ], true)
            ) {
                $searchFields[] = $quotedField;
            }
        }

        $searchExpressions = [];
        if ($nameFields !== []) {
            $searchExpressions[] = "CONCAT_WS(' ', " . implode(", ", $nameFields) . ") LIKE ?";
            $values[] = "%" . $search . "%";
        }
        foreach ($searchFields as $field) {
            $searchExpressions[] = "CAST($field AS CHAR) LIKE ?";
            $values[] = "%" . $search . "%";
        }
        if ($searchExpressions !== []) {
            $where = " where (" . implode(" OR ", $searchExpressions) . ")";
        }
    }

    $total = null;
    if ($isPaginated) {
        $countStmt = $pdo->prepare("select count(*) from MEMBER" . $where);
        $countStmt->execute($values);
        $total = (int) $countStmt->fetchColumn();
        $page = min($page, max(1, (int) ceil($total / $limit)));

        if ($sort === "name-asc" || $sort === "name-desc") {
            $nameFields = [];
            foreach (["prefix", "nameprefix", "firstname", "middlename", "maidenname", "lastname", "suffix", "namesuffix"] as $field) {
                if (isset($memberFields[$field])) {
                    $nameFields[] = "`" . str_replace("`", "``", $memberFields[$field]) . "`";
                }
            }
            if ($nameFields !== []) {
                $direction = $sort === "name-desc" ? " DESC" : " ASC";
                $orderBy = " order by CONCAT_WS(' ', " . implode(", ", $nameFields) . ")" . $direction;
            }
        } elseif ($sort === "date-asc" || $sort === "date-desc") {
            foreach (["membershipstartdate", "membershipdate", "datejoined", "joindate"] as $field) {
                if (isset($memberFields[$field])) {
                    $direction = $sort === "date-desc" ? " DESC" : " ASC";
                    $quotedField = "`" . str_replace("`", "``", $memberFields[$field]) . "`";
                    $orderBy = " order by $quotedField" . $direction;
                    break;
                }
            }
        }

        if ($orderBy === "" && $primaryKey !== null) {
            $orderBy = " order by `" . str_replace("`", "``", $primaryKey) . "`";
        } elseif ($primaryKey !== null) {
            $orderBy .= ", `" . str_replace("`", "``", $primaryKey) . "`";
        }
    }

    $sql = "select * from MEMBER" . $where . $orderBy;
    if ($isPaginated) {
        $offset = ($page - 1) * $limit;
        $sql .= " limit " . (int) $limit . " offset " . (int) $offset;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response = [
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
    ];
    if ($isPaginated) {
        $response["total"] = $total;
        $response["page"] = $page;
        $response["limit"] = $limit;
    }

    echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $e) {
    error_log("Unable to retrieve members: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve members."
    ]);
}
