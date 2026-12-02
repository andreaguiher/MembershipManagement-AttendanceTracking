<?php

function is_member_creation_user_field(string $field): bool
{
    return normalize_member_field_name($field) === "creationuser";
}

function get_authenticated_username(PDO $pdo): string
{
    $userId = (int) ($_SESSION["user_id"] ?? 0);
    if ($userId < 1) {
        throw new RuntimeException("The signed-in user could not be identified.");
    }

    $statement = $pdo->prepare("SELECT `username` FROM `User` WHERE `user_id` = ? LIMIT 1");
    $statement->execute([$userId]);
    $username = $statement->fetchColumn();

    if (!is_string($username) || trim($username) === "") {
        throw new RuntimeException("The signed-in user's username could not be found.");
    }

    return trim($username);
}
