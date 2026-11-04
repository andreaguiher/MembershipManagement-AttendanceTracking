<?php

function is_member_auto_fill_date(array $column): bool
{
    $default = trim((string) ($column["Default"] ?? ""));
    $extra = (string) ($column["Extra"] ?? "");
    $type = (string) ($column["Type"] ?? "");
    $field = strtolower((string) preg_replace(
        "/[^a-z0-9]/i",
        "",
        (string) ($column["Field"] ?? "")
    ));
    $hasCurrentTimeDefault = preg_match(
        "/^(current_timestamp|current_date|current_time)(\\(\\d*\\))?$/i",
        $default
    ) === 1;
    $hasCurrentTimeUpdate = preg_match(
        "/on\\s+update\\s+current_timestamp/i",
        $extra
    ) === 1;
    $isDateType = preg_match("/^(date|datetime|timestamp)/i", $type) === 1;
    $isCreationDate = preg_match(
        "/^(?:(?:create|created|creation)(?:at|date|datetime|on|dt)?|(?:date|datetime|dt)(?:create|created|creation))$/",
        $field
    ) === 1;
    $isContactCreationDate = is_member_contact_creation_date($column);

    return $hasCurrentTimeDefault
        || $hasCurrentTimeUpdate
        || ($isDateType && (
            $isCreationDate ||
            $isContactCreationDate ||
            is_member_modification_date($column)
        ));
}

function is_member_contact_creation_date(array $column): bool
{
    $type = (string) ($column["Type"] ?? "");
    $field = strtolower((string) preg_replace(
        "/[^a-z0-9]/i",
        "",
        (string) ($column["Field"] ?? "")
    ));
    $isDateType = preg_match("/^(date|datetime|timestamp)/i", $type) === 1;
    $isContactField = preg_match("/(address|street|phone|email)/", $field) === 1;
    $isCreationDate = preg_match("/(create|created|creation)/", $field) === 1;

    return $isDateType && $isContactField && $isCreationDate;
}

function is_member_modification_date(array $column): bool
{
    $type = (string) ($column["Type"] ?? "");
    $field = strtolower((string) preg_replace(
        "/[^a-z0-9]/i",
        "",
        (string) ($column["Field"] ?? "")
    ));
    $isDateType = preg_match("/^(date|datetime|timestamp)/i", $type) === 1;
    $isModificationDate = preg_match(
        "/^(?:(?:last)?(?:mod|modified|modification|update|updated)(?:at|date|datetime|on|dt)?|(?:date|datetime|dt)(?:mod|modified|modification|update|updated))$/",
        $field
    ) === 1;
    $isContactModificationDate = preg_match(
        "/(address|phone|email)/",
        $field
    ) === 1 && preg_match(
        "/(mod|modified|modification|update|updated|change|changed)/",
        $field
    ) === 1;

    return $isDateType && ($isModificationDate || $isContactModificationDate);
}
