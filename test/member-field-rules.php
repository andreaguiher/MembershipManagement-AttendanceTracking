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

function is_required_member_field(string $field): bool
{
    return in_array(normalize_member_field_name($field), [
        "firstname",
        "first",
        "givenname",
        "lastname",
        "last",
        "surname",
        "familyname",
        "dateofbirth",
        "birthdate",
        "birthday",
        "dob",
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

function is_member_marriage_date_part_field(string $field): bool
{
    return preg_match(
        '/(?:marriage|married|wedding).*(?:day|month|year)|(?:day|month|year).*(?:marriage|married|wedding)/',
        normalize_member_field_name($field)
    ) === 1;
}

function is_member_calendar_date_field(string $field): bool
{
    return is_member_birth_date_field($field)
        || in_array(normalize_member_field_name($field), [
            "dateofmarriage",
            "datemarriage",
            "marriagedate",
            "membershipstartdate",
            "membershipdate",
            "datejoined",
            "joindate"
        ], true);
}

function is_valid_member_birth_date(string $value): bool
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
