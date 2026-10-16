<?php

function get_church_role_metadata(PDO $pdo): array
{
    $columns = $pdo->query("SHOW COLUMNS FROM CHURCH_ROLE")->fetchAll(PDO::FETCH_ASSOC);
    $primaryKey = null;
    $columnNames = [];

    foreach ($columns as $column) {
        $field = (string) $column["Field"];
        $columnNames[] = $field;
        if ($column["Key"] === "PRI") {
            $primaryKey = $field;
        }
    }

    if ($primaryKey === null) {
        throw new RuntimeException("The CHURCH_ROLE table needs a primary key.");
    }

    $preferredNames = ["churchrolename", "rolename", "role", "name", "description"];
    $labelColumn = null;
    foreach ($preferredNames as $preferredName) {
        foreach ($columnNames as $columnName) {
            $normalizedName = strtolower((string) preg_replace("/[^a-z0-9]/i", "", $columnName));
            if ($normalizedName === $preferredName && $columnName !== $primaryKey) {
                $labelColumn = $columnName;
                break 2;
            }
        }
    }

    if ($labelColumn === null) {
        foreach ($columnNames as $columnName) {
            if ($columnName !== $primaryKey) {
                $labelColumn = $columnName;
                break;
            }
        }
    }

    return [
        "primary_key" => $primaryKey,
        "label_column" => $labelColumn
    ];
}

function get_church_role_label(array $role, array $metadata): string
{
    $labelColumn = $metadata["label_column"];
    $label = $labelColumn === null ? "" : trim((string) ($role[$labelColumn] ?? ""));
    return $label !== "" ? $label : "Role " . (string) ($role[$metadata["primary_key"]] ?? "");
}
