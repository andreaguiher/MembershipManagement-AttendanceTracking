<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Only POST requests are allowed."]);
    exit;
}

require_once "csv-import.php";
require_import_csrf_token();
require_once "db.php";
require_once "member-auto-fill.php";

$action = $_POST["action"] ?? "";
if (!in_array($action, ["preview", "import"], true)) {
    import_csv_error(400, "Choose preview or import.");
}

try {
    $csv = read_import_spreadsheet($_FILES["file"] ?? []);
    $columns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $insertable = [];
    $autoFillColumns = [];
    foreach ($columns as $column) {
        $field = (string) $column["Field"];
        $extra = (string) $column["Extra"];
        $type = (string) $column["Type"];
        if (
            preg_match('/^(user|family|family[_-]?role)[_-]?id$/i', $field) === 1 ||
            stripos($extra, "auto_increment") !== false ||
            stripos($extra, "generated") !== false ||
            preg_match("/blob|binary/i", $type) === 1 ||
            strcasecmp($field, "PHOTO") === 0
        ) {
            continue;
        }
        if (is_member_auto_fill_date($column)) {
            $autoFillColumns[$field] = $column;
            continue;
        }
        $insertable[normalize_import_header($field)] = $column;
    }

    $aliases = [
        "firstname" => "firstname",
        "firstnamereview" => "firstname",
        "lastname" => "lastname",
        "lastnamereview" => "lastname",
        "phonenumber" => "phonenumber",
        "emailaddress" => "email",
        "status" => "status"
    ];
    $mapped = [];
    foreach ($csv["headers"] as $index => $header) {
        $normalized = normalize_import_header($header);
        $target = $aliases[$normalized] ?? $normalized;
        if (isset($insertable[$target])) {
            if (in_array((string) $insertable[$target]["Field"], $mapped, true)) {
                import_csv_error(400, "More than one CSV column maps to the same member field.");
            }
            $mapped[$index] = (string) $insertable[$target]["Field"];
        }
    }

    $firstNameMapped = in_array("FIRST_NAME", array_map("strtoupper", $mapped), true);
    $lastNameMapped = in_array("LAST_NAME", array_map("strtoupper", $mapped), true);
    if (!$firstNameMapped || !$lastNameMapped) {
        import_csv_error(400, "The CSV needs FIRST_NAME and LAST_NAME columns. The directory review file uses FIRST_NAME_REVIEW and LAST_NAME_REVIEW.");
    }

    $validRows = [];
    $errors = [];
    foreach ($csv["rows"] as $csvRow) {
        $record = [];
        foreach ($mapped as $index => $field) {
            $record[$field] = $csvRow["values"][$index];
        }

        foreach ($insertable as $column) {
            $field = (string) $column["Field"];
            $value = $record[$field] ?? "";
            $required = $column["Null"] !== "YES"
                && $column["Default"] === null
                && stripos((string) $column["Extra"], "auto_increment") === false
                && stripos((string) $column["Extra"], "generated") === false;
            if ($value === "") {
                if ($required) {
                    $errors[] = ["row" => $csvRow["line"], "message" => strtolower(str_replace("_", " ", $field)) . " is required"];
                    continue;
                }
                if ($column["Null"] === "YES") {
                    $record[$field] = null;
                } else {
                    unset($record[$field]);
                }
                continue;
            }

            if (preg_match("/^(date|datetime|timestamp)/i", (string) $column["Type"])) {
                $dateFormat = preg_match("/^(datetime|timestamp)/i", (string) $column["Type"])
                    ? "Y-m-d H:i:s"
                    : "Y-m-d";
                $parsed = DateTimeImmutable::createFromFormat("!" . $dateFormat, $value);
                if (!$parsed || $parsed->format($dateFormat) !== $value) {
                    $errors[] = ["row" => $csvRow["line"], "message" => "invalid " . strtolower(str_replace("_", " ", $field)) . " date"];
                    continue;
                }
            }

            if (preg_match("/^(enum|set)\\(/i", (string) $column["Type"], $enumType)) {
                preg_match_all("/'((?:\\\\\\\\.|[^'])*)'/", (string) $column["Type"], $enumMatches);
                $allowed = array_map("stripcslashes", $enumMatches[1]);
                $submittedValues = strtolower($enumType[1]) === "set" ? explode(",", $value) : [$value];
                if (array_diff($submittedValues, $allowed) !== []) {
                    $errors[] = ["row" => $csvRow["line"], "message" => "invalid " . strtolower(str_replace("_", " ", $field)) . " value"];
                    continue;
                }
            }

            if (preg_match("/^(tinyint|smallint|mediumint|int|bigint)/i", (string) $column["Type"])) {
                if (preg_match("/^[+-]?\\d+$/D", $value) !== 1) {
                    $errors[] = ["row" => $csvRow["line"], "message" => "invalid number for " . strtolower(str_replace("_", " ", $field))];
                    continue;
                }
            } elseif (preg_match("/^(decimal|numeric|float|double)/i", (string) $column["Type"]) && !is_numeric($value)) {
                $errors[] = ["row" => $csvRow["line"], "message" => "invalid number for " . strtolower(str_replace("_", " ", $field))];
                continue;
            }
            $record[$field] = $value;
        }

        if (!array_filter($errors, static fn (array $error): bool => $error["row"] === $csvRow["line"])) {
            $validRows[] = $record;
        }
    }

    if ($action === "preview") {
        echo json_encode([
            "success" => true,
            "message" => "Review the validation results before importing.",
            "total_rows" => count($csv["rows"]),
            "valid_rows" => count($validRows),
            "errors" => array_slice($errors, 0, 100),
            "mapped_fields" => array_values(array_unique($mapped))
        ], JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    if ($errors !== []) {
        import_csv_error(422, "No members were imported because some rows need correction.", [
            "total_rows" => count($csv["rows"]),
            "valid_rows" => count($validRows),
            "errors" => array_slice($errors, 0, 100)
        ]);
    }

    if ($validRows === []) {
        import_csv_error(422, "The CSV does not contain importable member rows.");
    }

    require_transactional_table($pdo, "MEMBER");
    $pdo->beginTransaction();
    try {
        foreach ($validRows as $record) {
            $fields = array_keys($record);
            $currentTimestampFields = [];
            foreach ($autoFillColumns as $field => $column) {
                if ($column["Default"] === null) {
                    $fields[] = $field;
                    $currentTimestampFields[$field] = true;
                }
            }
            if ($fields === []) {
                $pdo->exec("INSERT INTO MEMBER () VALUES ()");
                continue;
            }
            $quotedFields = array_map(
                static fn (string $field): string => "`" . str_replace("`", "``", $field) . "`",
                $fields
            );
            $statement = $pdo->prepare(
                "INSERT INTO MEMBER (" . implode(", ", $quotedFields) . ") VALUES ("
                . implode(", ", array_map(
                    static fn (string $field): string => isset($currentTimestampFields[$field]) ? "CURRENT_TIMESTAMP" : "?",
                    $fields
                )) . ")"
            );
            $statement->execute(array_values($record));
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    echo json_encode([
        "success" => true,
        "message" => count($validRows) . " members imported successfully.",
        "imported" => count($validRows)
    ]);
} catch (InvalidArgumentException $exception) {
    import_csv_error(400, $exception->getMessage());
} catch (Throwable $exception) {
    error_log("Unable to import members: " . $exception->getMessage());
    import_csv_error(500, "Member import failed. No records from this import were saved.");
}
