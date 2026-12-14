<?php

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
        "message" => "Please sign in to manage services."
    ]);
}

$method = $_SERVER["REQUEST_METHOD"];
if (!in_array($method, ["GET", "POST", "PUT"], true)) {
    header("Allow: GET, POST, PUT");
    $respond(405, [
        "success" => false,
        "message" => "This request method is not supported."
    ]);
}

require_once "db.php";
require_once "attendance-import-fields.php";
require_once "attendance-validation.php";

$quoteIdentifier = static function (string $identifier): string {
    return "`" . str_replace("`", "``", $identifier) . "`";
};
$normalizeField = static function (string $field): string {
    return strtolower((string) preg_replace("/[^a-z0-9]/i", "", $field));
};
$findField = static function (array $columns, array $candidates) use ($normalizeField): ?string {
    foreach ($candidates as $candidate) {
        foreach ($columns as $column) {
            if ($normalizeField((string) $column["Field"]) === $candidate) {
                return (string) $column["Field"];
            }
        }
    }
    return null;
};

try {
    $calendarPath = __DIR__ . "/liturgical-service-titles.json";
    $calendarJson = file_get_contents($calendarPath);
    if ($calendarJson === false) {
        throw new RuntimeException("Unable to read the liturgical service titles.");
    }
    $liturgicalTitles = json_decode($calendarJson, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($liturgicalTitles)) {
        throw new RuntimeException("The liturgical service titles have an invalid format.");
    }

    $columns = $pdo->query("SHOW COLUMNS FROM SERVICES")->fetchAll(PDO::FETCH_ASSOC);
    $primaryKey = null;
    $visibleColumns = [];
    $formFields = [];

    foreach ($columns as $column) {
        $fieldName = (string) $column["Field"];
        $type = (string) $column["Type"];
        $extra = (string) $column["Extra"];
        $isPrimary = $column["Key"] === "PRI";
        $isGenerated = stripos($extra, "generated") !== false;
        $isAutoIncrement = stripos($extra, "auto_increment") !== false;
        $isBinary = preg_match("/blob|binary/i", $type) === 1;
        $isEnum = preg_match("/^(enum|set)\\(/i", $type) === 1;
        $enumValues = [];

        if ($isPrimary && $primaryKey === null) {
            $primaryKey = $fieldName;
        }
        if ($isBinary || $isGenerated) {
            continue;
        }

        $visibleColumns[] = $column;
        if (!$isPrimary && !$isAutoIncrement) {
            if ($isEnum && preg_match_all("/'((?:\\\\\\\\.|[^'])*)'/", $type, $matches)) {
                $enumValues = array_map(
                    static fn (string $value): string => stripcslashes($value),
                    $matches[1]
                );
            }

            $formFields[] = [
                "name" => $fieldName,
                "label" => trim((string) preg_replace("/[_-]+/", " ", $fieldName)),
                "type" => $type,
                "required" => $column["Null"] !== "YES" && $column["Default"] === null,
                "auto_fill" => $column["Default"] !== null
                    || preg_match("/^(current_timestamp|current_date|current_time)(\\(\\d*\\))?$/i", trim((string) $column["Default"])) === 1,
                "enum_values" => $enumValues
            ];
        }
    }

    if ($primaryKey === null) {
        error_log("SERVICES table does not have a primary key.");
        $respond(500, [
            "success" => false,
            "message" => "The SERVICES table needs a primary key before services can be listed."
        ]);
    }

    $titleField = $findField($columns, ["servicetitle", "title", "servicename", "name"]);
    $dateField = $findField($columns, ["servicedate", "dateofservice", "date"]);
    $attendanceField = $findField(
        $columns,
        ["attendance", "attendancecount", "attendancetotal", "totalattendance"]
    );
    $attendanceDetailFields = [];
    foreach (attendance_import_detail_definitions() as $key => $definition) {
        $fieldName = $findField($columns, $definition["database"]);
        if ($fieldName !== null) {
            $column = current(array_filter(
                $columns,
                static fn (array $candidate): bool => (string) $candidate["Field"] === $fieldName
            ));
            $attendanceDetailFields[$key] = [
                "field" => $fieldName,
                "label" => $definition["label"],
                "numeric" => $definition["numeric"],
                "nullable" => $column["Null"] === "YES"
            ];
        }
    }
    if ($titleField === null) {
        foreach ($columns as $column) {
            $name = (string) $column["Field"];
            if ($name !== $primaryKey && $name !== $dateField && $name !== $attendanceField) {
                $titleField = $name;
                break;
            }
        }
    }
    foreach ($formFields as &$field) {
        if ($field["name"] === $titleField) {
            $field["required"] = true;
        }
    }
    unset($field);

    if ($method === "GET") {
        $selectedFields = array_values(array_unique(array_filter([
            $primaryKey,
            $titleField,
            $dateField,
            $attendanceField,
            ...array_column($attendanceDetailFields, "field")
        ])));
        $selectFields = implode(", ", array_map($quoteIdentifier, $selectedFields));
        $rows = $pdo->query("SELECT {$selectFields} FROM SERVICES")->fetchAll(PDO::FETCH_ASSOC);
        $services = array_map(
            static function (array $row) use ($primaryKey, $titleField, $dateField, $attendanceField, $attendanceDetailFields, $liturgicalTitles): array {
                $attendanceDetails = [];
                $date = $dateField === null ? null : $row[$dateField];
                $dateKey = is_string($date) ? substr($date, 0, 10) : "";
                $title = $titleField === null ? null : $row[$titleField];
                if ($titleField !== null && array_key_exists($dateKey, $liturgicalTitles)) {
                    $title = $liturgicalTitles[$dateKey];
                }
                foreach ($attendanceDetailFields as $key => $detail) {
                    $value = $row[$detail["field"]] ?? null;
                    if ($value !== null && $value !== "") {
                        $attendanceDetails[] = [
                            "key" => $key,
                            "label" => $detail["label"],
                            "value" => (string) $value
                        ];
                    }
                }
                return [
                    "id" => $row[$primaryKey],
                    "title" => $title,
                    "date" => $date,
                    "attendance" => $attendanceField === null ? null : $row[$attendanceField],
                    "attendance_details" => $attendanceDetails
                ];
            },
            $rows
        );

        $respond(200, [
            "success" => true,
            "services" => $services,
            "fields" => $formFields,
            "title_field" => $titleField,
            "date_field" => $dateField,
            "attendance_fields" => array_map(
                static fn (string $key, array $detail): array => [
                    "key" => $key,
                    "label" => $detail["label"],
                    "numeric" => $detail["numeric"],
                    "nullable" => $detail["nullable"]
                ],
                array_keys($attendanceDetailFields),
                array_values($attendanceDetailFields)
            ),
            "attendance_available" => $attendanceField !== null
        ]);
    }

    if ($method === "PUT") {
        if ($attendanceField === null) {
            $respond(409, [
                "success" => false,
                "message" => "The SERVICES table does not have an attendance count field."
            ]);
        }

        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data)) {
            $respond(400, [
                "success" => false,
                "message" => "A valid JSON request body is required."
            ]);
        }
        $serviceId = $data["service_id"] ?? null;
        $attendance = $data["attendance"] ?? null;
        $attendanceValue = is_string($attendance) || is_int($attendance)
            ? filter_var($attendance, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]])
            : false;
        $details = $data["details"] ?? [];
        $detailsChanged = $data["details_changed"] ?? false;
        $recalculateTotal = $data["recalculate_total"] ?? false;
        if (
            (!is_string($serviceId) && !is_int($serviceId)) ||
            trim((string) $serviceId) === "" ||
            (!is_string($attendance) && !is_int($attendance)) ||
            preg_match("/^\\d+$/D", (string) $attendance) !== 1 ||
            $attendanceValue === false ||
            !is_array($details) ||
            !is_bool($detailsChanged) ||
            !is_bool($recalculateTotal)
        ) {
            $respond(400, [
                "success" => false,
                "message" => "Choose a service and enter a whole-number attendance count of zero or more."
            ]);
        }

        $serviceId = trim((string) $serviceId);
        $existingFields = array_values(array_unique(array_filter([
            $attendanceField,
            ...array_column($attendanceDetailFields, "field")
        ])));
        $existingService = $pdo->prepare(
            "SELECT " . implode(", ", array_map($quoteIdentifier, $existingFields))
            . " FROM `SERVICES` WHERE " . $quoteIdentifier($primaryKey) . " = ?"
        );
        $existingService->execute([$serviceId]);
        $existingServiceRow = $existingService->fetch(PDO::FETCH_ASSOC);
        if ($existingServiceRow === false) {
            $respond(404, [
                "success" => false,
                "message" => "The selected service could not be found."
            ]);
        }

        $updates = [$attendanceField => $attendanceValue];
        $attendanceBreakdown = [];
        if ($recalculateTotal) {
            foreach ($attendanceDetailFields as $key => $detail) {
                if (!$detail["numeric"]) {
                    continue;
                }
                $storedValue = $existingServiceRow[$detail["field"]] ?? null;
                if ($storedValue === null || $storedValue === "") {
                    $attendanceBreakdown[$key] = 0;
                    continue;
                }
                $numericValue = parse_nonnegative_whole_number(
                    is_string($storedValue) || is_int($storedValue)
                        ? $storedValue
                        : (string) $storedValue
                );
                if ($numericValue === false) {
                    $respond(409, [
                        "success" => false,
                        "message" => "{$detail["label"]} contains an invalid stored attendance value."
                    ]);
                }
                $attendanceBreakdown[$key] = $numericValue;
            }
        }

        if ($detailsChanged) {
            foreach ($details as $key => $value) {
                if (!is_string($key) || !isset($attendanceDetailFields[$key])) {
                    $respond(400, [
                        "success" => false,
                        "message" => "One or more service attendance details are invalid."
                    ]);
                }

                $detail = $attendanceDetailFields[$key];
                if ($value === null || $value === "") {
                    if ($detail["numeric"]) {
                        $attendanceBreakdown[$key] = 0;
                        $updates[$detail["field"]] = $detail["nullable"] ? null : 0;
                    } elseif ($detail["nullable"]) {
                        $updates[$detail["field"]] = null;
                    }
                    continue;
                }
                if (!is_string($value) && !is_int($value)) {
                    $respond(400, [
                        "success" => false,
                        "message" => "One or more service attendance details are invalid."
                    ]);
                }

                $value = trim((string) $value);
                if ($detail["numeric"]) {
                    $numericValue = parse_nonnegative_whole_number($value);
                    if ($numericValue === false) {
                        $respond(400, [
                            "success" => false,
                            "message" => "{$detail["label"]} must be numeric: enter a whole number of zero or more."
                        ]);
                    }
                    $value = $numericValue;
                    $attendanceBreakdown[$key] = $numericValue;
                }
                $updates[$detail["field"]] = $value;
            }
        }

        $addAttendanceCounts = static function (int ...$values) use ($respond): int {
            $total = 0;
            foreach ($values as $value) {
                if ($value > PHP_INT_MAX - $total) {
                    $respond(400, [
                        "success" => false,
                        "message" => "The combined attendance count is too large to save."
                    ]);
                }
                $total += $value;
            }
            return $total;
        };

        if ($recalculateTotal) {
            if (
                isset($attendanceDetailFields["in_person"]) ||
                isset($attendanceDetailFields["choir_musician"])
            ) {
                $attendanceBreakdown["total_in_person"] = $addAttendanceCounts(
                    $attendanceBreakdown["in_person"] ?? 0,
                    $attendanceBreakdown["choir_musician"] ?? 0
                );
                if (isset($attendanceDetailFields["total_in_person"])) {
                    $updates[$attendanceDetailFields["total_in_person"]["field"]] =
                        $attendanceBreakdown["total_in_person"];
                }
            }

            $totalInPerson = $attendanceBreakdown["total_in_person"]
                ?? ($attendanceBreakdown["in_person"] ?? 0)
                    + ($attendanceBreakdown["choir_musician"] ?? 0);
            $attendanceValue = $addAttendanceCounts(
                $totalInPerson,
                $attendanceBreakdown["zoom"] ?? 0,
                $attendanceBreakdown["others"] ?? 0
            );
            $updates[$attendanceField] = $attendanceValue;
        }

        $setClauses = array_map(
            static fn (string $field): string => $quoteIdentifier($field) . " = ?",
            array_keys($updates)
        );
        $updateAttendance = $pdo->prepare(
            "UPDATE `SERVICES` SET " . implode(", ", $setClauses)
            . " WHERE " . $quoteIdentifier($primaryKey) . " = ?"
        );
        $updateAttendance->execute([...array_values($updates), $serviceId]);
        $respond(200, [
            "success" => true,
            "attendance" => $attendanceValue,
            "message" => "Attendance recorded successfully."
        ]);
    }

    if ($titleField === null) {
        $respond(500, [
            "success" => false,
            "message" => "The SERVICES table does not have a title or name field."
        ]);
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $updates = $data["fields"] ?? null;
    if (!is_array($updates)) {
        $respond(400, [
            "success" => false,
            "message" => "Service details must be provided as a valid object."
        ]);
    }

    $allowedFields = [];
    foreach ($formFields as $field) {
        $allowedFields[$field["name"]] = $field;
    }

    foreach ($updates as $fieldName => $value) {
        if (
            !is_string($fieldName) ||
            !isset($allowedFields[$fieldName]) ||
            (!is_string($value) && $value !== null && !is_int($value) && !is_float($value))
        ) {
            $respond(400, [
                "success" => false,
                "message" => "One or more service fields are invalid."
            ]);
        }

        $updates[$fieldName] = is_string($value) ? trim($value) : $value;
    }

    if ($dateField !== null && isset($updates[$dateField])) {
        $dateKey = substr((string) $updates[$dateField], 0, 10);
        if (array_key_exists($dateKey, $liturgicalTitles)) {
            $updates[$titleField] = $liturgicalTitles[$dateKey];
        }
    }

    foreach ($formFields as $field) {
        if ($field["required"] && (!array_key_exists($field["name"], $updates) || $updates[$field["name"]] === "")) {
            $respond(400, [
                "success" => false,
                "message" => "Complete all required service fields."
            ]);
        }
    }

    $insertFields = [];
    $insertValues = [];
    foreach ($updates as $fieldName => $value) {
        $insertFields[] = $quoteIdentifier($fieldName);
        $insertValues[] = $value === "" ? null : $value;
    }
    if ($insertFields === []) {
        $respond(400, [
            "success" => false,
            "message" => "Enter the required service details."
        ]);
    }

    $placeholders = implode(", ", array_fill(0, count($insertFields), "?"));
    $stmt = $pdo->prepare(
        "INSERT INTO SERVICES (" . implode(", ", $insertFields) . ") VALUES ({$placeholders})"
    );
    $stmt->execute($insertValues);

    $respond(201, [
        "success" => true,
        "message" => "Service created successfully."
    ]);
} catch (PDOException $e) {
    error_log("Unable to manage services: " . $e->getMessage());
    $respond(500, [
        "success" => false,
        "message" => "Unable to load or save services. Please try again."
    ]);
} catch (JsonException | RuntimeException $e) {
    error_log("Unable to load liturgical service titles: " . $e->getMessage());
    $respond(500, [
        "success" => false,
        "message" => "Unable to load the liturgical service titles."
    ]);
}
