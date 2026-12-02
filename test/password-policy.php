<?php

function password_is_within_limit(string $password): bool
{
    return strlen($password) <= 50;
}

function password_length_message(): string
{
    return "Password must be 50 bytes or fewer.";
}

function password_meets_requirements(string $password): bool
{
    return password_requirement_errors($password) === [];
}

function password_requirement_errors(string $password): array
{
    $errors = [];
    if (preg_match('/[A-Z]/', $password) !== 1) {
        $errors[] = "at least one uppercase letter (A-Z)";
    }
    if (preg_match('/[a-z]/', $password) !== 1) {
        $errors[] = "at least one lowercase letter (a-z)";
    }
    if (preg_match('/[0-9]/', $password) !== 1) {
        $errors[] = "at least one number (0–9)";
    }
    if (preg_match('/[^A-Za-z0-9\s]/', $password) !== 1) {
        $errors[] = "at least one special character other than a space";
    }
    if (!password_is_within_limit($password)) {
        $errors[] = "50 bytes or fewer";
    }

    return $errors;
}

function password_requirements_message(): string
{
    return "Password must include at least one uppercase letter, one lowercase letter, one number, and one special character (not a space), and be no more than 50 bytes.";
}

function password_requirement_errors_message(string $password): string
{
    $errors = password_requirement_errors($password);

    return $errors === []
        ? ""
        : "Password needs: " . implode("; ", $errors) . ".";
}
