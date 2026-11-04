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
$userId = filter_var($data["user_id"] ?? null, FILTER_VALIDATE_INT);
$email = $data["email"] ?? null;
$churchRoleId = filter_var($data["church_role_id"] ?? null, FILTER_VALIDATE_INT);
$membershipAccess = $data["membership_access"] ?? null;
$financeAccess = $data["finance_access"] ?? null;
$memberId = $data["member_id"] ?? null;
$memberLinkRequested = is_array($data) && array_key_exists("member_id", $data);

if (
    $userId === false ||
    $userId === null ||
    $userId < 1 ||
    !is_string($email) ||
    $churchRoleId === false ||
    $churchRoleId === null ||
    $churchRoleId < 1 ||
    !is_bool($membershipAccess) ||
    !is_bool($financeAccess) ||
    ($memberId !== null && (!is_string($memberId) && !is_int($memberId))) ||
    $memberId === ""
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A valid email, user ID, church role, and both access selections are required."
    ]);

    exit;
}

$email = trim($email);
if (
    $email === "" ||
    strlen($email) > 254 ||
    filter_var($email, FILTER_VALIDATE_EMAIL) === false
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Enter a valid email address."
    ]);

    exit;
}

if ((int) $_SESSION["user_id"] === $userId && !$membershipAccess) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "You cannot remove Membership access from your own account. This would sign you out of the Membership program."
    ]);

    exit;
}

require_once "db.php";
require_once "church-role-data.php";

try {
    $metadata = get_church_role_metadata($pdo);
    $rolePrimaryKey = str_replace("`", "``", $metadata["primary_key"]);
    $roleCheck = $pdo->prepare("SELECT 1 FROM CHURCH_ROLE WHERE `$rolePrimaryKey` = ?");
    $roleCheck->execute([$churchRoleId]);
    if (!$roleCheck->fetchColumn()) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Select a valid church role."
        ]);

        exit;
    }

    $memberPrimaryKey = null;
    $memberUserIdField = null;
    if ($memberLinkRequested) {
        foreach ($pdo->query("SHOW COLUMNS FROM MEMBER")->fetchAll(PDO::FETCH_ASSOC) as $column) {
            $normalizedField = strtolower((string) preg_replace("/[^a-z0-9]/i", "", $column["Field"]));
            if ($column["Key"] === "PRI" && $memberPrimaryKey === null) {
                $memberPrimaryKey = (string) $column["Field"];
            }
            if ($normalizedField === "userid") {
                $memberUserIdField = (string) $column["Field"];
            }
        }

        if ($memberPrimaryKey === null || $memberUserIdField === null) {
            http_response_code(409);

            echo json_encode([
                "success" => false,
                "message" => "Member account linking is not set up yet. Apply the migrations/add-member-user-link.sql database migration."
            ]);

            exit;
        }
    }

    $pdo->beginTransaction();
    $userCheck = $pdo->prepare("SELECT 1 FROM User WHERE user_id = ? FOR UPDATE");
    $userCheck->execute([$userId]);
    if (!$userCheck->fetchColumn()) {
        $pdo->rollBack();
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "The selected user could not be found."
        ]);

        exit;
    }

    $emailCheck = $pdo->prepare(
        "SELECT 1 FROM User WHERE email = ? AND user_id <> ? LIMIT 1"
    );
    $emailCheck->execute([$email, $userId]);
    if ($emailCheck->fetchColumn()) {
        $pdo->rollBack();
        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "That email address is already in use."
        ]);

        exit;
    }

    if ($memberLinkRequested) {
        $quoteIdentifier = static fn (string $identifier): string =>
            "`" . str_replace("`", "``", $identifier) . "`";
        $quotedMemberPrimaryKey = $quoteIdentifier($memberPrimaryKey);
        $quotedMemberUserIdField = $quoteIdentifier($memberUserIdField);
        $currentMemberQuery = $pdo->prepare(
            "SELECT $quotedMemberPrimaryKey FROM MEMBER WHERE $quotedMemberUserIdField = ? FOR UPDATE"
        );
        $currentMemberQuery->execute([$userId]);
        $currentMemberId = $currentMemberQuery->fetchColumn();

        if ($memberId !== null) {
            $selectedMemberQuery = $pdo->prepare(
                "SELECT $quotedMemberUserIdField FROM MEMBER WHERE $quotedMemberPrimaryKey = ? FOR UPDATE"
            );
            $selectedMemberQuery->execute([$memberId]);
            $linkedUserId = $selectedMemberQuery->fetchColumn();
            if ($linkedUserId === false) {
                $pdo->rollBack();
                http_response_code(404);

                echo json_encode([
                    "success" => false,
                    "message" => "The selected member could not be found."
                ]);

                exit;
            }
            if ($linkedUserId !== null && (int) $linkedUserId !== $userId) {
                $pdo->rollBack();
                http_response_code(409);

                echo json_encode([
                    "success" => false,
                    "message" => "The selected member is already linked to another user account."
                ]);

                exit;
            }
        }

        if ($currentMemberId !== false && (string) $currentMemberId !== (string) ($memberId ?? "")) {
            $unlinkMember = $pdo->prepare(
                "UPDATE MEMBER SET $quotedMemberUserIdField = NULL WHERE $quotedMemberPrimaryKey = ? AND $quotedMemberUserIdField = ?"
            );
            $unlinkMember->execute([$currentMemberId, $userId]);
        }

        if ($memberId !== null && (string) $currentMemberId !== (string) $memberId) {
            $linkMember = $pdo->prepare(
                "UPDATE MEMBER SET $quotedMemberUserIdField = ? WHERE $quotedMemberPrimaryKey = ? AND ($quotedMemberUserIdField IS NULL OR $quotedMemberUserIdField = ?)"
            );
            $linkMember->execute([$userId, $memberId, $userId]);
            if ($linkMember->rowCount() !== 1) {
                $pdo->rollBack();
                http_response_code(409);

                echo json_encode([
                    "success" => false,
                    "message" => "The selected member could not be linked. Refresh the account and try again."
                ]);

                exit;
            }
        }
    }

    $stmt = $pdo->prepare(
        "UPDATE User
         SET email = ?, church_role_id = ?, membership_access = ?, finance_access = ?
         WHERE user_id = ?"
    );
    $stmt->execute([
        $email,
        $churchRoleId,
        $membershipAccess ? 1 : 0,
        $financeAccess ? 1 : 0,
        $userId
    ]);

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "User permissions updated successfully.",
        "church_role_id" => $churchRoleId,
        "membership_access" => $membershipAccess,
        "finance_access" => $financeAccess
    ]);
} catch (PDOException | RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Unable to update user permissions: " . $e->getMessage());
    $sqlState = $e instanceof PDOException
        ? (string) ($e->errorInfo[0] ?? $e->getCode())
        : "";
    if ($sqlState === "23000") {
        http_response_code(409);
        $message = "That email address is already in use.";
    } else {
        http_response_code(500);
        $message = "Unable to update user permissions.";
    }

    echo json_encode([
        "success" => false,
        "message" => $message
    ]);
}
