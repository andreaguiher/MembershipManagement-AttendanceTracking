<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    header("Allow: GET");

    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are allowed."
    ]);

    exit;
}

require_once "db.php";
require_non_light_user($pdo);
require_once "church-role-data.php";

try {
    $metadata = get_church_role_metadata($pdo);
    $primaryKey = str_replace("`", "``", $metadata["primary_key"]);
    $rows = $pdo->query("SELECT * FROM CHURCH_ROLE ORDER BY `$primaryKey`")
        ->fetchAll(PDO::FETCH_ASSOC);
    $roles = array_map(
        static fn (array $role): array => [
            "id" => $role[$metadata["primary_key"]],
            "label" => get_church_role_label($role, $metadata)
        ],
        $rows
    );

    echo json_encode([
        "success" => true,
        "roles" => $roles
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException | RuntimeException $e) {
    error_log("Unable to retrieve church role options: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load church roles."
    ]);
}
