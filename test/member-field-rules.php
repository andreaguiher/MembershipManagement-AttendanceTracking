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

function find_member_id_with_name(
    PDO $pdo,
    array $columns,
    string $firstName,
    string $lastName,
    ?string $primaryKey
): string|int|null {
    $identityFields = get_member_name_identity_fields($columns);
    if ($identityFields === null || $primaryKey === null) {
        return null;
    }

    $quoteIdentifier = static fn (string $field): string =>
        "`" . str_replace("`", "``", $field) . "`";
    $statement = $pdo->prepare(
        "SELECT " . $quoteIdentifier($primaryKey)
        . " FROM MEMBER WHERE LOWER(TRIM(" . $quoteIdentifier($identityFields["first"])
        . ")) = LOWER(TRIM(?)) AND LOWER(TRIM(" . $quoteIdentifier($identityFields["last"])
        . ")) = LOWER(TRIM(?)) LIMIT 1"
    );
    $statement->execute([$firstName, $lastName]);
    $memberId = $statement->fetchColumn();

    if ($memberId === false || $memberId === null) {
        return null;
    }

    return is_int($memberId) ? $memberId : (string) $memberId;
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

    return strpos($normalizedField, "email") !== false;
}

function is_member_cell_phone_field(string $field): bool
{
    $normalizedField = normalize_member_field_name($field);

    return str_contains($normalizedField, "cellphone")
        && !str_contains($normalizedField, "private")
        && !in_array($normalizedField, ["emailcp", "cellphonecp", "homephonecp"], true);
}

function is_member_phone_field(string $field): bool
{
    $normalizedField = normalize_member_field_name($field);

    return !str_contains($normalizedField, "private")
        && !in_array($normalizedField, ["emailcp", "cellphonecp", "homephonecp"], true)
        && preg_match('/phone|mobile|telephone/', $normalizedField) === 1;
}

function is_valid_member_phone_number(string $value): bool
{
    return preg_match_all('/\d/', $value) >= 10;
}

function is_required_member_column(string $field, array $column): bool
{
    $required = ($column["Null"] ?? "YES") !== "YES"
        && ($column["Default"] ?? null) === null
        && stripos((string) ($column["Extra"] ?? ""), "auto_increment") === false
        && stripos((string) ($column["Extra"] ?? ""), "generated") === false;

    if (
        normalize_member_field_name($field) === "familyname" ||
        is_member_optional_personal_date_field($field) ||
        is_member_membership_date_field($field) ||
        is_member_phone_field($field)
    ) {
        $required = false;
    }

    return $required || is_required_member_field($field);
}

function format_member_field_label(string $field): string
{
    $label = preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $field);
    $label = str_replace(["_", "-"], " ", (string) $label);

    return ucwords(strtolower(trim((string) preg_replace('/\s+/', " ", $label))));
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

function is_member_optional_personal_date_part_field(string $field): bool
{
    $normalizedField = normalize_member_field_name($field);

    return preg_match('/(?:birth|born|dob|marriage|married|wedding)/', $normalizedField) === 1
        && preg_match('/(?:month|day|year)/', $normalizedField) === 1;
}

function is_member_optional_personal_date_year_field(string $field): bool
{
    $normalizedField = normalize_member_field_name($field);

    return preg_match('/(?:birth|born|dob|marriage|married|wedding)/', $normalizedField) === 1
        && str_contains($normalizedField, "year");
}

function is_member_optional_personal_date_field(string $field): bool
{
    return is_member_birth_date_field($field)
        || is_member_marriage_date_field($field)
        || is_member_optional_personal_date_part_field($field);
}

function get_member_personal_date_part_fields(array $columns): array
{
    $parts = ["birthday" => [], "marriage" => []];
    foreach ($columns as $field => $_column) {
        $normalizedField = normalize_member_field_name((string) $field);
        $kind = preg_match('/birth|born|dob/', $normalizedField) === 1
            ? "birthday"
            : (preg_match('/marriage|married|wedding/', $normalizedField) === 1 ? "marriage" : null);
        if ($kind === null) {
            continue;
        }

        $isBirthdayName = $kind === "birthday" && str_contains($normalizedField, "birthday");
        $nameWithoutContext = preg_replace(
            $kind === "birthday" ? '/birthday|birth|born|dob/' : '/marriage|married|wedding/',
            "",
            $normalizedField
        );
        $part = str_contains((string) $nameWithoutContext, "month")
            ? "month"
            : (str_contains((string) $nameWithoutContext, "year")
                ? "year"
                : (($isBirthdayName || preg_match('/(?:^|of|date)day/', (string) $nameWithoutContext) === 1)
                    ? "day"
                    : null));
        if ($part !== null && !isset($parts[$kind][$part])) {
            $parts[$kind][$part] = (string) $field;
        }
    }

    return $parts;
}

function member_personal_date_parts_error(array $columns, array $values): ?string
{
    foreach (get_member_personal_date_part_fields($columns) as $kind => $parts) {
        if (!isset($parts["month"], $parts["day"])) {
            continue;
        }

        $month = trim((string) ($values[$parts["month"]] ?? ""));
        $day = trim((string) ($values[$parts["day"]] ?? ""));
        $year = isset($parts["year"]) ? trim((string) ($values[$parts["year"]] ?? "")) : "";
        $hasDateValue = ($month !== "" && $month !== "0")
            || ($day !== "" && $day !== "0")
            || ($year !== "" && $year !== "0");
        if (!$hasDateValue) {
            continue;
        }
        if ($month === "" || $month === "0" || $day === "" || $day === "0") {
            return ucfirst($kind === "birthday" ? "birth" : "marriage")
                . " date must include both a month and a day.";
        }

        if (
            !is_numeric($month) ||
            !is_numeric($day) ||
            (float) $month !== (float) (int) $month ||
            (float) $day !== (float) (int) $day
        ) {
            return "Enter a valid " . ($kind === "birthday" ? "birth" : "marriage") . " date.";
        }
        $monthNumber = (int) $month;
        $dayNumber = (int) $day;
        if ($year !== "" && $year !== "0" && (!is_numeric($year) || (float) $year !== (float) (int) $year)) {
            return "Enter a valid " . ($kind === "birthday" ? "birth" : "marriage") . " date.";
        }
        $yearNumber = $year === "" || $year === "0" ? null : (int) $year;
        if ($monthNumber < 1 || $monthNumber > 12 || $dayNumber < 1 || $dayNumber > 31) {
            return "Enter a valid " . ($kind === "birthday" ? "birth" : "marriage") . " date.";
        }

        if ($yearNumber !== null) {
            $date = sprintf("%04d-%02d-%02d", $yearNumber, $monthNumber, $dayNumber);
            if (!is_valid_member_calendar_date($date)) {
                return "Enter a valid " . ($kind === "birthday" ? "birth" : "marriage") . " date.";
            }
            if (!is_valid_member_date_not_after_today($date)) {
                return ucfirst($kind === "birthday" ? "birth" : "marriage")
                    . " date cannot be after today.";
            }
        } elseif (!checkdate($monthNumber, $dayNumber, 2000)) {
            return "Enter a valid " . ($kind === "birthday" ? "birth" : "marriage") . " date.";
        }
    }

    return null;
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
