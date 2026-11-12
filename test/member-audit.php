<?php

function is_member_creation_user_field(string $field): bool
{
    return normalize_member_field_name($field) === "creationuser";
}

function get_authenticated_user_full_name(PDO $pdo): string
{
    $userId = (int) ($_SESSION["user_id"] ?? 0);
    if ($userId < 1) {
        throw new RuntimeException("The signed-in user could not be identified.");
    }

    $quoteIdentifier = static fn (string $identifier): string =>
        "`" . str_replace("`", "``", $identifier) . "`";
    $findFields = static function (array $columns, array $aliases): array {
        $fields = [];
        foreach ($aliases as $part => $candidates) {
            foreach ($candidates as $candidate) {
                foreach ($columns as $column) {
                    if (normalize_member_field_name((string) $column["Field"]) === $candidate) {
                        $fields[$part] = (string) $column["Field"];
                        break 2;
                    }
                }
            }
        }
        return $fields;
    };
    $nameAliases = [
        "first" => ["firstname", "givenname", "first"],
        "last" => ["lastname", "surname", "familyname", "last"]
    ];

    $userColumns = $pdo->query("SHOW COLUMNS FROM `User`")->fetchAll(PDO::FETCH_ASSOC);
    $userNameFields = $findFields($userColumns, $nameAliases);
    if (count($userNameFields) === count($nameAliases)) {
        $statement = $pdo->prepare(
            "SELECT " . $quoteIdentifier($userNameFields["first"]) . ", "
            . $quoteIdentifier($userNameFields["last"])
            . " FROM `User` WHERE `user_id` = ? LIMIT 1"
        );
        $statement->execute([$userId]);
        $userName = $statement->fetch(PDO::FETCH_NUM);
        if ($userName !== false) {
            $firstName = trim((string) $userName[0]);
            $lastName = trim((string) $userName[1]);
            if ($firstName !== "" && $lastName !== "") {
                return $firstName . " " . $lastName;
            }
        }
    }

    $memberColumns = $pdo->query("SHOW COLUMNS FROM `MEMBER`")->fetchAll(PDO::FETCH_ASSOC);
    $memberFields = $findFields($memberColumns, [
        "user" => ["userid"],
        ...$nameAliases
    ]);
    if (count($memberFields) === 3) {
        $statement = $pdo->prepare(
            "SELECT " . $quoteIdentifier($memberFields["first"]) . ", "
            . $quoteIdentifier($memberFields["last"])
            . " FROM `MEMBER` WHERE " . $quoteIdentifier($memberFields["user"]) . " = ? LIMIT 1"
        );
        $statement->execute([$userId]);
        $memberName = $statement->fetch(PDO::FETCH_NUM);
        if ($memberName !== false) {
            $firstName = trim((string) $memberName[0]);
            $lastName = trim((string) $memberName[1]);
            if ($firstName !== "" && $lastName !== "") {
                return $firstName . " " . $lastName;
            }
        }
    }

    throw new RuntimeException("The signed-in user's first and last name could not be found.");
}
