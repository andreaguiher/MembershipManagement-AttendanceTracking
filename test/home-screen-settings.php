<?php

require_once "auth.php";
require_authenticated_user(true);

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$respond = static function (int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

$method = $_SERVER["REQUEST_METHOD"];
if (!in_array($method, ["GET", "PUT"], true)) {
    header("Allow: GET, PUT");
    $respond(405, [
        "success" => false,
        "message" => "This request method is not supported."
    ]);
}

require_once "db.php";
require_once "home-screen-options.php";

if ($method === "PUT") {
    require_admin_user($pdo);
}

try {
    if ($method === "GET") {
        $respond(200, [
            "success" => true,
            "options" => get_home_screen_options($pdo)
        ]);
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $options = is_array($data) ? ($data["options"] ?? null) : null;
    if (
        !is_array($options) ||
        array_diff(HOME_SCREEN_AUDIENCES, array_keys($options)) !== [] ||
        array_diff(array_keys($options), HOME_SCREEN_AUDIENCES) !== []
    ) {
        $respond(400, [
            "success" => false,
            "message" => "Options for Light Users and Power Users are required."
        ]);
    }

    foreach (HOME_SCREEN_AUDIENCES as $audience) {
        $audienceOptions = $options[$audience] ?? null;
        if (
            !is_array($audienceOptions) ||
            array_diff(array_keys(HOME_SCREEN_OPTION_LABELS), array_keys($audienceOptions)) !== [] ||
            array_diff(array_keys($audienceOptions), array_keys(HOME_SCREEN_OPTION_LABELS)) !== []
        ) {
            $respond(400, [
                "success" => false,
                "message" => "Select whether each home screen option should be shown."
            ]);
        }

        foreach (HOME_SCREEN_OPTION_LABELS as $key => $_label) {
            if (!is_bool($audienceOptions[$key])) {
                $respond(400, [
                    "success" => false,
                    "message" => "Home screen options must be enabled or disabled."
                ]);
            }
        }
    }

    $saveOption = $pdo->prepare(
        "INSERT INTO HOME_SCREEN_OPTION (audience, option_key, is_enabled) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE is_enabled = VALUES(is_enabled)"
    );
    $pdo->beginTransaction();
    try {
        foreach (HOME_SCREEN_AUDIENCES as $audience) {
            foreach (HOME_SCREEN_OPTION_LABELS as $key => $_label) {
                $saveOption->execute([$audience, $key, $options[$audience][$key] ? 1 : 0]);
            }
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    $respond(200, [
        "success" => true,
        "message" => "Home screen options saved.",
        "options" => get_home_screen_options($pdo)
    ]);
} catch (PDOException | RuntimeException $exception) {
    error_log("Unable to manage home screen options: " . $exception->getMessage());
    $respond(500, [
        "success" => false,
        "message" => "Unable to load or save home screen options."
    ]);
}
