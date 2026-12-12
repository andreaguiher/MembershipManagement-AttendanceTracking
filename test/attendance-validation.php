<?php

function parse_nonnegative_whole_number($value)
{
    if (
        (!is_string($value) && !is_int($value)) ||
        preg_match('/\A\d+\z/D', (string) $value) !== 1
    ) {
        return false;
    }

    $normalizedValue = ltrim((string) $value, "0");
    $normalizedValue = $normalizedValue === "" ? "0" : $normalizedValue;

    return filter_var(
        $normalizedValue,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 0]]
    );
}
