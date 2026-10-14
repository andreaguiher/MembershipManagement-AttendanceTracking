<?php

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

if (isset($_SERVER["CONTENT_TYPE"]) && stripos($_SERVER["CONTENT_TYPE"], "multipart/form-data") !== false) {
    $submittedFields = $_POST;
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
require_once "member-photo.php";

try {
    $photoColumn = getMemberPhotoColumnName($pdo);
    $columns = $pdo->query("show columns from MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $insertableColumns = [];

    foreach ($columns as $column) {
        $fieldName = (string) $column["Field"];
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

    foreach ($insertableColumns as $field => $column) {
        if (strcasecmp($field, "status") !== 0) {
            continue;
        }

        if (preg_match("/^enum\\(/i", $column["Type"])) {
            preg_match_all("/'((?:\\\\\\\\.|[^'])*)'/", $column["Type"], $enumMatches);
            $activeValue = null;
            foreach ($enumMatches[1] as $enumValue) {
                $enumValue = stripcslashes($enumValue);
                if (strcasecmp($enumValue, "Active") === 0) {
                    $activeValue = $enumValue;
                    break;
                }
            }

            if ($activeValue === null) {
                http_response_code(500);

                echo json_encode([
                    "success" => false,
                    "message" => "The MEMBER status column does not allow Active status."
                ]);

                exit;
            }

            $submittedFields[$field] = $activeValue;
        } else {
            $submittedFields[$field] = "Active";
        }
    }

    foreach ($submittedFields as $field => $value) {
        if (
            !is_string($field) ||
            strcasecmp($field, $photoColumn) === 0 ||
            !isset($insertableColumns[$field])
        ) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "One or more member fields are invalid."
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
        $isCreatedAt = preg_match("/^created_?at$/i", $field) === 1
            && preg_match("/^(date|datetime|timestamp)/i", $column["Type"]) === 1;
        $hasCurrentTimeDefault = preg_match(
            "/^(current_timestamp|current_date|current_time)(\\(\\d*\\))?$/i",
            trim((string) $column["Default"])
        ) === 1;
        $required = $column["Null"] !== "YES"
            && $column["Default"] === null
            && stripos($column["Extra"], "auto_increment") === false
            && stripos($column["Extra"], "generated") === false;
        $value = $submittedFields[$field] ?? null;
        $wasSubmitted = array_key_exists($field, $submittedFields);

        if (!$wasSubmitted && $column["Default"] === null && $isCreatedAt) {
            $insertFields[] = "`" . str_replace("`", "``", $field) . "`";
            $placeholders[] = "CURRENT_TIMESTAMP";
            continue;
        }

        if ($hasCurrentTimeDefault && (!$wasSubmitted || $value === "")) {
            continue;
        }

        if (!$required && $column["Default"] !== null && (!$wasSubmitted || $value === "")) {
            continue;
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

        if ($value === null) {
            if ($column["Null"] !== "YES") {
                continue;
            }
        } elseif (!is_string($value) && !is_int($value) && !is_float($value)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "One or more member fields are invalid."
            ]);

            exit;
        }

        if (is_string($value) && $value !== "") {
            if (preg_match("/^(date|datetime|timestamp|time)/i", $column["Type"])) {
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
        "message" => "Unable to create the member."
    ]);
} catch (RuntimeException $e) {
    error_log("Unable to create member: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to create the member."
    ]);
}
