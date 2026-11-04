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
require_once "member-photo.php";
require_once "member-auto-fill.php";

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
        if (
            !is_string($field) ||
            !isset($allowedColumns[$field]) ||
            (strcasecmp($field, $photoColumn) === 0 && $photoPath === null) ||
            is_member_auto_fill_date($allowedColumns[$field]) ||
            $field === $primaryColumn ||
            stripos($allowedColumns[$field]["Extra"], "generated") !== false ||
            stripos($allowedColumns[$field]["Type"], "blob") !== false ||
            stripos($allowedColumns[$field]["Type"], "binary") !== false ||
            (!is_string($value) && $value !== null && !is_int($value) && !is_float($value))
        ) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "One or more member fields are invalid."
            ]);

            exit;
        }

        $columnName = str_replace("`", "``", $field);
        $setClauses[] = "`$columnName` = ?";
        $values[] = $value;
    }

    $getContactType = static function (string $field): ?string {
        $normalizedField = strtolower((string) preg_replace("/[_\\-\\s]/", "", $field));
        if (strpos($normalizedField, "phone") !== false) {
            return strpos($normalizedField, "private") === false ? "phone" : null;
        }
        if (strpos($normalizedField, "email") !== false) {
            return "email";
        }
        if (preg_match("/address|street|city|state|zip|postal|country|apartment|unit|province|county/", $normalizedField) === 1) {
            return "address";
        }
        return null;
    };
    $contactFields = array_filter(
        array_keys($updates),
        static function (string $field) use ($allowedColumns, $getContactType): bool {
            return isset($allowedColumns[$field]) && $getContactType($field) !== null;
        }
    );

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
            $changedContactTypes = [];
            foreach ($contactFields as $field) {
                $oldValue = $existingContactValues[$field] ?? null;
                $newValue = $updates[$field] ?? null;
                if (($oldValue === null ? "" : (string) $oldValue) !== ($newValue === null ? "" : (string) $newValue)) {
                    $changedContactTypes[$getContactType($field)] = true;
                }
            }

            if ($changedContactTypes !== []) {
                foreach ($allowedColumns as $field => $column) {
                    if (is_member_modification_date($column)) {
                        $normalizedDateField = strtolower((string) preg_replace("/[^a-z0-9]/", "", $field));
                        $dateContactTypes = array_filter(
                            ["address", "phone", "email"],
                            static fn (string $contactType): bool => strpos($normalizedDateField, $contactType) !== false
                        );
                        if (
                            $dateContactTypes !== [] &&
                            array_intersect($dateContactTypes, array_keys($changedContactTypes)) === []
                        ) {
                            continue;
                        }
                        $quotedDateField = "`" . str_replace("`", "``", $field) . "`";
                        $setClauses[] = "$quotedDateField = CURRENT_TIMESTAMP";
                    }
                }
            }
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

    echo json_encode([
        "success" => true,
        "message" => "Member details saved successfully.",
        "photo" => $photoPath
    ]);
} catch (PDOException $e) {
    error_log("Unable to update member: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save member details."
    ]);
} catch (RuntimeException $e) {
    error_log("Unable to update member: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save member details."
    ]);
}
