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
$submittedFields = $data["fields"] ?? null;
$allowDuplicate = false;

if (isset($_SERVER["CONTENT_TYPE"]) && stripos($_SERVER["CONTENT_TYPE"], "multipart/form-data") !== false) {
    $submittedFields = $_POST;
    $allowDuplicate = ($_POST["allow_duplicate"] ?? null) === "1";
    unset($submittedFields["allow_duplicate"]);
}

if (!is_array($submittedFields)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Member fields are required."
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
    $insertableColumns = [];
    $primaryKey = null;

    foreach ($columns as $column) {
        $fieldName = (string) $column["Field"];
        if ($column["Key"] === "PRI" && $primaryKey === null) {
            $primaryKey = $fieldName;
        }
        if (preg_match('/^(user|family|family[_-]?role)[_-]?id$/i', $fieldName) === 1) {
            continue;
        }

        $isAutoIncrement = stripos($column["Extra"], "auto_increment") !== false;
        $isGenerated = stripos($column["Extra"], "generated") !== false;
        $isBinary = stripos($column["Type"], "blob") !== false
            || stripos($column["Type"], "binary") !== false;

        if (!$isAutoIncrement && !$isGenerated && !$isBinary) {
            $insertableColumns[$fieldName] = $column;
        }
    }

    foreach ($insertableColumns as $field => $_column) {
        if (is_member_creation_user_field($field)) {
            $submittedFields[$field] = get_authenticated_username($pdo);
        }
    }

    $invalidFields = [];
    foreach ($submittedFields as $field => $value) {
        if (
            !is_string($field) ||
            strcasecmp($field, $photoColumn) === 0 ||
            !isset($insertableColumns[$field]) ||
            is_member_auto_fill_date($insertableColumns[$field])
        ) {
            $invalidFields[] = is_string($field)
                ? format_member_field_label($field)
                : "field at position " . (count($invalidFields) + 1);
        }
    }
    if ($invalidFields !== []) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "These member fields are not accepted: " . implode(", ", $invalidFields) . "."
        ]);

        exit;
    }

    $deathDateField = null;
    $statusField = null;
    foreach ($insertableColumns as $field => $column) {
        if ($deathDateField === null && is_member_death_date_field($field)) {
            $deathDateField = $field;
        }
        if ($statusField === null && is_member_status_field($field)) {
            $statusField = $field;
        }
    }
    if (
        $deathDateField !== null &&
        $statusField !== null &&
        has_member_death_date($submittedFields[$deathDateField] ?? null)
    ) {
        $submittedFields[$statusField] = member_inactive_status_value($insertableColumns[$statusField]);
    }

    $missingFields = [];
    foreach ($insertableColumns as $field => $column) {
        $value = $submittedFields[$field] ?? null;
        $wasSubmitted = array_key_exists($field, $submittedFields);
        $isAutoFill = is_member_auto_fill_date($column);
        if (
            is_required_member_column($field, $column) &&
            !(!$wasSubmitted && $column["Default"] === null && $isAutoFill) &&
            (!$wasSubmitted || $value === null || (is_string($value) && trim($value) === ""))
        ) {
            $missingFields[] = format_member_field_label($field);
        }
    }
    if ($missingFields !== []) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "code" => "missing_required_fields",
            "fields" => $missingFields,
            "message" => "Complete these required member fields: " . implode(", ", $missingFields) . "."
        ]);

        exit;
    }

    $nameIdentityFields = get_member_name_identity_fields($insertableColumns);
    if ($nameIdentityFields !== null) {
        $firstName = trim((string) ($submittedFields[$nameIdentityFields["first"]] ?? ""));
        $lastName = trim((string) ($submittedFields[$nameIdentityFields["last"]] ?? ""));
        $duplicateExists = $firstName !== "" &&
            $lastName !== "" &&
            member_name_already_exists($pdo, $insertableColumns, $firstName, $lastName);
        if ($duplicateExists && !$allowDuplicate) {
            $duplicateMemberId = find_member_id_with_name(
                $pdo,
                $insertableColumns,
                $firstName,
                $lastName,
                $primaryKey
            );
            http_response_code(409);

            echo json_encode([
                "success" => false,
                "code" => "duplicate_member",
                "message" => "A member with this first and last name already exists.",
                "member_id" => $duplicateMemberId
            ]);

            exit;
        }
    }

    $insertFields = [];
    $placeholders = [];
    $values = [];

    $photoUpload = $_FILES["photo"] ?? null;
    if (is_array($photoUpload) && ($photoUpload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $submittedFields[$photoColumn] = saveMemberPhotoUpload($photoUpload);
        } catch (InvalidArgumentException $exception) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => $exception->getMessage()
            ]);

            exit;
        }
    }

    foreach ($insertableColumns as $field => $column) {
        $isAutoFill = is_member_auto_fill_date($column);
        $hasCurrentTimeDefault = preg_match(
            "/^(current_timestamp|current_date|current_time)(\\(\\d*\\))?$/i",
            trim((string) $column["Default"])
        ) === 1;
        $required = is_required_member_column($field, $column);
        if (normalize_member_field_name($field) === "familyname") {
            $required = false;
            if (
                $column["Null"] !== "YES" &&
                $column["Default"] === null &&
                (!array_key_exists($field, $submittedFields) ||
                    $submittedFields[$field] === null ||
                    (is_string($submittedFields[$field]) && trim($submittedFields[$field]) === ""))
            ) {
                http_response_code(409);

                echo json_encode([
                    "success" => false,
                    "message" => "The family name column must allow NULL or have a database default while Family Name is hidden from the form."
                ]);

                exit;
            }
        }
        $value = $submittedFields[$field] ?? null;
        $wasSubmitted = array_key_exists($field, $submittedFields);

        if (
            is_member_phone_field($field) &&
            is_string($value) &&
            preg_match_all('/\d/', $value) === 0
        ) {
            $value = null;
        }

        if (
            is_member_phone_field($field) &&
            ($value === null || (is_string($value) && trim($value) === ""))
        ) {
            if ($column["Null"] !== "YES") {
                http_response_code(409);

                echo json_encode([
                    "success" => false,
                    "message" => format_member_field_label($field) . " must allow NULL when no phone number is provided."
                ]);

                exit;
            }
            $value = null;
        }

        if (!$wasSubmitted && $column["Default"] === null && $isAutoFill) {
            $insertFields[] = "`" . str_replace("`", "``", $field) . "`";
            $placeholders[] = "CURRENT_TIMESTAMP";
            continue;
        }

        if (
            $hasCurrentTimeDefault &&
            !is_member_optional_personal_date_year_field($field) &&
            (!$wasSubmitted || $value === "") &&
            !$required
        ) {
            continue;
        }

        if (
            is_member_optional_personal_date_year_field($field) &&
            ($value === null || (is_string($value) && trim($value) === ""))
        ) {
            $value = $column["Null"] === "YES" ? null : "0";
        }

        if (
            !is_member_optional_personal_date_year_field($field) &&
            is_member_optional_personal_date_field($field) &&
            (!$wasSubmitted || $value === null || (is_string($value) && trim($value) === ""))
        ) {
            if ($column["Null"] === "YES") {
                $value = null;
            } else {
                http_response_code(409);

                echo json_encode([
                    "success" => false,
                    "message" => "The " . strtolower(str_replace("_", " ", $field)) . " column must allow NULL to leave this date blank."
                ]);

                exit;
            }
        }

        if (
            !$required &&
            !is_member_optional_personal_date_year_field($field) &&
            $column["Default"] !== null &&
            (!$wasSubmitted || $value === "")
        ) {
            continue;
        }

        if (
            is_member_membership_date_field($field) &&
            $column["Null"] !== "YES" &&
            $column["Default"] === null &&
            (!$wasSubmitted || $value === null || (is_string($value) && trim($value) === ""))
        ) {
            http_response_code(409);

            echo json_encode([
                "success" => false,
                "message" => "The " . strtolower(str_replace("_", " ", $field)) . " column must allow NULL or have a database default to be optional."
            ]);

            exit;
        }

        if ($value === "" && $column["Null"] === "YES") {
            $value = null;
        }

        if ($required && ($value === null || (is_string($value) && trim($value) === ""))) {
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

        if ($value === null) {
            if ($column["Null"] !== "YES") {
                continue;
            }
        } elseif (
            !is_string($value) &&
            (is_member_calendar_date_field($field) || (!is_int($value) && !is_float($value)))
        ) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "The " . format_member_field_label($field) . " field has an unsupported value."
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

        if (is_string($value) && $value !== "") {
            if (is_member_calendar_date_field($field)) {
                if (!is_valid_member_calendar_date($value)) {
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
                if (preg_match("/^(datetime|timestamp)/i", $column["Type"])) {
                    $value .= " 00:00:00";
                }
            } elseif (preg_match("/^(date|datetime|timestamp|time)/i", $column["Type"])) {
                $isDateTime = preg_match("/^(datetime|timestamp)/i", $column["Type"]) === 1;
                $format = $isDateTime
                    ? "Y-m-d\\TH:i"
                    : (preg_match("/^time/i", $column["Type"]) ? "H:i" : "Y-m-d");
                $parsed = DateTimeImmutable::createFromFormat("!" . $format, $value);

                if (!$parsed || $parsed->format($format) !== $value) {
                    http_response_code(400);

                    echo json_encode([
                        "success" => false,
                        "message" => "Enter a valid value for " . strtolower(str_replace("_", " ", $field)) . "."
                    ]);

                    exit;
                }
                if ($isDateTime) {
                    $value = $parsed->format("Y-m-d H:i:s");
                }
            }

            if (preg_match("/^(enum|set)\\(/i", $column["Type"], $typeMatch)) {
                preg_match_all("/'((?:\\\\\\\\.|[^'])*)'/", $column["Type"], $enumMatches);
                $allowedValues = array_map(
                    static fn (string $enumValue): string => stripcslashes($enumValue),
                    $enumMatches[1]
                );
                $submittedValues = $typeMatch[1] === "set" ? explode(",", $value) : [$value];

                foreach ($submittedValues as $submittedValue) {
                    if (!in_array($submittedValue, $allowedValues, true)) {
                        http_response_code(400);

                        echo json_encode([
                            "success" => false,
                            "message" => "Select a valid value for " . strtolower(str_replace("_", " ", $field)) . "."
                        ]);

                        exit;
                    }
                }
            }
        }

        $insertFields[] = "`" . str_replace("`", "``", $field) . "`";
        $placeholders[] = "?";
        $values[] = $value;
    }

    $personalDateError = member_personal_date_parts_error($insertableColumns, $submittedFields);
    if ($personalDateError !== null) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => $personalDateError
        ]);

        exit;
    }

    if ($insertFields === []) {
        $pdo->exec("insert into MEMBER () values ()");
    } else {
        $stmt = $pdo->prepare(
            "insert into MEMBER (" . implode(", ", $insertFields) . ") values (" . implode(", ", $placeholders) . ")"
        );
        $stmt->execute($values);
    }

    echo json_encode([
        "success" => true,
        "message" => "Member created successfully.",
        "photo" => $submittedFields[$photoColumn] ?? null
    ]);
} catch (PDOException $e) {
    error_log("Unable to create member: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database error while creating member: " . $e->getMessage()
    ]);
} catch (RuntimeException $e) {
    error_log("Unable to create member: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to create the member."
    ]);
}
