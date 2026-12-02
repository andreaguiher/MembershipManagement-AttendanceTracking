<?php

function is_member_auto_fill_date(array $column): bool
{
    $default = trim((string) ($column["Default"] ?? ""));
    $extra = (string) ($column["Extra"] ?? "");
    $hasCurrentTimeDefault = preg_match(
        "/^(current_timestamp|current_date|current_time)(\\(\\d*\\))?$/i",
        $default
    ) === 1;
    $hasCurrentTimeUpdate = preg_match(
        "/on\\s+update\\s+current_timestamp/i",
        $extra
    ) === 1;
    return $hasCurrentTimeDefault
        || $hasCurrentTimeUpdate
        || is_member_creation_date($column)
        || is_member_modification_date($column);
}

function is_member_creation_date(array $column): bool
{
    $type = (string) ($column["Type"] ?? "");
    $field = strtolower((string) preg_replace(
        "/[^a-z0-9]/i",
        "",
        (string) ($column["Field"] ?? "")
    ));
    $isDateType = preg_match("/^(date|datetime|timestamp)/i", $type) === 1;
    $isCreationDate = preg_match("/create|created|creation/", $field) === 1;

    return $isDateType && $isCreationDate;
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
    $hasContactField = preg_match("/email|phone|mobile|telephone|address/", $field) === 1;
    $hasContactModificationDate = $hasContactField
        && preg_match("/mod|modified|modification|update|updated/", $field) === 1;
    $hasCurrentTimeUpdate = preg_match(
        "/on\\s+update\\s+current_timestamp/i",
        (string) ($column["Extra"] ?? "")
    ) === 1;

    return $isDateType && !is_member_creation_date($column) && (
        $isModificationDate ||
        $hasContactModificationDate ||
        $hasCurrentTimeUpdate
    );
}

function get_member_contact_field_types(string $field): array
{
    $normalizedField = strtolower((string) preg_replace("/[^a-z0-9]/i", "", $field));
    if (in_array($normalizedField, ["emailcp", "cellphonecp", "homephonecp"], true)) {
        $normalizedField = substr($normalizedField, 0, -2);
    }
    $normalizedField = preg_replace(
        "/private(?:flag)?|^flag/",
        "",
        $normalizedField
    );
    $types = [];

    $isEmailField = strpos($normalizedField, "email") !== false
        || (strpos($normalizedField, "mail") !== false && strpos($normalizedField, "address") === false);
    if ($isEmailField) {
        $types[] = "email";
    }
    if (!$isEmailField && strpos($normalizedField, "address") !== false) {
        $types[] = "address";
    }
    $isPhoneField = strpos($normalizedField, "phone") !== false
        || strpos($normalizedField, "mobile") !== false
        || strpos($normalizedField, "telephone") !== false;
    if ($isPhoneField) {
        $types[] = "phone";
        if (strpos($normalizedField, "home") !== false) {
            $types[] = "homephone";
        } elseif (
            strpos($normalizedField, "cell") !== false ||
            strpos($normalizedField, "mobile") !== false
        ) {
            $types[] = "cellphone";
        }
    }

    return $types;
}

function is_member_contact_flag_field(string $field): bool
{
    $normalizedField = strtolower((string) preg_replace("/[^a-z0-9]/i", "", $field));

    return strpos($normalizedField, "private") !== false
        || in_array($normalizedField, ["emailcp", "cellphonecp", "homephonecp"], true);
}

function get_member_modification_date_contact_types(array $column): array
{
    $field = (string) ($column["Field"] ?? "");
    $contactTypes = get_member_contact_field_types($field);
    if ($contactTypes === [] || !is_member_modification_date($column)) {
        return [];
    }

    if (in_array("homephone", $contactTypes, true)) {
        return ["homephone"];
    }
    if (in_array("cellphone", $contactTypes, true)) {
        return ["cellphone"];
    }

    return $contactTypes;
}
