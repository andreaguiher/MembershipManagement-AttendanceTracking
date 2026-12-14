<?php

require_once "auth.php";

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
if (!in_array($method, ["GET", "POST", "PUT", "DELETE"], true)) {
    header("Allow: GET, POST, PUT, DELETE");
    $respond(405, [
        "success" => false,
        "message" => "This request method is not supported."
    ]);
}

require_once "db.php";
if ($method !== "GET") {
    require_non_light_user($pdo);
}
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

$calendarPath = __DIR__ . "/church-service-calendar.json";
$calendarContents = file_get_contents($calendarPath);
if ($calendarContents === false) {
    error_log("Unable to read church service calendar: " . $calendarPath);
    $respond(500, [
        "success" => false,
        "message" => "The service calendar is unavailable."
    ]);
}
$calendarTitles = json_decode($calendarContents, true);
if (!is_array($calendarTitles)) {
    error_log("Unable to parse church service calendar: " . json_last_error_msg());
    $respond(500, [
        "success" => false,
        "message" => "The service calendar is invalid."
    ]);
}
foreach ($calendarTitles as $serviceDate => $title) {
    if (
        !is_string($serviceDate) ||
        preg_match("/^\\d{4}-\\d{2}-\\d{2}$/D", $serviceDate) !== 1 ||
        !is_string($title) ||
        trim($title) === ""
    ) {
        error_log("Church service calendar contains an invalid date or title.");
        $respond(500, [
            "success" => false,
            "message" => "The service calendar is invalid."
        ]);
    }
}

