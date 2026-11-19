<?php

function normalize_member_field_name(string $field): string
{
    return strtolower((string) preg_replace('/[_\-\s]/', '', $field));
}

function is_member_name_field(string $field): bool
{
    return in_array(normalize_member_field_name($field), [
        "prefix",
        "nameprefix",
        "firstname",
        "first",
        "givenname",
        "nickname",
        "middlename",
        "maidenname",
        "lastname",
        "last",
        "surname",
        "familyname",
        "suffix",
        "namesuffix",
        "name",
        "fullname",
        "membername"
    ], true);
}

function is_valid_member_name_length(string $value): bool
{
    $characterCount = preg_match_all('/./us', $value);

    return $characterCount !== false && $characterCount <= 50;
}

function get_member_name_identity_fields(array $columns): ?array
{
    $aliases = [
        "first" => ["firstname", "givenname", "first"],
        "last" => ["lastname", "surname", "familyname", "last"]
    ];
    $fields = [];

    foreach ($aliases as $part => $candidates) {
        foreach ($candidates as $candidate) {
            foreach ($columns as $field => $column) {
                if (normalize_member_field_name((string) $field) === $candidate) {
                    $fields[$part] = (string) $field;
                    break 2;
                }
            }
        }
    }

    return count($fields) === count($aliases) ? $fields : null;
}

function member_name_already_exists(
    PDO $pdo,
    array $columns,
    string $firstName,
    string $lastName,
    ?string $excludePrimaryKey = null,
    string|int|null $excludePrimaryValue = null
): bool {
    $identityFields = get_member_name_identity_fields($columns);
    if ($identityFields === null) {
        return false;
    }

    $quoteIdentifier = static fn (string $field): string =>
        "`" . str_replace("`", "``", $field) . "`";
    $where = "LOWER(TRIM(" . $quoteIdentifier($identityFields["first"]) . ")) = LOWER(TRIM(?))"
        . " AND LOWER(TRIM(" . $quoteIdentifier($identityFields["last"]) . ")) = LOWER(TRIM(?))";
    $values = [$firstName, $lastName];

    if ($excludePrimaryKey !== null) {
        $where .= " AND " . $quoteIdentifier($excludePrimaryKey) . " <> ?";
        $values[] = $excludePrimaryValue;
    }

    $statement = $pdo->prepare("SELECT 1 FROM MEMBER WHERE $where LIMIT 1");
    $statement->execute($values);

    return $statement->fetchColumn() !== false;
}

function is_required_member_field(string $field): bool
{
    $normalizedField = normalize_member_field_name($field);
    if (in_array($normalizedField, [
        "firstname",
        "first",
        "givenname",
        "lastname",
        "last",
        "surname"
    ], true)) {
        return true;
    }

    if (
        str_contains($normalizedField, "private") ||
        in_array($normalizedField, ["emailcp", "cellphonecp", "homephonecp"], true)
    ) {
        return false;
    }

    return strpos($normalizedField, "email") !== false
        || strpos($normalizedField, "cellphone") !== false;
}

function is_member_membership_date_field(string $field): bool
{
    return in_array(normalize_member_field_name($field), [
        "membershipstartdate",
        "membershipdate",
        "datejoined",
        "joindate"
    ], true);
}

function is_member_birth_date_field(string $field): bool
{
    return in_array(normalize_member_field_name($field), [
        "dateofbirth",
        "birthdate",
        "birthday",
        "dob"
    ], true);
}

function is_member_marriage_date_field(string $field): bool
{
    return in_array(normalize_member_field_name($field), [
        "dateofmarriage",
        "datemarriage",
        "marriagedate",
        "dateofwedding",
        "weddingdate"
    ], true);
}

function is_member_death_date_field(string $field): bool
{
    return in_array(normalize_member_field_name($field), [
        "dateofdeath",
        "deathdate",
        "dateofpassing",
        "passingdate",
        "datepassedaway"
    ], true);
}

function is_member_status_field(string $field): bool
{
    return in_array(normalize_member_field_name($field), ["status", "memberstatus"], true);
}

function member_inactive_status_value(array $column): string
{
    $type = (string) ($column["Type"] ?? "");
    if (
        preg_match("/^enum\\(/i", $type) === 1 &&
        preg_match_all("/'((?:\\\\\\\\.|[^'])*)'/", $type, $matches)
    ) {
        foreach ($matches[1] as $value) {
            $enumValue = stripcslashes($value);
            if (strtolower($enumValue) === "inactive") {
                return $enumValue;
            }
        }
    }

    return "Inactive";
}

function has_member_death_date($value): bool
{
    if (!is_string($value) && !is_int($value)) {
        return false;
    }

    $date = trim((string) $value);
    return $date !== "" && substr($date, 0, 10) !== "0000-00-00";
}

function is_member_marriage_date_part_field(string $field): bool
{
    return preg_match(
        '/(?:marriage|married|wedding).*(?:day|month|year)|(?:day|month|year).*(?:marriage|married|wedding)/',
        normalize_member_field_name($field)
    ) === 1;
}

function is_optional_member_date_year_field(string $field): bool
{
    $normalizedField = normalize_member_field_name($field);
    return strpos($normalizedField, "year") !== false
        && preg_match('/birth|born|dob|marriage|married|wedding/', $normalizedField) === 1;
}

function is_member_calendar_date_field(string $field): bool
{
    return is_member_birth_date_field($field)
        || is_member_death_date_field($field)
        || is_member_marriage_date_field($field)
        || in_array(normalize_member_field_name($field), [
            "membershipstartdate",
            "membershipdate",
            "datejoined",
            "joindate"
        ], true);
}

function is_valid_member_birth_date(string $value): bool
{
    return is_valid_member_date_not_after_today($value);
}

function is_valid_member_date_not_after_today(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat("!Y-m-d", $value);
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && ($errors === false || ($errors["warning_count"] === 0 && $errors["error_count"] === 0))
        && $date->format("Y-m-d") === $value
        && $value <= (new DateTimeImmutable("today"))->format("Y-m-d");
}

function is_valid_member_calendar_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat("!Y-m-d", $value);
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && ($errors === false || ($errors["warning_count"] === 0 && $errors["error_count"] === 0))
        && $date->format("Y-m-d") === $value;
}
