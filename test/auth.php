<?php

function require_authenticated_user(bool $jsonResponse = false): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (isset($_SESSION["user_id"]) && (int) $_SESSION["user_id"] > 0) {
        return;
    }

    if ($jsonResponse) {
        http_response_code(401);
        header("Content-Type: application/json; charset=utf-8");
        header("Cache-Control: no-store");
        echo json_encode([
            "success" => false,
            "message" => "Please sign in to access this page."
        ]);
    } else {
        header("Location: index.html", true, 303);
    }

    exit;
}

function get_current_church_role_name(PDO $pdo): ?string
{
    if (!isset($_SESSION["user_id"])) {
        return null;
    }

    require_once "church-role-data.php";
    $roleMetadata = get_church_role_metadata($pdo);
    if ($roleMetadata["label_column"] === null) {
        throw new RuntimeException("The CHURCH_ROLE table needs a role name column.");
    }

    $quoteIdentifier = static fn (string $identifier): string =>
        "`" . str_replace("`", "``", $identifier) . "`";
    $statement = $pdo->prepare(
        "SELECT r." . $quoteIdentifier($roleMetadata["label_column"])
        . " FROM `User` u LEFT JOIN `CHURCH_ROLE` r ON r."
        . $quoteIdentifier($roleMetadata["primary_key"])
        . " = u.`church_role_id` WHERE u.`user_id` = ?"
    );
    $statement->execute([(int) $_SESSION["user_id"]]);
    $roleName = $statement->fetchColumn();

    return is_string($roleName) ? trim($roleName) : null;
}

function is_light_user(PDO $pdo): bool
{
    return strcasecmp((string) get_current_church_role_name($pdo), "Light User") === 0;
}

function is_admin_user(PDO $pdo): bool
{
    return strcasecmp((string) get_current_church_role_name($pdo), "Admin User") === 0;
}

function is_power_user(PDO $pdo): bool
{
    return strcasecmp((string) get_current_church_role_name($pdo), "Power User") === 0;
}

function require_member_delete_access(PDO $pdo): void
{
    if (is_admin_user($pdo) || is_power_user($pdo)) {
        return;
    }

    http_response_code(403);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");
    echo json_encode([
        "success" => false,
        "message" => "Only Admin Users and Power Users can delete members."
    ]);
    exit;
}

function require_admin_user(PDO $pdo): void
{
    if (is_admin_user($pdo)) {
        return;
    }

    http_response_code(403);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");
    echo json_encode([
        "success" => false,
        "message" => "Only Admin Users can change home screen options."
    ]);
    exit;
}

function require_non_light_user(PDO $pdo): void
{
    if (!is_light_user($pdo)) {
        return;
    }

    http_response_code(403);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");
    echo json_encode([
        "success" => false,
        "message" => "Light Users can view members and services but cannot change data."
    ]);
    exit;
}

function require_full_access_user(PDO $pdo): void
{
    if (!is_light_user($pdo)) {
        return;
    }

    header("Location: main-page.php", true, 303);
    exit;
}
