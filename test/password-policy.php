<?php

function password_is_within_limit(string $password): bool
{
    return strlen($password) <= 72;
}

function password_length_message(): string
{
    return "Password must be 72 bytes or fewer.";
}

function password_meets_requirements(string $password): bool
{
    return preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1
        && preg_match('/[^A-Za-z0-9\s]/', $password) === 1;
}

function password_requirements_message(): string
{
    return "Password must include at least one uppercase letter, one lowercase letter, one number, and one special character (not a space), and be no more than 72 bytes.";
}
