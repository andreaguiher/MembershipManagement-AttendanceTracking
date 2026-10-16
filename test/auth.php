<?php

function require_authenticated_user(bool $jsonResponse = false): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (isset($_SESSION["user_id"]) && (int) $_SESSION["user_id"] > 0) {
        return;
    }

    if ($jsonResponse) {
        http_response_code(401);
        header("Content-Type: application/json; charset=utf-8");
        header("Cache-Control: no-store");
        echo json_encode([
            "success" => false,
            "message" => "Please sign in to access this page."
        ]);
    } else {
        header("Location: index.html", true, 303);
    }

    exit;
}
