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

try {
    $columns = $pdo->query("SHOW COLUMNS FROM CHURCH_ROLE")->fetchAll(PDO::FETCH_ASSOC);
    if ($columns === []) {
        throw new RuntimeException("The CHURCH_ROLE table has no columns.");
    }

    $columnNames = array_map(
        static fn (array $column): string => (string) $column["Field"],
        $columns
    );
    $visibleColumnNames = array_values(array_filter(
        $columnNames,
        static fn (string $column): bool =>
            strtolower((string) preg_replace("/[^a-z0-9]/i", "", $column)) !== "churchroleid"
    ));
    $primaryKey = null;
    foreach ($columns as $column) {
        if ($column["Key"] === "PRI") {
            $primaryKey = (string) $column["Field"];
            break;
        }
    }

    $orderBy = $primaryKey === null
        ? ""
        : " ORDER BY `" . str_replace("`", "``", $primaryKey) . "`";
    $rows = $pdo->query(
        "SELECT * FROM CHURCH_ROLE" . $orderBy
    )->fetchAll(PDO::FETCH_ASSOC);
    $rows = array_map(
        static fn (array $row): array => array_intersect_key($row, array_flip($visibleColumnNames)),
        $rows
    );

    echo json_encode([
        "success" => true,
        "columns" => $visibleColumnNames,
        "rows" => $rows
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException | RuntimeException $e) {
    error_log("Unable to retrieve church roles: " . $e->getMessage());
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load church roles."
    ]);
}
