<?php

const HOME_SCREEN_AUDIENCES = ["light_user", "power_user"];
const HOME_SCREEN_OPTION_LABELS = [
    "members" => "Members",
    "families" => "Families",
    "services" => "Services",
    "dashboard" => "Dashboard",
    "users" => "Users",
    "settings" => "Settings"
];

function get_default_home_screen_options(): array
{
    return [
        "light_user" => [
            "members" => true,
            "families" => false,
            "services" => true,
            "dashboard" => false,
            "users" => false,
            "settings" => false
        ],
        "power_user" => array_fill_keys(array_keys(HOME_SCREEN_OPTION_LABELS), true)
    ];
}

function get_home_screen_options(PDO $pdo): array
{
    $options = [
        "light_user" => [],
        "power_user" => []
    ];
    $statement = $pdo->query(
        "SELECT audience, option_key, is_enabled FROM HOME_SCREEN_OPTION"
    );

    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $audience = (string) $row["audience"];
        $key = (string) $row["option_key"];
        if (!isset($options[$audience]) || !array_key_exists($key, HOME_SCREEN_OPTION_LABELS)) {
            throw new RuntimeException("HOME_SCREEN_OPTION contains an unsupported audience or option.");
        }
        $options[$audience][$key] = (bool) $row["is_enabled"];
    }

    foreach ($options as $audience => $audienceOptions) {
        if (array_diff(array_keys(HOME_SCREEN_OPTION_LABELS), array_keys($audienceOptions)) !== []) {
            throw new RuntimeException("HOME_SCREEN_OPTION is missing options for {$audience}.");
        }
    }

    return $options;
}