try {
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
    $memberField = $findField($columns, ["memberid"]);
    $paymentStatusField = $findField($columns, ["paymentstatus"]);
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
        $memberOptions = [];
        $currentUserName = null;
        if ($memberField !== null) {
            $memberColumns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
            $memberPrimaryKey = null;
            foreach ($memberColumns as $column) {
                $fieldName = (string) $column["Field"];
                if ($column["Key"] === "PRI" && $memberPrimaryKey === null) {
                    $memberPrimaryKey = $fieldName;
                }
            }

            if ($memberPrimaryKey === null) {
                $respond(500, [
                    "success" => false,
                    "message" => "The MEMBER table needs a primary key to select a member for this service."
                ]);
            }

            $findMemberNameField = static function (array $candidates) use ($memberColumns, $normalizeField): ?string {
                foreach ($memberColumns as $column) {
                    $fieldName = (string) $column["Field"];
                    if (in_array($normalizeField($fieldName), $candidates, true)) {
                        return $fieldName;
                    }
                }
                return null;
            };
            $memberNameFieldGroups = [
                ["prefix", "nameprefix"],
                ["firstname", "givenname", "first"],
                ["nickname"],
                ["middlename"],
                ["lastname", "surname", "last"],
                ["suffix", "namesuffix"]
            ];
            $memberNameFields = array_values(array_filter(array_map(
                $findMemberNameField,
                $memberNameFieldGroups
            )));
            $familyNameField = $findMemberNameField(["maidenname", "familyname"]);
            $lastNameField = $findMemberNameField(["lastname", "surname", "last"]);
            $fullNameField = $findMemberNameField(["fullname", "membername", "name"]);

            if ($memberNameFields === [] && $familyNameField === null && $fullNameField === null) {
                $respond(500, [
                    "success" => false,
                    "message" => "The MEMBER table does not have name fields to choose a member for this service."
                ]);
            }

            $selectedMemberFields = array_values(array_unique(array_filter([
                $memberPrimaryKey,
                ...$memberNameFields,
                $familyNameField,
                $fullNameField
            ])));
            $memberSelect = implode(", ", array_map($quoteIdentifier, $selectedMemberFields));
            $memberOrderFields = $memberNameFields !== []
                ? $memberNameFields
                : array_values(array_filter([$fullNameField, $familyNameField]));
            $memberOrder = implode(", ", array_map($quoteIdentifier, $memberOrderFields));
            $memberRows = $pdo->query(
                "SELECT {$memberSelect} FROM MEMBER ORDER BY {$memberOrder}"
            )->fetchAll(PDO::FETCH_ASSOC);
            foreach ($memberRows as $memberRow) {
                $nameParts = array_values(array_filter(array_map(
                    static fn (?string $field): string => trim((string) ($field === null ? "" : ($memberRow[$field] ?? ""))),
                    $memberNameFields
                )));
                $lastName = $lastNameField === null ? "" : trim((string) ($memberRow[$lastNameField] ?? ""));
                $familyName = $familyNameField === null ? "" : trim((string) ($memberRow[$familyNameField] ?? ""));
                if ($familyName !== "" && $familyName !== $lastName) {
                    $nameParts[] = "({$familyName})";
                }
                $name = trim(implode(" ", $nameParts));
                if ($name === "" && $fullNameField !== null) {
                    $name = trim((string) ($memberRow[$fullNameField] ?? ""));
                }
                if ($name !== "") {
                    $memberOptions[] = [
                        "id" => (string) $memberRow[$memberPrimaryKey],
                        "name" => $name
                    ];
                }
            }
        }

        $memberColumns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
        $currentUserIdField = $findField($memberColumns, ["userid"]);
        $currentUserFirstNameField = $findField($memberColumns, ["firstname", "givenname", "first"]);
        $currentUserLastNameField = $findField($memberColumns, ["lastname", "surname", "familyname", "last"]);
        if (
            $currentUserIdField !== null &&
            $currentUserFirstNameField !== null &&
            $currentUserLastNameField !== null
        ) {
            $currentUserStmt = $pdo->prepare(
                "SELECT " . $quoteIdentifier($currentUserFirstNameField) . ", "
                . $quoteIdentifier($currentUserLastNameField)
                . " FROM MEMBER WHERE " . $quoteIdentifier($currentUserIdField) . " = ? LIMIT 1"
            );
            $currentUserStmt->execute([$_SESSION["user_id"]]);
            $currentUserMember = $currentUserStmt->fetch(PDO::FETCH_ASSOC);
            if ($currentUserMember !== false) {
                $currentUserName = trim(
                    trim((string) ($currentUserMember[$currentUserFirstNameField] ?? ""))
                    . " "
                    . trim((string) ($currentUserMember[$currentUserLastNameField] ?? ""))
                );
                if ($currentUserName === "") {
                    $currentUserName = null;
                }
            }
        }

        $selectedFields = array_values(array_unique(array_filter([
            $primaryKey,
            $titleField,
            $dateField,
            $attendanceField,
            $memberField,
            $paymentStatusField,
            ...array_column($attendanceDetailFields, "field")
        ])));
        $selectFields = implode(", ", array_map($quoteIdentifier, $selectedFields));
        $rows = $pdo->query("SELECT {$selectFields} FROM SERVICES")->fetchAll(PDO::FETCH_ASSOC);
        $services = array_map(
            static function (array $row) use ($primaryKey, $titleField, $dateField, $attendanceField, $memberField, $paymentStatusField, $attendanceDetailFields): array {
                $attendanceDetails = [];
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
                    "title" => $titleField === null ? null : $row[$titleField],
                    "date" => $dateField === null ? null : $row[$dateField],
                    "attendance" => $attendanceField === null ? null : $row[$attendanceField],
                    "member_id" => $memberField === null ? null : $row[$memberField],
                    "payment_status" => $paymentStatusField === null ? null : $row[$paymentStatusField],
                    "attendance_details" => $attendanceDetails
                ];
            },
            $rows
        );

        $respond(200, [
            "success" => true,
            "services" => $services,
            "calendar_titles" => $calendarTitles,
            "fields" => $formFields,
            "title_field" => $titleField,
            "date_field" => $dateField,
            "member_field" => $memberField,
            "payment_status_field" => $paymentStatusField,
            "member_options" => $memberOptions,
            "current_user_name" => $currentUserName,
            "read_only" => is_light_user($pdo),
            "attendance_fields" => array_map(
                static fn (string $key, array $detail): array => [
                    "key" => $key,
                    "name" => $detail["field"],
                    "label" => $detail["label"],
                    "numeric" => $detail["numeric"],
                    "nullable" => $detail["nullable"]
                ],
                array_keys($attendanceDetailFields),
                array_values($attendanceDetailFields)
            ),
            "attendance_field_name" => $attendanceField,
            "attendance_available" => $attendanceField !== null
        ]);
    }

    if ($method === "DELETE") {
        $data = json_decode(file_get_contents("php://input"), true);
        $serviceId = is_array($data) ? ($data["service_id"] ?? null) : null;
        if (
            (!is_string($serviceId) && !is_int($serviceId)) ||
            trim((string) $serviceId) === ""
        ) {
            $respond(400, [
                "success" => false,
                "message" => "A valid service ID is required."
            ]);
        }

        $deleteService = $pdo->prepare(
            "DELETE FROM `SERVICES` WHERE " . $quoteIdentifier($primaryKey) . " = ?"
        );
        $deleteService->execute([trim((string) $serviceId)]);
        if ($deleteService->rowCount() !== 1) {
            $respond(404, [
                "success" => false,
                "message" => "The selected service could not be found."
            ]);
        }

        $respond(200, [
            "success" => true,
            "message" => "Service deleted successfully."
        ]);
    }

    if ($method === "POST") {
        $data = json_decode(file_get_contents("php://input"), true);
        if (is_array($data) && ($data["action"] ?? null) === "update_altar_flowers") {
            if ($memberField === null || $paymentStatusField === null) {
                $respond(409, [
                    "success" => false,
                    "message" => "The SERVICES table needs member and payment status fields to update altar flower purchases."
                ]);
            }

            $serviceId = $data["service_id"] ?? null;
            $memberId = $data["member_id"] ?? null;
            $paymentStatus = $data["payment_status"] ?? null;
            if (
                (!is_string($serviceId) && !is_int($serviceId)) ||
                trim((string) $serviceId) === "" ||
                ($memberId !== null && !is_string($memberId) && !is_int($memberId)) ||
                (!is_string($paymentStatus) && !is_int($paymentStatus)) ||
                !in_array((string) $paymentStatus, ["0", "1"], true)
            ) {
                $respond(400, [
                    "success" => false,
                    "message" => "Choose a valid altar flower purchaser and payment status."
                ]);
            }

            $serviceId = trim((string) $serviceId);
            $memberId = $memberId === null ? "" : trim((string) $memberId);
            $memberFieldDefinition = null;
            foreach ($formFields as $field) {
                if ($field["name"] === $memberField) {
                    $memberFieldDefinition = $field;
                    break;
                }
            }
            if ($memberId === "" && $memberFieldDefinition !== null && $memberFieldDefinition["required"]) {
                $respond(400, [
                    "success" => false,
                    "message" => "Choose a member for the altar flower purchase."
                ]);
            }

            $existingService = $pdo->prepare(
                "SELECT 1 FROM `SERVICES` WHERE " . $quoteIdentifier($primaryKey) . " = ?"
            );
            $existingService->execute([$serviceId]);
            if ($existingService->fetchColumn() === false) {
                $respond(404, [
                    "success" => false,
                    "message" => "The selected service could not be found."
                ]);
            }

            if ($memberId !== "") {
                $memberColumns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
                $memberPrimaryKey = null;
                foreach ($memberColumns as $column) {
                    if ($column["Key"] === "PRI") {
                        $memberPrimaryKey = (string) $column["Field"];
                        break;
                    }
                }
                if ($memberPrimaryKey === null) {
                    $respond(500, [
                        "success" => false,
                        "message" => "The MEMBER table needs a primary key to validate the selected purchaser."
                    ]);
                }
                $memberExists = $pdo->prepare(
                    "SELECT 1 FROM MEMBER WHERE " . $quoteIdentifier($memberPrimaryKey) . " = ?"
                );
                $memberExists->execute([$memberId]);
                if ($memberExists->fetchColumn() === false) {
                    $respond(400, [
                        "success" => false,
                        "message" => "Select a valid member for the altar flower purchase."
                    ]);
                }
            }

            $updateAltarFlowers = $pdo->prepare(
                "UPDATE `SERVICES` SET " . $quoteIdentifier($memberField) . " = ?, "
                . $quoteIdentifier($paymentStatusField) . " = ?"
                . " WHERE " . $quoteIdentifier($primaryKey) . " = ?"
            );
            $updateAltarFlowers->execute([
                $memberId === "" ? null : $memberId,
                (int) $paymentStatus,
                $serviceId
            ]);
            $respond(200, [
                "success" => true,
                "message" => "Altar flower purchase updated successfully."
            ]);
        }

        if (is_array($data) && ($data["action"] ?? null) === "sync_calendar_titles") {
            if ($titleField === null || $dateField === null) {
                $respond(409, [
                    "success" => false,
                    "message" => "The SERVICES table needs both a name field and a date field to sync calendar names."
                ]);
            }

            $select = $pdo->query(
                "SELECT " . $quoteIdentifier($primaryKey) . ", "
                . $quoteIdentifier($dateField) . ", " . $quoteIdentifier($titleField)
                . " FROM SERVICES WHERE " . $quoteIdentifier($dateField) . " IS NOT NULL"
            );
            $serviceRows = $select->fetchAll(PDO::FETCH_ASSOC);
            $updateTitle = $pdo->prepare(
                "UPDATE SERVICES SET " . $quoteIdentifier($titleField) . " = ?"
                . " WHERE " . $quoteIdentifier($primaryKey) . " = ?"
                . " AND (" . $quoteIdentifier($titleField) . " IS NULL OR "
                . $quoteIdentifier($titleField) . " <> ?)"
            );
            $updated = 0;
            $pdo->beginTransaction();
            try {
                foreach ($serviceRows as $serviceRow) {
                    $serviceDate = substr((string) $serviceRow[$dateField], 0, 10);
                    if (!array_key_exists($serviceDate, $calendarTitles)) {
                        continue;
                    }

                    $calendarTitle = $calendarTitles[$serviceDate];
                    if ((string) ($serviceRow[$titleField] ?? "") === $calendarTitle) {
                        continue;
                    }

                    $updateTitle->execute([
                        $calendarTitle,
                        $serviceRow[$primaryKey],
                        $calendarTitle
                    ]);
                    $updated += $updateTitle->rowCount();
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }

            $respond(200, [
                "success" => true,
                "updated" => $updated,
                "message" => $updated === 1
                    ? "Updated 1 service name from the calendar."
                    : "Updated {$updated} service names from the calendar."
            ]);
        }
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
        $attendanceValue = parse_nonnegative_whole_number($attendance);
        if (
            (!is_string($serviceId) && !is_int($serviceId)) ||
            trim((string) $serviceId) === "" ||
            $attendanceValue === false
        ) {
            $respond(400, [
                "success" => false,
                "message" => "Choose a service and enter a numeric attendance count as a whole number of zero or more."
            ]);
        }

        $serviceId = trim((string) $serviceId);
        $existingService = $pdo->prepare(
            "SELECT 1 FROM `SERVICES` WHERE " . $quoteIdentifier($primaryKey) . " = ?"
        );
        $existingService->execute([$serviceId]);
        if ($existingService->fetchColumn() === false) {
            $respond(404, [
                "success" => false,
                "message" => "The selected service could not be found."
            ]);
        }

        $details = $data["details"] ?? [];
        if (!is_array($details)) {
            $respond(400, [
                "success" => false,
                "message" => "Service attendance details must be provided as a valid object."
            ]);
        }

        $updates = [$attendanceField => $attendanceValue];
        $attendanceBreakdown = [];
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

        if (
            array_key_exists("in_person", $attendanceBreakdown) ||
            array_key_exists("choir_musician", $attendanceBreakdown)
        ) {
            $attendanceBreakdown["total_in_person"] =
                ($attendanceBreakdown["in_person"] ?? 0) + ($attendanceBreakdown["choir_musician"] ?? 0);
            if (isset($attendanceDetailFields["total_in_person"])) {
                $updates[$attendanceDetailFields["total_in_person"]["field"]] =
                    $attendanceBreakdown["total_in_person"];
            }
        }

        if ($attendanceBreakdown !== []) {
            $totalInPerson = $attendanceBreakdown["total_in_person"] ?? null;
            $attendanceValue = $totalInPerson === null
                ? ($attendanceBreakdown["in_person"] ?? 0) + ($attendanceBreakdown["choir_musician"] ?? 0)
                : $totalInPerson;
            $attendanceValue += ($attendanceBreakdown["zoom"] ?? 0) + ($attendanceBreakdown["others"] ?? 0);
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

    $attendanceInputLabels = [];
    if ($attendanceField !== null) {
        $attendanceInputLabels[$attendanceField] = "Attendance";
    }
    foreach ($attendanceDetailFields as $detail) {
        if ($detail["numeric"]) {
            $attendanceInputLabels[$detail["field"]] = $detail["label"];
        }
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

        $value = is_string($value) ? trim($value) : $value;
        if (isset($attendanceInputLabels[$fieldName]) && $value !== null && $value !== "") {
            $numericValue = parse_nonnegative_whole_number($value);
            if ($numericValue === false) {
                $respond(400, [
                    "success" => false,
                    "message" => $attendanceInputLabels[$fieldName]
                        . " must be a whole number of zero or more."
                ]);
            }
            $value = $numericValue;
        }
        $updates[$fieldName] = $value;
    }

    if (
        $dateField !== null &&
        $titleField !== null &&
        array_key_exists($dateField, $updates)
    ) {
        $serviceDate = substr((string) $updates[$dateField], 0, 10);
        if (isset($calendarTitles[$serviceDate]) && is_string($calendarTitles[$serviceDate])) {
            $updates[$titleField] = $calendarTitles[$serviceDate];
        }
    }

    if ($memberField !== null && array_key_exists($memberField, $updates) && $updates[$memberField] !== "") {
        $memberColumns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
        $memberPrimaryKey = null;
        foreach ($memberColumns as $column) {
            if ($column["Key"] === "PRI") {
                $memberPrimaryKey = (string) $column["Field"];
                break;
            }
        }
        if ($memberPrimaryKey === null) {
            $respond(500, [
                "success" => false,
                "message" => "The MEMBER table needs a primary key to validate the selected member."
            ]);
        }
        $memberExists = $pdo->prepare(
            "SELECT 1 FROM MEMBER WHERE " . $quoteIdentifier($memberPrimaryKey) . " = ?"
        );
        $memberExists->execute([$updates[$memberField]]);
        if ($memberExists->fetchColumn() === false) {
            $respond(400, [
                "success" => false,
                "message" => "Select a valid member."
            ]);
        }
    }

    foreach ($formFields as $field) {
        if (
            $field["required"] &&
            (!array_key_exists($field["name"], $updates) ||
                $updates[$field["name"]] === "" ||
                $updates[$field["name"]] === null)
        ) {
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
    $isReferencedService = $method === "DELETE" && $e->getCode() === "23000";
    $respond($isReferencedService ? 409 : 500, [
        "success" => false,
        "message" => $isReferencedService
            ? "Cannot delete this service because related records still reference it."
            : "Unable to load or save services. Please try again."
    ]);
}
