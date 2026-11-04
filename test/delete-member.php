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
$primaryKey = $data["primary_key"] ?? null;
$primaryValue = $data["primary_value"] ?? null;

if (
    !is_string($primaryKey) ||
    $primaryKey === "" ||
    (!is_string($primaryValue) && !is_int($primaryValue))
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A valid member identifier is required."
    ]);

    exit;
}

require_once "db.php";

try {
    $columns = $pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC);
    $actualPrimaryKey = null;
    $memberUserIdField = null;

    foreach ($columns as $column) {
        $fieldName = (string) $column["Field"];
        if ($column["Key"] === "PRI" && $actualPrimaryKey === null) {
            $actualPrimaryKey = $fieldName;
        }

        if (strtolower((string) preg_replace("/[^a-z0-9]/i", "", $fieldName)) === "userid") {
            $memberUserIdField = $fieldName;
        }
    }

    if ($actualPrimaryKey === null) {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "The MEMBER table needs a primary key before members can be deleted."
        ]);

        exit;
    }

    if ($actualPrimaryKey !== $primaryKey) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "The member identifier is invalid."
        ]);

        exit;
    }

    $quotedPrimaryKey = "`" . str_replace("`", "``", $actualPrimaryKey) . "`";
    $pdo->beginTransaction();

    $findMember = $pdo->prepare(
        "SELECT $quotedPrimaryKey FROM MEMBER WHERE $quotedPrimaryKey = ? FOR UPDATE"
    );
    $findMember->execute([$primaryValue]);

    if ($findMember->fetchColumn() === false) {
        $pdo->rollBack();
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "This member no longer exists."
        ]);

        exit;
    }

    if ($memberUserIdField !== null) {
        $quotedUserIdField = "`" . str_replace("`", "``", $memberUserIdField) . "`";
        $unlinkMember = $pdo->prepare(
            "UPDATE MEMBER SET $quotedUserIdField = NULL WHERE $quotedPrimaryKey = ?"
        );
        $unlinkMember->execute([$primaryValue]);
    }

    $userMemberIdField = null;
    $userMemberIdNullable = false;
    foreach ($pdo->query("SHOW COLUMNS FROM `User`")->fetchAll(PDO::FETCH_ASSOC) as $column) {
        if (strtolower((string) preg_replace("/[^a-z0-9]/i", "", $column["Field"])) === "memberid") {
            $userMemberIdField = (string) $column["Field"];
            $userMemberIdNullable = $column["Null"] === "YES";
            break;
        }
    }

    if ($userMemberIdField !== null) {
        $quotedUserMemberIdField = "`" . str_replace("`", "``", $userMemberIdField) . "`";
        $linkedUserCheck = $pdo->prepare(
            "SELECT 1 FROM `User` WHERE $quotedUserMemberIdField = ? LIMIT 1"
        );
        $linkedUserCheck->execute([$primaryValue]);

        if ($linkedUserCheck->fetchColumn() && !$userMemberIdNullable) {
            $pdo->rollBack();
            http_response_code(409);

            echo json_encode([
                "success" => false,
                "message" => "This member is linked to a user account, and the User.member_id column does not allow NULL. Make that column nullable before deleting the member."
            ]);

            exit;
        }

        if ($userMemberIdNullable) {
            $unlinkUser = $pdo->prepare(
                "UPDATE `User` SET $quotedUserMemberIdField = NULL WHERE $quotedUserMemberIdField = ?"
            );
            $unlinkUser->execute([$primaryValue]);
        }
    }

    $deleteMember = $pdo->prepare(
        "DELETE FROM MEMBER WHERE $quotedPrimaryKey = ?"
    );
    $deleteMember->execute([$primaryValue]);

    if ($deleteMember->rowCount() !== 1) {
        throw new RuntimeException("The selected member could not be deleted.");
    }

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Member deleted successfully. Any linked user account was kept."
    ]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Unable to delete member: " . $exception->getMessage());
    $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
    if ($sqlState === "23000") {
        http_response_code(409);
        $message = "This member cannot be deleted because other records still reference it.";
    } else {
        http_response_code(500);
        $message = "Unable to delete this member because of a database error.";
    }

    echo json_encode([
        "success" => false,
        "message" => $message
    ]);
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Unable to delete member: " . $exception->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to delete this member."
    ]);
}
