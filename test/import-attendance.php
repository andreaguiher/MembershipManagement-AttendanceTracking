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
require_once "attendance-import-fields.php";
require_import_csrf_token();
require_once "db.php";

$action = $_POST["action"] ?? "";
if (!in_array($action, ["preview", "import"], true)) {
    import_csv_error(400, "Choose preview or import.");
}

$normalize = static fn (string $field): string => normalize_import_header($field);
$findField = static function (array $columns, array $candidates) use ($normalize): ?string {
    foreach ($candidates as $candidate) {
        foreach ($columns as $column) {
            if ($normalize((string) $column["Field"]) === $candidate) {
                return (string) $column["Field"];
            }
        }
    }
    return null;
};
$quote = static fn (string $field): string => "`" . str_replace("`", "``", $field) . "`";

try {
    $csv = read_import_spreadsheet($_FILES["file"] ?? [], 500, true, true);
    $columns = $pdo->query("SHOW COLUMNS FROM SERVICES")->fetchAll(PDO::FETCH_ASSOC);
    $primaryKey = $findField($columns, ["serviceid", "id"]);
    if ($primaryKey === null) {
        foreach ($columns as $column) {
            if ($column["Key"] === "PRI") {
                $primaryKey = (string) $column["Field"];
                break;
            }
        }
    }
    $titleField = $findField($columns, ["servicetitle", "title", "servicename", "name"]);
    $dateField = $findField($columns, ["servicedate", "dateofservice", "date"]);
    $attendanceField = $findField($columns, ["attendance", "attendancecount", "attendancetotal", "totalattendance"]);
    if ($primaryKey === null || $attendanceField === null) {
        import_csv_error(409, "The SERVICES table needs a primary key and attendance count field.");
    }

    $headerMap = [];
    foreach ($csv["headers"] as $index => $header) {
        $normalized = $normalize($header);
        $mappedColumn = null;
        if (in_array($normalized, ["serviceid", "id"], true)) {
            $mappedColumn = "id";
        } elseif (in_array($normalized, ["servicetitle", "servicename", "title", "name", "service"], true)) {
            $mappedColumn = "title";
        } elseif (in_array($normalized, ["servicedate", "dateofservice", "date"], true)) {
            $mappedColumn = "date";
        } elseif (in_array($normalized, ["attendance", "attendancecount", "attendancetotal", "totalattendance", "headcount", "total"], true)) {
            $mappedColumn = "attendance";
        }

        $detailFields = [];
        $detailHeaders = [];
        foreach (attendance_import_detail_definitions() as $key => $definition) {
            foreach ($csv["headers"] as $index => $header) {
                if (in_array($normalize($header), $definition["headers"], true)) {
                    if (isset($detailHeaders[$key])) {
                        import_csv_error(400, "The attendance spreadsheet has more than one " . strtolower($definition["label"]) . " column.");
                    }
                    $detailHeaders[$key] = $index;
                    break;
                }
            }
            $missingDetailFields = [];
            foreach ($detailHeaders as $key => $headerIndex) {
                if (isset($detailFields[$key])) {
                    continue;
                }
                foreach ($csv["rows"] as $csvRow) {
                    if (trim($csvRow["values"][$headerIndex]) !== "") {
                        $missingDetailFields[] = strtolower(attendance_import_detail_definitions()[$key]["label"]);
                        break;
                    }
                }
            }
            if ($missingDetailFields !== []) {
                import_csv_error(
                    409,
                    "The database needs these optional attendance fields before they can be imported: "
                        . implode(", ", $missingDetailFields)
                        . ". Apply migrations/add-service-attendance-details.sql, then try again."
                );
            }
            $detailField = $findField($columns, $definition["database"]);
            if ($detailField !== null) {
                $detailFields[$key] = $detailField;
            }
        }
        if ($mappedColumn !== null) {
            if (isset($headerMap[$mappedColumn])) {
                import_csv_error(400, "The attendance CSV has more than one column for " . strtoupper($mappedColumn) . ". Keep one matching column.");
            }
            $headerMap[$mappedColumn] = $index;
        }
    }
    if (
        !isset($headerMap["attendance"]) ||
        (!isset($headerMap["id"]) && !isset($headerMap["date"]))
    ) {
        import_csv_error(400, "Use columns SERVICE_ID and ATTENDANCE, or SERVICE_TITLE, SERVICE_DATE, and ATTENDANCE.");
    }

    $select = [$quote($primaryKey), $quote($attendanceField)];
    if ($titleField !== null) $select[] = $quote($titleField);
    if ($dateField !== null) $select[] = $quote($dateField);
    $services = $pdo->query("SELECT " . implode(", ", array_unique($select)) . " FROM SERVICES")->fetchAll(PDO::FETCH_ASSOC);
    $servicesById = [];
    $servicesByTitleDate = [];
    $servicesByDate = [];
    $columnByName = [];
    foreach ($columns as $column) {
        $columnByName[(string) $column["Field"]] = $column;
    }
    $creationFields = array_values(array_filter([$titleField, $dateField, $attendanceField, ...array_values($detailFields)]));
    $creationBlocker = null;
    if ($titleField === null || $dateField === null) {
        $creationBlocker = "The SERVICES table needs a service title and date field to create missing services.";
    } elseif (stripos((string) $columnByName[$primaryKey]["Extra"], "auto_increment") === false) {
        $creationBlocker = "The SERVICES table needs an auto-generated ID to create missing services.";
    } else {
        foreach ($columns as $column) {
            $field = (string) $column["Field"];
            $generated = stripos((string) $column["Extra"], "generated") !== false;
            $autoIncrement = stripos((string) $column["Extra"], "auto_increment") !== false;
            if (
                !in_array($field, $creationFields, true) &&
                $column["Null"] !== "YES" &&
                $column["Default"] === null &&
                !$generated &&
                !$autoIncrement
            ) {
                $creationBlocker = "The SERVICES table requires an additional field that this spreadsheet cannot provide.";
                break;
            }
        }
    }
    foreach ($services as $service) {
        $id = (string) $service[$primaryKey];
        $servicesById[$id] = $service;
        if ($dateField !== null) {
            $serviceDate = substr((string) $service[$dateField], 0, 10);
            $servicesByDate[$serviceDate][] = $service;
            if ($titleField !== null) {
                $key = strtolower(trim((string) $service[$titleField])) . "|" . $serviceDate;
                $servicesByTitleDate[$key][] = $service;
            }
        }
    }

    $updates = [];
    $errors = [];
    $seen = [];
    $ignoredRows = 0;
    $missingTotals = 0;
    foreach ($csv["rows"] as $csvRow) {
        $rowErrorCount = count($errors);
        $values = $csvRow["values"];
        $attendance = $values[$headerMap["attendance"]];
        $rowDate = isset($headerMap["date"]) ? trim($values[$headerMap["date"]]) : "";
        $rowId = isset($headerMap["id"]) ? trim($values[$headerMap["id"]]) : "";
        $rowTitle = isset($headerMap["title"]) ? trim($values[$headerMap["title"]]) : "";
        $date = null;
        $title = null;
        if ($rowDate === "" && $rowId === "" && $rowTitle === "") {
            $ignoredRows++;
            continue;
        }
        if ($attendance === "" && $rowDate !== "" && $rowId === "" && $rowTitle === "") {
            $missingTotals++;
            continue;
        }
        if ($attendance === "" || preg_match("/^\\d+$/D", $attendance) !== 1 || filter_var($attendance, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]) === false) {
            $errors[] = ["row" => $csvRow["line"], "message" => "attendance must be a whole number greater than or equal to zero"];
            continue;
        }

        $rowDetails = [];
        foreach (attendance_import_detail_definitions() as $key => $definition) {
            if (!isset($detailHeaders[$key])) {
                continue;
            }
            $value = trim($values[$detailHeaders[$key]]);
            if ($value === "") {
                continue;
            }
            if (
                $definition["numeric"] &&
                (
                    preg_match("/^\\d+$/D", $value) !== 1 ||
                    filter_var($value, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]) === false
                )
            ) {
                $errors[] = ["row" => $csvRow["line"], "message" => strtolower($definition["label"]) . " must be a whole number greater than or equal to zero"];
                continue;
            }
            $rowDetails[$detailFields[$key]] = $definition["numeric"] ? (int) $value : $value;
        }
        if (count($errors) > $rowErrorCount) {
            continue;
        }

        $service = null;
        if ($rowId !== "") {
            $service = $servicesById[$rowId] ?? null;
            if ($service === null) {
                $errors[] = ["row" => $csvRow["line"], "message" => "service ID was not found"];
                continue;
            }
            $targetKey = "service:" . $service[$primaryKey];
        } elseif ($rowTitle === "" && isset($headerMap["date"])) {
            $date = normalize_import_date($rowDate);
            if ($date === null) {
                $errors[] = ["row" => $csvRow["line"], "message" => "enter a valid service date"];
                continue;
            }
            $matches = $servicesByDate[$date] ?? [];
            if (count($matches) > 1) {
                $errors[] = ["row" => $csvRow["line"], "message" => "more than one service matches this date; include a service ID or title"];
                continue;
            }
            if ($matches === []) {
                if ($creationBlocker !== null) {
                    $errors[] = ["row" => $csvRow["line"], "message" => $creationBlocker];
                    continue;
                }
                $service = null;
                $targetKey = "new:" . $date;
                $title = "Sunday Service";
            } else {
                $service = $matches[0];
                $targetKey = "service:" . $service[$primaryKey];
            }
        } else {
            if ($rowTitle === "" || $rowDate === "") {
                $errors[] = ["row" => $csvRow["line"], "message" => "enter a service ID or include the service title and date"];
                continue;
            }
            $title = $rowTitle;
            $date = normalize_import_date($rowDate);
            if ($date === null) {
                $errors[] = ["row" => $csvRow["line"], "message" => "service title and a valid YYYY-MM-DD service date are required"];
                continue;
            }
            $matches = $servicesByTitleDate[strtolower($title) . "|" . $date] ?? [];
            if (count($matches) > 1) {
                $errors[] = ["row" => $csvRow["line"], "message" => "more than one service matches this title and date; use SERVICE_ID"];
                continue;
            }
            if ($matches === []) {
                $sameDate = $servicesByDate[$date] ?? [];
                if ($sameDate !== []) {
                    $errors[] = ["row" => $csvRow["line"], "message" => "a service already exists on this date with a different title"];
                    continue;
                }
                if ($creationBlocker !== null) {
                    $errors[] = ["row" => $csvRow["line"], "message" => $creationBlocker];
                    continue;
                }
                $service = null;
                $targetKey = "new:" . $date;
            } else {
                $service = $matches[0];
                $targetKey = "service:" . $service[$primaryKey];
            }
        }

        if (isset($seen[$targetKey])) {
            $errors[] = ["row" => $csvRow["line"], "message" => "this service appears more than once in the CSV"];
            continue;
        }
        $seen[$targetKey] = true;
        $updates[] = [
            "id" => $service === null ? null : (string) $service[$primaryKey],
            "date" => $date,
            "title" => $title ?? ($service !== null && $titleField !== null ? (string) $service[$titleField] : "Sunday Service"),
            "attendance" => (int) $attendance,
            "details" => $rowDetails,
            "row" => $csvRow["line"]
        ];
    }

    if ($action === "preview") {
        echo json_encode([
            "success" => true,
            "message" => "Review the validation results before importing.",
            "total_rows" => count($csv["rows"]),
            "valid_rows" => count($updates),
            "create_count" => count(array_filter($updates, static fn (array $item): bool => $item["id"] === null)),
            "update_count" => count(array_filter($updates, static fn (array $item): bool => $item["id"] !== null)),
            "ignored_rows" => $ignoredRows,
            "missing_totals" => $missingTotals,
            "errors" => array_slice($errors, 0, 100)
        ], JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    if ($errors !== []) {
        import_csv_error(422, "No attendance totals were imported because some rows need correction.", [
            "total_rows" => count($csv["rows"]),
            "valid_rows" => count($updates),
            "create_count" => count(array_filter($updates, static fn (array $item): bool => $item["id"] === null)),
            "update_count" => count(array_filter($updates, static fn (array $item): bool => $item["id"] !== null)),
            "ignored_rows" => $ignoredRows,
            "missing_totals" => $missingTotals,
            "errors" => array_slice($errors, 0, 100)
        ]);
    }

    require_transactional_table($pdo, "SERVICES");
    $pdo->beginTransaction();
    try {
        foreach ($updates as $item) {
            if ($item["id"] === null) {
                $insertFields = [$titleField, $dateField, $attendanceField];
                $insertValues = [$item["title"], $item["date"], $item["attendance"]];
                foreach ($item["details"] as $field => $value) {
                    $insertFields[] = $field;
                    $insertValues[] = $value;
                }
                $insert = $pdo->prepare(
                    "INSERT INTO SERVICES (" . implode(", ", array_map($quote, $insertFields)) . ") VALUES ("
                    . implode(", ", array_fill(0, count($insertFields), "?")) . ")"
                );
                $insert->execute($insertValues);
                continue;
            }
            $updatesByField = [$attendanceField => $item["attendance"]] + $item["details"];
            $setClauses = array_map(static fn (string $field): string => $quote($field) . " = ?", array_keys($updatesByField));
            $update = $pdo->prepare(
                "UPDATE SERVICES SET " . implode(", ", $setClauses) . " WHERE " . $quote($primaryKey) . " = ?"
            );
            $update->execute([...array_values($updatesByField), $item["id"]]);
            if ($update->rowCount() === 0) {
                $check = $pdo->prepare("SELECT 1 FROM SERVICES WHERE " . $quote($primaryKey) . " = ?");
                $check->execute([$item["id"]]);
                if ($check->fetchColumn() === false) {
                    throw new RuntimeException("The selected service changed during the import.");
                }
            }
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
        "message" => count($updates) . " attendance totals imported successfully; "
            . count(array_filter($updates, static fn (array $item): bool => $item["id"] === null))
            . " services created and "
            . count(array_filter($updates, static fn (array $item): bool => $item["id"] !== null))
            . " existing services updated.",
        "imported" => count($updates),
        "created" => count(array_filter($updates, static fn (array $item): bool => $item["id"] === null)),
        "updated" => count(array_filter($updates, static fn (array $item): bool => $item["id"] !== null))
    ]);
} catch (InvalidArgumentException $exception) {
    import_csv_error(400, $exception->getMessage());
} catch (Throwable $exception) {
    error_log("Unable to import attendance totals: " . $exception->getMessage());
    import_csv_error(500, "Attendance import failed. No records from this import were saved.");
}
