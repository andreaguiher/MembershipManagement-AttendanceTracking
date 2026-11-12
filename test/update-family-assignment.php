<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$respond = static function (int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    $respond(405, [
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
}

$data = json_decode(file_get_contents("php://input"), true);
$memberId = is_array($data) ? ($data["member_id"] ?? null) : null;
$rawFamilyName = is_array($data) ? ($data["family_name"] ?? "") : "";
if (
    (!is_string($memberId) && !is_int($memberId)) ||
    trim((string) $memberId) === "" ||
    !is_string($rawFamilyName) ||
    strlen($rawFamilyName) > 255
) {
    $respond(400, [
        "success" => false,
        "message" => "Enter a valid member and household name."
    ]);
}
$familyName = trim($rawFamilyName);

require_once "db.php";
require_non_light_user($pdo);

$quoteIdentifier = static fn (string $identifier): string =>
    "`" . str_replace("`", "``", $identifier) . "`";
$normalizeField = static fn (string $field): string =>
    strtolower((string) preg_replace("/[^a-z0-9]/i", "", $field));
$lockAcquired = false;

try {
    $columns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $primaryKey = null;
    $familyField = null;
    $familyNameField = null;
    foreach ($columns as $column) {
        $field = (string) $column["Field"];
        if ($column["Key"] === "PRI" && $primaryKey === null) {
            $primaryKey = $field;
        }
        if ($normalizeField($field) === "familyid") {
            $familyField = $field;
        } elseif ($normalizeField($field) === "familyname") {
            $familyNameField = $field;
        }
    }

    if ($primaryKey === null || $familyField === null) {
        $respond(409, [
            "success" => false,
            "message" => "Household assignment requires a primary key and FAMILY_ID column in the member table."
        ]);
    }

    if ($familyNameField === null) {
        $respond(409, [
            "success" => false,
            "message" => "Typed household names need the FAMILY_NAME column. Apply migrations/add-member-family-name.sql, then try again."
        ]);
    }

    $familyColumn = null;
    foreach ($columns as $column) {
        if ((string) $column["Field"] === $familyField) {
            $familyColumn = $column;
            break;
        }
    }
    if ($familyColumn === null) {
        throw new RuntimeException("Unable to read the family ID column definition.");
    }

    $lastNameField = null;
    foreach ($columns as $column) {
        if ($normalizeField((string) $column["Field"]) === "lastname") {
            $lastNameField = (string) $column["Field"];
            break;
        }
    }
    $selectFields = [$familyField, $familyNameField];
    if ($lastNameField !== null) {
        $selectFields[] = $lastNameField;
    }

    $pdo->beginTransaction();
    $memberQuery = $pdo->prepare(
        "SELECT " . $quoteIdentifier($familyField) . " FROM MEMBER WHERE "
        . $quoteIdentifier($primaryKey) . " = ? FOR UPDATE"
    );
    $memberQuery->execute([trim((string) $memberId)]);
    if ($memberQuery->fetch(PDO::FETCH_ASSOC) === false) {
        $pdo->rollBack();
        $respond(404, ["success" => false, "message" => "The selected member could not be found."]);
    }

    $targetFamilyId = null;
    if ($familyName !== "") {
        $loadHouseholds = static function () use ($pdo, $selectFields, $quoteIdentifier, $familyField, $familyNameField, $lastNameField): array {
            $order = $lastNameField === null ? "" : " ORDER BY " . $quoteIdentifier($lastNameField);
            $statement = $pdo->query(
                "SELECT " . implode(", ", array_map($quoteIdentifier, $selectFields))
                . " FROM MEMBER WHERE " . $quoteIdentifier($familyField) . " IS NOT NULL AND "
                . $quoteIdentifier($familyField) . " <> ''" . $order
            );
            $groups = [];
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $id = (string) $row[$familyField];
                $groups[$id] ??= ["name" => "", "surnames" => []];
                if ($groups[$id]["name"] === "" && trim((string) $row[$familyNameField]) !== "") {
                    $groups[$id]["name"] = trim((string) $row[$familyNameField]);
                }
                if ($lastNameField !== null && trim((string) $row[$lastNameField]) !== "") {
                    $groups[$id]["surnames"][trim((string) $row[$lastNameField])] = true;
                }
            }

            foreach ($groups as $id => &$group) {
                if ($group["name"] === "") {
                    $surnames = array_keys($group["surnames"]);
                    $group["name"] = count($surnames) === 1
                        ? $surnames[0] . " Household"
                        : "Household " . $id;
                }
            }
            unset($group);

            return $groups;
        };

        $groups = $loadHouseholds();
        $matches = array_keys(array_filter(
            $groups,
            static fn (array $group): bool => strcasecmp($group["name"], $familyName) === 0
        ));
        if (count($matches) > 1) {
            $pdo->rollBack();
            $respond(409, [
                "success" => false,
                "message" => "More than one household has that name. Choose a more specific name or rename one first."
            ]);
        }

        if ($matches !== []) {
            $targetFamilyId = $matches[0];
            $familyName = $groups[$targetFamilyId]["name"];
        } else {
            $lockResult = $pdo->query("SELECT GET_LOCK('membership_family_id_allocator', 10)")->fetchColumn();
            if ((int) $lockResult !== 1) {
                $pdo->rollBack();
                $respond(409, [
                    "success" => false,
                    "message" => "A new household could not be created right now. Please try again."
                ]);
            }
            $lockAcquired = true;

            $groups = $loadHouseholds();
            $matches = array_keys(array_filter(
                $groups,
                static fn (array $group): bool => strcasecmp($group["name"], $familyName) === 0
            ));
            if (count($matches) > 1) {
                $pdo->rollBack();
                $pdo->query("SELECT RELEASE_LOCK('membership_family_id_allocator')");
                $lockAcquired = false;
                $respond(409, [
                    "success" => false,
                    "message" => "More than one household has that name. Choose a more specific name or rename one first."
                ]);
            }
            if ($matches !== []) {
                $targetFamilyId = $matches[0];
                $familyName = $groups[$targetFamilyId]["name"];
            } else {
                $familyType = strtolower((string) $familyColumn["Type"]);
                if (preg_match("/^(tinyint|smallint|mediumint|int|integer|bigint)/", $familyType) === 1) {
                    $maxValue = $pdo->query(
                        "SELECT MAX(CAST(" . $quoteIdentifier($familyField) . " AS UNSIGNED)) FROM MEMBER"
                    )->fetchColumn();
                    if ($maxValue !== null && (string) $maxValue !== "" && (float) $maxValue >= PHP_INT_MAX) {
                        $pdo->rollBack();
                        $pdo->query("SELECT RELEASE_LOCK('membership_family_id_allocator')");
                        $lockAcquired = false;
                        $respond(409, ["success" => false, "message" => "No new household IDs are available."]);
                    }
                    $targetFamilyId = (string) ((int) $maxValue + 1);
                } else {
                    if (preg_match("/\\((\\d+)\\)/", $familyType, $lengthMatch) === 1 && (int) $lengthMatch[1] < 16) {
                        $pdo->rollBack();
                        $pdo->query("SELECT RELEASE_LOCK('membership_family_id_allocator')");
                        $lockAcquired = false;
                        $respond(409, [
                            "success" => false,
                            "message" => "The household ID column is too short to create a unique household."
                        ]);
                    }
                    $targetFamilyId = "FAM-" . strtoupper(bin2hex(random_bytes(6)));
                }
            }
        }
    }

    $update = $pdo->prepare(
        "UPDATE MEMBER SET " . $quoteIdentifier($familyField) . " = ?, "
        . $quoteIdentifier($familyNameField) . " = ? WHERE " . $quoteIdentifier($primaryKey) . " = ?"
    );
    $update->execute([
        $targetFamilyId,
        $familyName === "" ? null : $familyName,
        trim((string) $memberId)
    ]);
    $pdo->commit();

    if ($lockAcquired) {
        $pdo->query("SELECT RELEASE_LOCK('membership_family_id_allocator')");
        $lockAcquired = false;
    }

    $respond(200, [
        "success" => true,
        "message" => $familyName === ""
            ? "Member removed from the household."
            : "Household assignment updated successfully."
    ]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($lockAcquired) {
        $pdo->query("SELECT RELEASE_LOCK('membership_family_id_allocator')");
    }
    error_log("Unable to update family assignment: " . $exception->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to update the household assignment."
    ]);
}
