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
require_once "member-field-rules.php";
require_once "member-audit.php";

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
    $filterableFields = [];
    foreach ($columns as $column) {
        $fieldName = (string) $column["Field"];
        $normalizedField = strtolower((string) preg_replace(
            '/[_\-\s]/',
            '',
            $fieldName
        ));
        $memberFields[$normalizedField] = $fieldName;
        if (
            stripos((string) $column["Type"], "blob") === false &&
            stripos((string) $column["Type"], "binary") === false &&
            strcasecmp($fieldName, "PHOTO") !== 0 &&
            !is_member_modification_date($column) &&
            !is_member_contact_flag_field($fieldName)
        ) {
            $isBirthday = in_array($normalizedField, ["birthdate", "dateofbirth", "dob", "birthday"], true);
            $isDate = preg_match('/^(date|datetime|timestamp|year)\b/i', (string) $column["Type"]) === 1
                || $isBirthday
                || in_array($normalizedField, [
                    "membershipdate",
                    "membershipstartdate",
                    "datejoined",
                    "joindate"
                ], true);
            $filterableFields[$fieldName] = [
                "date" => $isDate,
                "birthday" => $isBirthday,
                "creation_user" => normalize_member_field_name($fieldName) === "creationuser"
            ];
        }
    }

    $sort = $_GET["sort"] ?? "last-name-asc";
    $validSorts = [
        "last-name-asc",
        "last-name-desc",
        "name-asc",
        "name-desc",
        "membership-newest",
        "membership-oldest"
    ];
    if (!is_string($sort) || !in_array($sort, $validSorts, true)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "The requested member sort is invalid."
        ]);

        exit;
    }

    $nameOrderFields = [];
    foreach ([
        ["lastname", "surname", "familyname", "last"],
        ["firstname", "givenname", "first"]
    ] as $fieldAliases) {
        foreach ($fieldAliases as $field) {
            if (isset($memberFields[$field])) {
                $nameOrderFields[] = $memberFields[$field];
                break;
            }
        }
    }

    $membershipDateField = null;
    foreach (["membershipstartdate", "membershipdate", "datejoined", "joindate"] as $field) {
        if (isset($memberFields[$field])) {
            $membershipDateField = $memberFields[$field];
            break;
        }
    }

    $orderFields = [];
    if (in_array($sort, ["last-name-asc", "last-name-desc", "name-asc", "name-desc"], true)) {
        $nameDirection = in_array($sort, ["last-name-desc", "name-desc"], true) ? "DESC" : "ASC";
        foreach ($nameOrderFields as $index => $field) {
            $direction = $index === 0 ? $nameDirection : "ASC";
            $orderFields[] = "`" . str_replace("`", "``", $field) . "` {$direction}";
        }
    } elseif (
        in_array($sort, ["membership-newest", "membership-oldest"], true) &&
        $membershipDateField !== null
    ) {
        $dateDirection = $sort === "membership-newest" ? "DESC" : "ASC";
        $orderFields[] = "`" . str_replace("`", "``", $membershipDateField) . "` {$dateDirection}";
        foreach ($nameOrderFields as $field) {
            $orderFields[] = "`" . str_replace("`", "``", $field) . "` ASC";
        }
    } else {
        $defaultOrderFields = $nameOrderFields;
        if ($membershipDateField !== null) {
            $defaultOrderFields[] = $membershipDateField;
        }
        foreach ($defaultOrderFields as $field) {
            $orderFields[] = "`" . str_replace("`", "``", $field) . "` ASC";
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

    $filterParameter = $_GET["filters"] ?? "";
    $filters = [];
    $decodedFilters = [];
    if (is_string($filterParameter) && $filterParameter !== "") {
        $decodedFilters = json_decode($filterParameter, true);
    }
    $invalidFilters = !is_string($filterParameter)
        || ($filterParameter !== "" && !is_array($decodedFilters))
        || count($decodedFilters) > 20;
    $isValidDate = static function (string $value): bool {
        $date = DateTimeImmutable::createFromFormat("!Y-m-d", $value);
        return $date !== false && $date->format("Y-m-d") === $value;
    };
    if (!$invalidFilters) {
        foreach ($decodedFilters as $filter) {
            if (
                !is_array($filter) ||
                !is_string($filter["field"] ?? null) ||
                !array_key_exists($filter["field"], $filterableFields) ||
                !is_string($filter["value"] ?? null) ||
                !is_string($filter["operator"] ?? "contains")
            ) {
                $invalidFilters = true;
                break;
            }

            $operator = $filter["operator"] ?? "contains";
            $filterValue = trim($filter["value"]);
            $fieldRules = $filterableFields[$filter["field"]];
            $validOperators = $fieldRules["date"]
                ? ["contains", "on", "after", "before", "between"]
                : ["contains"];
            if ($fieldRules["birthday"]) {
                $validOperators[] = "birthday";
            }
            if (!in_array($operator, $validOperators, true)) {
                $invalidFilters = true;
                break;
            }
            if ($operator === "contains") {
                if (strlen($filterValue) > 100) {
                    $invalidFilters = true;
                    break;
                }
                if ($filterValue !== "") {
                    $filters[] = [
                        "field" => $filter["field"],
                        "operator" => $operator,
                        "value" => $filterValue
                    ];
                }
                continue;
            }

            if (!$isValidDate($filterValue)) {
                $invalidFilters = true;
                break;
            }
            $normalizedFilter = [
                "field" => $filter["field"],
                "operator" => $operator,
                "value" => $filterValue
            ];
            if ($operator === "between") {
                $filterValueTo = $filter["value_to"] ?? null;
                if (
                    !is_string($filterValueTo) ||
                    !$isValidDate($filterValueTo) ||
                    $filterValueTo < $filterValue
                ) {
                    $invalidFilters = true;
                    break;
                }
                $normalizedFilter["value_to"] = $filterValueTo;
            }
            $filters[] = $normalizedFilter;
        }
    }
    if ($invalidFilters) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "One or more member filters are invalid."
        ]);

        exit;
    }

    $whereConditions = [];
    $values = [];
    if (array_key_exists("member_id", $_GET)) {
        $requestedMemberId = $_GET["member_id"];
        if (
            $primaryKey === null ||
            (!is_string($requestedMemberId) && !is_int($requestedMemberId)) ||
            trim((string) $requestedMemberId) === "" ||
            strlen((string) $requestedMemberId) > 255
        ) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "The requested member ID is invalid."
            ]);

            exit;
        }

        $whereConditions[] = "`" . str_replace("`", "``", $primaryKey) . "` = ?";
        $values[] = trim((string) $requestedMemberId);
    }
    if ($search !== "") {
        $searchExpressions = [];
        foreach (array_keys($filterableFields) as $fieldName) {
            $quotedField = "`" . str_replace("`", "``", $fieldName) . "`";
            $searchExpressions[] = "CAST($quotedField AS CHAR) LIKE ?";
            $values[] = "%" . $search . "%";
        }
        if ($searchExpressions !== []) {
            $whereConditions[] = "(" . implode(" OR ", $searchExpressions) . ")";
        }
    }
    foreach ($filters as $filter) {
        $quotedField = "`" . str_replace("`", "``", $filter["field"]) . "`";
        switch ($filter["operator"]) {
            case "contains":
                $fieldRules = $filterableFields[$filter["field"]];
                $searchableField = $fieldRules["creation_user"]
                    ? "COALESCE(NULLIF(TRIM(CAST($quotedField AS CHAR)), ''), 'System')"
                    : "CAST($quotedField AS CHAR)";
                $whereConditions[] = "{$searchableField} LIKE ?";
                $values[] = "%" . $filter["value"] . "%";
                break;
            case "on":
                $whereConditions[] = "CAST($quotedField AS DATE) = ?";
                $values[] = $filter["value"];
                break;
            case "after":
                $whereConditions[] = "CAST($quotedField AS DATE) > ?";
                $values[] = $filter["value"];
                break;
            case "before":
                $whereConditions[] = "CAST($quotedField AS DATE) < ?";
                $values[] = $filter["value"];
                break;
            case "between":
                $whereConditions[] = "CAST($quotedField AS DATE) BETWEEN ? AND ?";
                $values[] = $filter["value"];
                $values[] = $filter["value_to"];
                break;
            case "birthday":
                $whereConditions[] = "DATE_FORMAT(CAST($quotedField AS DATE), '%m-%d') = DATE_FORMAT(CAST(? AS DATE), '%m-%d')";
                $values[] = $filter["value"];
                break;
        }
    }
    $where = $whereConditions === [] ? "" : " where " . implode(" AND ", $whereConditions);

    $total = null;
    if ($isPaginated) {
        $countStmt = $pdo->prepare("select count(*) from MEMBER" . $where);
        $countStmt->execute($values);
        $total = (int) $countStmt->fetchColumn();
        $page = min($page, max(1, (int) ceil($total / $limit)));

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
    $creationUserField = $memberFields["creationuser"] ?? null;
    if ($creationUserField !== null) {
        foreach ($members as &$member) {
            if (trim((string) ($member[$creationUserField] ?? "")) === "") {
                $member[$creationUserField] = "System";
            }
        }
        unset($member);
    }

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
                "required" => (
                    $column["Null"] !== "YES"
                    && $column["Default"] === null
                    && !$isAutoIncrement
                    && !$isGenerated
                    && !is_member_membership_date_field((string) $column["Field"])
                    && !is_member_cell_phone_field((string) $column["Field"])
                    && !is_member_optional_personal_date_field((string) $column["Field"])
                ) || is_required_member_field((string) $column["Field"]),
                "auto_fill" => $isAutoFill,
                "creation_timestamp" => is_member_creation_date($column),
                "modification_timestamp" => is_member_modification_date($column),
                "contact_modification_timestamp" => get_member_modification_date_contact_types($column) !== [],
                "insertable" => !$isAutoIncrement && !$isGenerated && !$isBinary && !$isPhoto,
                "enum_values" => $enumValues,
                "editable" => $column["Key"] !== "PRI"
                    && !$isGenerated
                    && !$isBinary
                    && !$isPhoto
                    && !$isAutoFill
                    && !is_member_creation_user_field((string) $column["Field"])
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
