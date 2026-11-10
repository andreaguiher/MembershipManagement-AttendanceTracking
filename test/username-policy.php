<?php

function username_is_within_limit(string $username): bool
{
    $characterCount = preg_match_all('/./us', $username);

    return $characterCount !== false && $characterCount <= 50;
}

function username_length_message(): string
{
    return "Username must be 50 characters or fewer.";
}
