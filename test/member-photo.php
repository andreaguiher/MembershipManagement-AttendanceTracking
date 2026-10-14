<?php

function getMemberPhotoColumnName(PDO $pdo): string
{
    $columns = $pdo->query("show columns from MEMBER")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($columns as $column) {
        if (strcasecmp((string) $column["Field"], "PHOTO") === 0) {
            return (string) $column["Field"];
        }
    }

    throw new RuntimeException("The MEMBER table is missing its PHOTO column.");
}

function saveMemberPhotoUpload(array $uploadedFile): string
{
    if (($uploadedFile["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException("The photo could not be uploaded. Please try again.");
    }

    if (
        !isset($uploadedFile["tmp_name"], $uploadedFile["size"]) ||
        !is_uploaded_file($uploadedFile["tmp_name"])
    ) {
        throw new InvalidArgumentException("Select a valid photo to upload.");
    }

    if ((int) $uploadedFile["size"] > 5 * 1024 * 1024) {
        throw new InvalidArgumentException("Photos must be 5 MB or smaller.");
    }

    $allowedTypes = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/gif" => "gif",
        "image/webp" => "webp"
    ];
    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

    if ($fileInfo === false) {
        throw new RuntimeException("Unable to validate the uploaded photo.");
    }

    $mimeType = finfo_file($fileInfo, $uploadedFile["tmp_name"]);
    finfo_close($fileInfo);

    if (!isset($allowedTypes[$mimeType]) || @getimagesize($uploadedFile["tmp_name"]) === false) {
        throw new InvalidArgumentException("Choose a valid JPG, PNG, GIF, or WebP image.");
    }

    $uploadDirectory = __DIR__ . "/uploads/member-photos";
    if (
        !is_dir($uploadDirectory) &&
        !mkdir($uploadDirectory, 0775, true) &&
        !is_dir($uploadDirectory)
    ) {
        throw new RuntimeException("Unable to create the member photo upload directory.");
    }

    $filename = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mimeType];
    $targetPath = $uploadDirectory . "/" . $filename;

    if (!move_uploaded_file($uploadedFile["tmp_name"], $targetPath)) {
        throw new RuntimeException("Unable to save the uploaded member photo.");
    }

    return "uploads/member-photos/" . $filename;
}
