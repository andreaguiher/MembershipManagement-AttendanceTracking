<?php

function password_reset_base64url_encode(string $value): string
{
    return rtrim(strtr(base64_encode($value), "+/", "-_"), "=");
}

function password_reset_base64url_decode(string $value)
{
    if (preg_match('/\A[A-Za-z0-9_-]+\z/D', $value) !== 1) {
        return false;
    }

    $padding = str_repeat("=", (4 - strlen($value) % 4) % 4);
    $decoded = base64_decode(strtr($value, "-_", "+/") . $padding, true);

    return $decoded !== false && password_reset_base64url_encode($decoded) === $value
        ? $decoded
        : false;
}

function create_password_reset_token(int $userId, string $passwordHash, int $expiresAt): string
{
    if ($userId < 1 || $passwordHash === "") {
        throw new InvalidArgumentException("A user ID and password hash are required to sign a reset token.");
    }

    $claimsJson = json_encode([
        "user_id" => $userId,
        "expires_at" => $expiresAt,
        "nonce" => password_reset_base64url_encode(random_bytes(32))
    ]);
    if (!is_string($claimsJson)) {
        throw new RuntimeException("Unable to encode password-reset token claims.");
    }

    $payload = password_reset_base64url_encode($claimsJson);
    $signature = hash_hmac("sha256", $payload, $passwordHash, true);

    return $payload . "." . password_reset_base64url_encode($signature);
}

function parse_password_reset_token(string $token): ?array
{
    if (preg_match('/\A([A-Za-z0-9_-]{1,512})\.([A-Za-z0-9_-]{43})\z/D', $token, $matches) !== 1) {
        return null;
    }

    $payloadJson = password_reset_base64url_decode($matches[1]);
    $signature = password_reset_base64url_decode($matches[2]);
    if ($payloadJson === false || $signature === false || strlen($signature) !== 32) {
        return null;
    }

    $claims = json_decode($payloadJson, true);
    if (
        !is_array($claims) ||
        !is_int($claims["user_id"] ?? null) ||
        $claims["user_id"] < 1 ||
        !is_int($claims["expires_at"] ?? null) ||
        $claims["expires_at"] <= time() ||
        !is_string($claims["nonce"] ?? null) ||
        preg_match('/\A[A-Za-z0-9_-]{43}\z/D', $claims["nonce"]) !== 1
    ) {
        return null;
    }

    return [
        "payload" => $matches[1],
        "signature" => $signature,
        "user_id" => $claims["user_id"],
        "expires_at" => $claims["expires_at"]
    ];
}

function password_reset_token_matches_user(array $claims, string $passwordHash): bool
{
    if (
        $passwordHash === "" ||
        !isset($claims["payload"], $claims["signature"], $claims["expires_at"]) ||
        $claims["expires_at"] <= time()
    ) {
        return false;
    }

    // The current password hash signs the link, so changing the password invalidates outstanding links.
    $expectedSignature = hash_hmac("sha256", $claims["payload"], $passwordHash, true);

    return hash_equals($expectedSignature, $claims["signature"]);
}
