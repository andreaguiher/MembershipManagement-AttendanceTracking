<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: POST");

    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);

    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$primaryKey = $data["primary_key"] ?? ($_POST["primary_key"] ?? null);
$primaryValue = $data["primary_value"] ?? ($_POST["primary_value"] ?? null);
$updates = $data["fields"] ?? null;

if (isset($_SERVER["CONTENT_TYPE"]) && stripos($_SERVER["CONTENT_TYPE"], "multipart/form-data") !== false) {
    $updates = json_decode($_POST["fields"] ?? "[]", true);
    if (!is_array($updates)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Member field updates must be a valid object."
        ]);

        exit;
    }
    if (isset($updates[0]) && is_array($updates[0]) && array_key_exists("field", $updates[0])) {
        $fieldUpdates = [];
        foreach ($updates as $update) {
            if (
                !is_array($update) ||
                !is_string($update["field"] ?? null) ||
                !array_key_exists("value", $update)
            ) {
                http_response_code(400);

                echo json_encode([
                    "success" => false,
                    "message" => "Member field updates must include a field name and value."
                ]);

                exit;
            }
            $fieldUpdates[$update["field"]] = $update["value"];
        }
        $updates = $fieldUpdates;
    }
}

if (
    !is_string($primaryKey) ||
    $primaryKey === "" ||
    (!is_string($primaryValue) && !is_int($primaryValue)) ||
    !is_array($updates) ||
    ($updates === [] && ($_FILES["photo"]["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A member identifier and at least one field update are required."
    ]);

    exit;
}

require_once "db.php";
require_non_light_user($pdo);
require_once "member-photo.php";
require_once "member-auto-fill.php";
require_once "member-field-rules.php";
require_once "member-audit.php";

try {
    $photoColumn = getMemberPhotoColumnName($pdo);
    $columns = $pdo->query("show columns from MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $primaryColumn = null;
    $allowedColumns = [];

    foreach ($columns as $column) {
        $fieldName = (string) $column["Field"];
        if (preg_match('/^(user|family|family[_-]?role)[_-]?id$/i', $fieldName) === 1) {
            continue;
        }

        $allowedColumns[$fieldName] = $column;
        if ($column["Key"] === "PRI") {
            $primaryColumn = $fieldName;
        }
    }

    if ($primaryColumn === null) {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "The MEMBER table needs a primary key before member details can be saved."
        ]);

        exit;
    }

    if ($primaryColumn !== $primaryKey) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "The member identifier is invalid."
        ]);

        exit;
    }

    $deathDateField = null;
    $statusField = null;
    foreach ($allowedColumns as $field => $column) {
        if ($deathDateField === null && is_member_death_date_field($field)) {
            $deathDateField = $field;
        }
        if ($statusField === null && is_member_status_field($field)) {
            $statusField = $field;
        }
    }
    $nameIdentityFields = get_member_name_identity_fields($allowedColumns);
    if ($nameIdentityFields !== null) {
        $quotedPrimaryColumn = "`" . str_replace("`", "``", $primaryColumn) . "`";
        $nameFields = array_values($nameIdentityFields);
        $quotedNameFields = array_map(
            static fn (string $field): string => "`" . str_replace("`", "``", $field) . "`",
            $nameFields
        );
        $existingNameQuery = $pdo->prepare(
            "SELECT " . implode(", ", $quotedNameFields)
            . " FROM MEMBER WHERE $quotedPrimaryColumn = ?"
        );
        $existingNameQuery->execute([$primaryValue]);
        $existingNames = $existingNameQuery->fetch(PDO::FETCH_ASSOC);
        if ($existingNames !== false) {
            $firstName = trim((string) (
                $updates[$nameIdentityFields["first"]]
                ?? $existingNames[$nameIdentityFields["first"]]
                ?? ""
            ));
            $lastName = trim((string) (
                $updates[$nameIdentityFields["last"]]
                ?? $existingNames[$nameIdentityFields["last"]]
                ?? ""
            ));
            if (
                $firstName !== "" &&
                $lastName !== "" &&
                member_name_already_exists(
                    $pdo,
                    $allowedColumns,
                    $firstName,
                    $lastName,
                    $primaryColumn,
                    $primaryValue
                )
            ) {
                http_response_code(409);

                echo json_encode([
                    "success" => false,
                    "code" => "duplicate_member",
                    "message" => "A member with this first and last name already exists."
                ]);

                exit;
            }
        }
    }

    if ($deathDateField !== null && $statusField !== null) {
        $quotedPrimaryColumn = "`" . str_replace("`", "``", $primaryColumn) . "`";
        $quotedDeathDateField = "`" . str_replace("`", "``", $deathDateField) . "`";
        $deathDateQuery = $pdo->prepare(
            "SELECT $quotedDeathDateField FROM MEMBER WHERE $quotedPrimaryColumn = ?"
        );
        $deathDateQuery->execute([$primaryValue]);
        $existingDeathDate = $deathDateQuery->fetchColumn();
        $effectiveDeathDate = array_key_exists($deathDateField, $updates)
            ? $updates[$deathDateField]
            : $existingDeathDate;
        if (has_member_death_date($effectiveDeathDate)) {
            $updates[$statusField] = member_inactive_status_value($allowedColumns[$statusField]);
        }
    }

    $photoUpload = $_FILES["photo"] ?? null;
    $photoPath = null;
    if (is_array($photoUpload) && ($photoUpload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $photoPath = saveMemberPhotoUpload($photoUpload);
            $updates[$photoColumn] = $photoPath;
        } catch (InvalidArgumentException $exception) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => $exception->getMessage()
            ]);

            exit;
        }
    }

    $setClauses = [];
    $values = [];

    foreach ($updates as $field => $value) {
        $field = (string) $field;
        if (
            !isset($allowedColumns[$field]) ||
            is_member_creation_user_field($field) ||
            (strcasecmp($field, $photoColumn) === 0 && $photoPath === null) ||
            is_member_auto_fill_date($allowedColumns[$field]) ||
            $field === $primaryColumn ||
            stripos($allowedColumns[$field]["Extra"], "generated") !== false ||
            stripos($allowedColumns[$field]["Type"], "blob") !== false ||
            stripos($allowedColumns[$field]["Type"], "binary") !== false ||
            (!is_string($value) && $value !== null && !is_int($value) && !is_float($value))
        ) {
            http_response_code(400);
            $invalidFieldMessage = trim($field) !== ""
                ? "The " . format_member_field_label($field) . " field is invalid or cannot be edited."
                : "An update field name is missing or invalid; no SQL was executed.";

            echo json_encode([
                "success" => false,
                "field" => $field !== "" ? $field : null,
                "message" => $invalidFieldMessage
            ]);

            exit;
        }

        if (
            is_member_phone_field($field) &&
            is_string($value) &&
            preg_match_all('/\d/', $value) === 0
        ) {
            $value = null;
            $updates[$field] = null;
        }

        if (
            is_member_optional_personal_date_year_field($field) &&
            ($value === null || (is_string($value) && trim($value) === ""))
        ) {
            $value = $allowedColumns[$field]["Null"] === "YES" ? null : "0";
            $updates[$field] = $value;
        }

        if (
            is_member_phone_field($field) &&
            ($value === null || (is_string($value) && trim($value) === ""))
        ) {
            if ($allowedColumns[$field]["Null"] !== "YES") {
                http_response_code(409);

                echo json_encode([
                    "success" => false,
                    "message" => format_member_field_label($field) . " must allow NULL when no phone number is provided."
                ]);

                exit;
            }
            $value = null;
            $updates[$field] = null;
        }

        if (
            is_member_optional_personal_date_field($field) &&
            ($value === null || (is_string($value) && trim($value) === ""))
        ) {
            if ($allowedColumns[$field]["Null"] !== "YES") {
                http_response_code(409);

                echo json_encode([
                    "success" => false,
                    "message" => "The " . strtolower(str_replace("_", " ", $field)) . " column must allow NULL to leave this date blank."
                ]);

                exit;
            }
            $value = null;
            $updates[$field] = null;
        }

        if (
            is_member_membership_date_field($field) &&
            $allowedColumns[$field]["Null"] !== "YES" &&
            $allowedColumns[$field]["Default"] === null &&
            ($value === null || (is_string($value) && trim($value) === ""))
        ) {
            http_response_code(409);

            echo json_encode([
                "success" => false,
                "message" => "The " . strtolower(str_replace("_", " ", $field)) . " column must allow NULL or have a database default to be optional."
            ]);

            exit;
        }

        if (
            is_required_member_field($field) &&
            !is_member_optional_personal_date_field($field) &&
            ($value === null || (is_string($value) && trim($value) === ""))
        ) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "The " . strtolower(str_replace("_", " ", $field)) . " field is required."
            ]);

            exit;
        }

        if (
            is_member_phone_field($field) &&
            is_string($value) &&
            trim($value) !== "" &&
            !is_valid_member_phone_number($value)
        ) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "Phone numbers must be at least 10 digits long."
            ]);

            exit;
        }

        if (is_member_name_field($field) && is_string($value) && !is_valid_member_name_length($value)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "Name fields must be 50 characters or fewer."
            ]);

            exit;
        }

        if (
            is_member_marriage_date_part_field($field) &&
            $value !== null &&
            $value !== "" &&
            (!is_numeric($value) || (float) $value < 0)
        ) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "Marriage day, month, and year values cannot be negative."
            ]);

            exit;
        }

        if (is_member_calendar_date_field($field) && $value !== null && $value !== "") {
            if (!is_string($value) || !is_valid_member_calendar_date($value)) {
                http_response_code(400);

                echo json_encode([
                    "success" => false,
                    "message" => "Enter a valid date for " . strtolower(str_replace("_", " ", $field)) . "."
                ]);

                exit;
            }
            if (
                (is_member_birth_date_field($field) || is_member_marriage_date_field($field)) &&
                !is_valid_member_date_not_after_today($value)
            ) {
                http_response_code(400);

                echo json_encode([
                    "success" => false,
                    "message" => is_member_marriage_date_field($field)
                        ? "Marriage date cannot be after today."
                        : "Birth date cannot be after today."
                ]);

                exit;
            }
            if (preg_match("/^(datetime|timestamp)/i", $allowedColumns[$field]["Type"])) {
                $updates[$field] = $value . " 00:00:00";
                $value = $updates[$field];
            }
        }

        $columnName = str_replace("`", "``", $field);
        $setClauses[] = "`$columnName` = ?";
        $values[] = $value;
    }

    $datePartFields = [];
    foreach (get_member_personal_date_part_fields($allowedColumns) as $parts) {
        $datePartFields = array_merge($datePartFields, array_values($parts));
    }
    if ($datePartFields !== []) {
        $datePartFields = array_values(array_unique($datePartFields));
        $quotedDatePartFields = array_map(
            static fn (string $field): string => "`" . str_replace("`", "``", $field) . "`",
            $datePartFields
        );
        $quotedPrimaryColumn = "`" . str_replace("`", "``", $primaryColumn) . "`";
        $existingDatePartsStmt = $pdo->prepare(
            "SELECT " . implode(", ", $quotedDatePartFields)
            . " FROM MEMBER WHERE $quotedPrimaryColumn = ?"
        );
        $existingDatePartsStmt->execute([$primaryValue]);
        $existingDateParts = $existingDatePartsStmt->fetch(PDO::FETCH_ASSOC);
        $effectiveDateParts = array_merge(
            $existingDateParts === false ? [] : $existingDateParts,
            $updates
        );
        $personalDateError = member_personal_date_parts_error($allowedColumns, $effectiveDateParts);
        if ($personalDateError !== null) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => $personalDateError
            ]);

            exit;
        }
    }

    $contactFields = array_filter(
        array_keys($updates),
        static fn (string $field): bool =>
            isset($allowedColumns[$field]) && get_member_contact_field_types($field) !== []
    );
    $updatedModificationDateFields = [];
    $changedContactTypes = [];

    if ($contactFields !== []) {
        $quotedPrimaryColumn = str_replace("`", "``", $primaryColumn);
        $quotedContactFields = array_map(
            static fn (string $field): string => "`" . str_replace("`", "``", $field) . "`",
            $contactFields
        );
        $contactValuesStmt = $pdo->prepare(
            "select " . implode(", ", $quotedContactFields)
            . " from MEMBER where `$quotedPrimaryColumn` = ?"
        );
        $contactValuesStmt->execute([$primaryValue]);
        $existingContactValues = $contactValuesStmt->fetch(PDO::FETCH_ASSOC);

        if ($existingContactValues !== false) {
            foreach ($contactFields as $field) {
                $oldValue = $existingContactValues[$field] ?? null;
                $newValue = $updates[$field] ?? null;
                if (
                    is_member_contact_flag_field($field) ||
                    ($oldValue === null ? "" : (string) $oldValue) !== ($newValue === null ? "" : (string) $newValue)
                ) {
                    $changedContactTypes = array_merge(
                        $changedContactTypes,
                        get_member_contact_field_types($field)
                    );
                }
            }
            $changedContactTypes = array_values(array_unique($changedContactTypes));
        }
    }

    foreach ($allowedColumns as $field => $column) {
        $quotedDateField = "`" . str_replace("`", "``", $field) . "`";
        $hasCurrentTimeUpdate = preg_match(
            "/on\\s+update\\s+current_timestamp/i",
            (string) ($column["Extra"] ?? "")
        ) === 1;

        if (is_member_creation_date($column)) {
            if ($hasCurrentTimeUpdate) {
                $setClauses[] = "$quotedDateField = $quotedDateField";
            }
            continue;
        }

        if (!is_member_modification_date($column)) {
            continue;
        }

        $dateContactTypes = get_member_modification_date_contact_types($column);
        if (
            $dateContactTypes === [] ||
            array_intersect($changedContactTypes, $dateContactTypes) !== []
        ) {
            $setClauses[] = "$quotedDateField = CURRENT_TIMESTAMP";
            $updatedModificationDateFields[] = $field;
        } elseif ($hasCurrentTimeUpdate) {
            $setClauses[] = "$quotedDateField = $quotedDateField";
        }
    }

    $quotedPrimaryColumn = str_replace("`", "``", $primaryColumn);
    $values[] = $primaryValue;
    $stmt = $pdo->prepare(
        "update MEMBER set " . implode(", ", $setClauses) . " where `$quotedPrimaryColumn` = ?"
    );
    $stmt->execute($values);

    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare("select 1 from MEMBER where `$quotedPrimaryColumn` = ?");
        $check->execute([$primaryValue]);

        if (!$check->fetchColumn()) {
            http_response_code(404);

            echo json_encode([
                "success" => false,
                "message" => "The selected member could not be found."
            ]);

            exit;
        }
    }

    $modificationDates = [];
    if ($updatedModificationDateFields !== []) {
        $quotedModificationDateFields = array_map(
            static fn (string $field): string => "`" . str_replace("`", "``", $field) . "`",
            $updatedModificationDateFields
        );
        $modificationDateStmt = $pdo->prepare(
            "SELECT " . implode(", ", $quotedModificationDateFields)
            . " FROM MEMBER WHERE $quotedPrimaryColumn = ?"
        );
        $modificationDateStmt->execute([$primaryValue]);
        $modificationDates = $modificationDateStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    echo json_encode([
        "success" => true,
        "message" => "Member details saved successfully.",
        "photo" => $photoPath,
        "modification_dates" => $modificationDates
    ]);
} catch (PDOException $e) {
    error_log("Unable to update member: " . $e->getMessage());
    http_response_code(500);
    $sqlState = (string) $e->getCode();
    $driverCode = is_array($e->errorInfo ?? null) ? ($e->errorInfo[1] ?? null) : null;

    echo json_encode([
        "success" => false,
        "message" => "SQL error while updating member (SQLSTATE {$sqlState}"
            . ($driverCode !== null ? ", database error {$driverCode}" : "")
            . "). Check the server error log for details."
    ]);
} catch (RuntimeException $e) {
    error_log("Unable to update member: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save member details."
    ]);
}
