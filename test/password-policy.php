<?php

function password_meets_requirements(string $password): bool
{
    return preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1
        && preg_match('/[^A-Za-z0-9\s]/', $password) === 1;
}

function password_requirements_message(): string
{
    return "Password must include at least one uppercase letter, one lowercase letter, one number, and one special character (not a space).";
}
