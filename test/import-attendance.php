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
        $values = $csvRow["values"];
        $attendance = $values[$headerMap["attendance"]];
        $rowDate = isset($headerMap["date"]) ? trim($values[$headerMap["date"]]) : "";
        $rowId = isset($headerMap["id"]) ? trim($values[$headerMap["id"]]) : "";
        $rowTitle = isset($headerMap["title"]) ? trim($values[$headerMap["title"]]) : "";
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

        $service = null;
        if ($rowId !== "") {
            $service = $servicesById[$rowId] ?? null;
        } elseif ($rowTitle === "" && isset($headerMap["date"])) {
            $date = normalize_import_date($rowDate);
            if ($date === null) {
                $errors[] = ["row" => $csvRow["line"], "message" => "enter a valid service date"];
                continue;
            }
            $matches = $servicesByDate[$date] ?? [];
            if (count($matches) !== 1) {
                $errors[] = ["row" => $csvRow["line"], "message" => count($matches) === 0
                    ? "no existing service matches this date"
                    : "more than one service matches this date; include a service ID or title"];
                continue;
            }
            $service = $matches[0];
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
            if (count($matches) !== 1) {
                $errors[] = ["row" => $csvRow["line"], "message" => count($matches) === 0
                    ? "no existing service matches this title and date"
                    : "more than one service matches this title and date; use SERVICE_ID"];
                continue;
            }
            $service = $matches[0];
        }

        if ($service === null) {
            $errors[] = ["row" => $csvRow["line"], "message" => "service was not found; import only updates existing services"];
            continue;
        }

        $id = (string) $service[$primaryKey];
        if (isset($seen[$id])) {
            $errors[] = ["row" => $csvRow["line"], "message" => "this service appears more than once in the CSV"];
            continue;
        }
        $seen[$id] = true;
        $updates[] = ["id" => $id, "attendance" => (int) $attendance, "row" => $csvRow["line"]];
    }

    if ($action === "preview") {
        echo json_encode([
            "success" => true,
            "message" => "Review the validation results before importing.",
            "total_rows" => count($csv["rows"]),
            "valid_rows" => count($updates),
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
            "ignored_rows" => $ignoredRows,
            "missing_totals" => $missingTotals,
            "errors" => array_slice($errors, 0, 100)
        ]);
    }

    require_transactional_table($pdo, "SERVICES");
    $update = $pdo->prepare("UPDATE SERVICES SET " . $quote($attendanceField) . " = ? WHERE " . $quote($primaryKey) . " = ?");
    $pdo->beginTransaction();
    try {
        foreach ($updates as $item) {
            $update->execute([$item["attendance"], $item["id"]]);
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
        "message" => count($updates) . " attendance totals imported successfully.",
        "imported" => count($updates)
    ]);
} catch (InvalidArgumentException $exception) {
    import_csv_error(400, $exception->getMessage());
} catch (Throwable $exception) {
    error_log("Unable to import attendance totals: " . $exception->getMessage());
    import_csv_error(500, "Attendance import failed. No records from this import were saved.");
}
