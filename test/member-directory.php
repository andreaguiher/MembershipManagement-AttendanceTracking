<?php

require_once "auth.php";
require_authenticated_user();
require_once "db.php";

header("Cache-Control: no-store");

function normalizeDirectoryField(string $field): string
{
    return strtolower((string) preg_replace('/[^a-z0-9]/i', '', $field));
}

function directoryFieldValue(array $member, array $aliases): string
{
    foreach ($aliases as $alias) {
        foreach ($member as $field => $value) {
            if (
                normalizeDirectoryField((string) $field) === $alias &&
                is_scalar($value) &&
                trim((string) $value) !== ""
            ) {
                return trim((string) $value);
            }
        }
    }

    return "";
}

function directoryDisplayName(array $member): string
{
    $prefix = directoryFieldValue($member, ["prefix", "nameprefix"]);
    $first = directoryFieldValue($member, ["firstname", "givenname", "first"]);
    $nickname = directoryFieldValue($member, ["nickname"]);
    $middle = directoryFieldValue($member, ["middlename"]);
    $last = directoryFieldValue($member, ["lastname", "surname", "last"]);
    $suffix = directoryFieldValue($member, ["suffix", "namesuffix"]);
    $family = directoryFieldValue($member, ["maidenname", "familyname"]);

    $givenNames = array_filter([$prefix, $first, $nickname, $middle], static fn ($value) => $value !== "");
    $name = $last !== ""
        ? strtoupper($last) . ($givenNames === [] ? "" : ", " . implode(" ", $givenNames))
        : implode(" ", array_filter([...$givenNames, $last], static fn ($value) => $value !== ""));
    if ($family !== "" && $family !== $last) {
        $name .= " (" . $family . ")";
    }
    if ($suffix !== "") {
        $name .= ($name === "" ? "" : ", ") . $suffix;
    }

    if ($name !== "") {
        return $name;
    }

    return directoryFieldValue($member, ["name", "fullname", "membername"]);
}

function directoryIsTrue($value): bool
{
    return in_array(strtolower(trim((string) $value)), ["1", "true", "yes", "y", "on"], true);
}

function directoryIsCommunicationPreference(array $member, string $contactType): bool
{
    $preferenceFields = [
        "email" => ["emailcp"],
        "homephone" => ["homephonecp"],
        "cellphone" => ["cellphonecp"]
    ];
    foreach ($preferenceFields[$contactType] ?? [] as $preferenceField) {
        foreach ($member as $field => $value) {
            if (
                normalizeDirectoryField((string) $field) === $preferenceField &&
                directoryIsTrue($value)
            ) {
                return true;
            }
        }
    }

    return false;
}

function directoryPrivateCategories(array $member): array
{
    $private = ["name" => false, "address" => false, "phone" => false, "email" => false, "photo" => false];
    foreach ($member as $field => $value) {
        $normalized = normalizeDirectoryField((string) $field);
        if (!str_contains($normalized, "private") || !directoryIsTrue($value)) {
            continue;
        }
        foreach (array_keys($private) as $category) {
            if (
                str_contains($normalized, $category) ||
                ($category === "name" && preg_match('/first|last|given|surname|nickname|middle/', $normalized) === 1)
            ) {
                $private[$category] = true;
            }
        }
    }

    return $private;
}

function directoryIsAddressField(string $field): bool
{
    return preg_match('/address|street|city|state|province|postal|zip|country|region/', $field) === 1;
}

function directoryIsModificationField(string $field): bool
{
    $normalized = normalizeDirectoryField($field);
    return preg_match('/mod|modified|modification|update|updated/', $normalized) === 1
        && preg_match('/date|datetime|timestamp|time/', $normalized) === 1;
}

function directoryXml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, "UTF-8");
}

function directoryRun(string $text, bool $bold = false): string
{
    return "<w:r>" . ($bold ? "<w:rPr><w:b/></w:rPr>" : "")
        . "<w:t xml:space=\"preserve\">" . directoryXml($text) . "</w:t></w:r>";
}

function directoryParagraph(string $text, bool $bold = false): string
{
    if ($text === "") {
        return "";
    }
    return "<w:p><w:pPr><w:spacing w:after=\"70\"/></w:pPr>"
        . directoryRun($text, $bold) . "</w:p>";
}

function directoryPhoto(array $member, array $private, ZipArchive $zip, int &$imageCount): array
{
    if ($private["photo"]) {
        return ["", ""];
    }

    $photoPath = directoryFieldValue($member, ["photo"]);
    if ($photoPath === "") {
        return ["", ""];
    }
    $storedPath = parse_url($photoPath, PHP_URL_PATH);
    $normalizedPath = rawurldecode(str_replace(
        "\\",
        "/",
        is_string($storedPath) ? $storedPath : $photoPath
    ));
    $uploadDirectoryMarker = "uploads/member-photos/";
    $uploadDirectoryPosition = stripos($normalizedPath, $uploadDirectoryMarker);
    if ($uploadDirectoryPosition !== false) {
        $relativePhotoPath = substr($normalizedPath, $uploadDirectoryPosition + strlen($uploadDirectoryMarker));
    } else {
        $relativePhotoPath = ltrim($normalizedPath, "/");
    }
    if (
        $relativePhotoPath === "" ||
        preg_match('/^(?!\/)(?!.*(?:^|\/)\.\.?\/)[A-Za-z0-9._\/ -]+$/', $relativePhotoPath) !== 1
    ) {
        return ["", ""];
    }

    $documentRoot = isset($_SERVER["DOCUMENT_ROOT"])
        ? realpath((string) $_SERVER["DOCUMENT_ROOT"])
        : false;
    $photoRoots = array_values(array_unique(array_filter([
        realpath(__DIR__ . "/uploads/member-photos"),
        realpath(dirname(__DIR__) . "/uploads/member-photos"),
        realpath(__DIR__),
        realpath(dirname(__DIR__)),
        $documentRoot !== false
            ? realpath($documentRoot . "/uploads/member-photos")
            : false,
        $documentRoot
    ])));
    $filePath = false;
    $relativePhotoPaths = array_unique([$relativePhotoPath, basename($relativePhotoPath)]);
    foreach ($relativePhotoPaths as $relativeCandidate) {
        foreach ($photoRoots as $photoRoot) {
            $candidatePath = realpath(
                rtrim($photoRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relativeCandidate
            );
            if (
                $candidatePath !== false &&
                str_starts_with($candidatePath, $photoRoot . DIRECTORY_SEPARATOR) &&
                is_file($candidatePath)
            ) {
                $filePath = $candidatePath;
                break 2;
            }
        }
    }
    if ($filePath === false && $documentRoot !== false && str_contains($normalizedPath, "/")) {
        $documentRootCandidate = realpath($documentRoot . DIRECTORY_SEPARATOR . $normalizedPath);
        if (
            $documentRootCandidate !== false &&
            str_starts_with($documentRootCandidate, $documentRoot . DIRECTORY_SEPARATOR) &&
            is_file($documentRootCandidate)
        ) {
            $filePath = $documentRootCandidate;
        }
    }
    if ($filePath === false || filesize($filePath) > 5 * 1024 * 1024) {
        return ["", ""];
    }

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($fileInfo === false) {
        throw new RuntimeException("Unable to validate a member photo.");
    }
    $mime = finfo_file($fileInfo, $filePath);
    finfo_close($fileInfo);
    $extensions = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/gif" => "gif",
        "image/webp" => "webp"
    ];
    if (!isset($extensions[$mime])) {
        return ["", ""];
    }
    $dimensions = getimagesize($filePath);
    $imageContents = file_get_contents($filePath);
    if ($dimensions === false || $imageContents === false) {
        return ["", ""];
    }

    $imageCount++;
    $extension = $extensions[$mime];
    if ($mime === "image/webp") {
        if (function_exists("imagecreatefromwebp")) {
            $webpImage = imagecreatefromwebp($filePath);
            if ($webpImage !== false) {
                ob_start();
                $converted = imagepng($webpImage);
                $pngContents = ob_get_clean();
                imagedestroy($webpImage);
                if ($converted && is_string($pngContents)) {
                    $imageContents = $pngContents;
                    $extension = "png";
                }
            }
        }
        if ($extension === "webp" && class_exists(Imagick::class)) {
            $webpImage = new Imagick($filePath);
            $webpImage->setImageFormat("png");
            $pngContents = $webpImage->getImageBlob();
            $webpImage->clear();
            $webpImage->destroy();
            if ($pngContents !== "") {
                $imageContents = $pngContents;
                $extension = "png";
            }
        }
        if ($extension === "webp") {
            throw new RuntimeException("WebP photos require GD WebP support or the Imagick extension.");
        }
    }
    $mediaPath = "word/media/member-photo-{$imageCount}.{$extension}";
    $relationshipId = "rIdImage{$imageCount}";
    if (!$zip->addFromString($mediaPath, $imageContents)) {
        throw new RuntimeException("Unable to add a member photo to the directory.");
    }

    $maxWidth = 1_280_000;
    $maxHeight = 1_280_000;
    $scale = min(
        $maxWidth / max(1, (int) $dimensions[0] * 9525),
        $maxHeight / max(1, (int) $dimensions[1] * 9525),
        1
    );
    $width = max(1, (int) round((int) $dimensions[0] * 9525 * $scale));
    $height = max(1, (int) round((int) $dimensions[1] * 9525 * $scale));

    $drawing = "<w:drawing><wp:inline distT=\"0\" distB=\"0\" distL=\"0\" distR=\"0\">"
        . "<wp:extent cx=\"{$width}\" cy=\"{$height}\"/>"
        . "<wp:docPr id=\"{$imageCount}\" name=\"Member photo\"/>"
        . "<wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect=\"1\"/></wp:cNvGraphicFramePr>"
        . "<a:graphic><a:graphicData uri=\"http://schemas.openxmlformats.org/drawingml/2006/picture\">"
        . "<pic:pic><pic:nvPicPr><pic:cNvPr id=\"{$imageCount}\" name=\"member-photo.{$extension}\"/>"
        . "<pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed=\"{$relationshipId}\"/>"
        . "<a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm>"
        . "<a:off x=\"0\" y=\"0\"/><a:ext cx=\"{$width}\" cy=\"{$height}\"/>"
        . "</a:xfrm><a:prstGeom prst=\"rect\"><a:avLst/></a:prstGeom></pic:spPr>"
        . "</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing>";

    return [
        "<w:p><w:pPr><w:jc w:val=\"center\"/></w:pPr><w:r>{$drawing}</w:r></w:p>",
        "<Relationship Id=\"{$relationshipId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/image\" Target=\"media/member-photo-{$imageCount}.{$extension}\"/>"
    ];
}

try {
    if ($_SERVER["REQUEST_METHOD"] !== "GET") {
        http_response_code(405);
        header("Allow: GET");
        exit("Only GET requests are allowed.");
    }

    $availableFields = ["name", "email", "address", "phone", "photo"];
    $requestedFields = $_GET["fields"] ?? [];
    if (!is_array($requestedFields)) {
        http_response_code(400);
        exit("Select at least one valid directory field.");
    }
    $selectedFields = array_values(array_unique(array_filter(
        $requestedFields,
        static fn ($field): bool => is_string($field) && in_array($field, $availableFields, true)
    )));
    if ($selectedFields === []) {
        http_response_code(400);
        exit("Select at least one valid directory field.");
    }

    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException("The ZIP extension is required to generate Word documents.");
    }

    $columns = $pdo->query("SHOW COLUMNS FROM `MEMBER`")->fetchAll(PDO::FETCH_ASSOC);
    if ($columns === []) {
        throw new RuntimeException("The MEMBER table has no columns.");
    }
    $fields = array_map(static fn (array $column): string => (string) $column["Field"], $columns);
    $normalizedFields = array_map("normalizeDirectoryField", $fields);
    $orderFields = [];
    foreach ([["lastname", "surname", "last"], ["firstname", "givenname", "first"]] as $aliases) {
        foreach ($aliases as $alias) {
            $index = array_search($alias, $normalizedFields, true);
            if ($index !== false) {
                $orderFields[] = "`" . str_replace("`", "``", $fields[$index]) . "`";
                break;
            }
        }
    }
    foreach ($columns as $column) {
        if (($column["Key"] ?? "") === "PRI") {
            $primaryKey = "`" . str_replace("`", "``", (string) $column["Field"]) . "`";
            if (!in_array($primaryKey, $orderFields, true)) {
                $orderFields[] = $primaryKey;
            }
            break;
        }
    }
    $orderBy = $orderFields === [] ? "" : " ORDER BY " . implode(", ", $orderFields);
    $members = $pdo->query("SELECT * FROM `MEMBER`{$orderBy}")->fetchAll(PDO::FETCH_ASSOC);

    $tempPath = tempnam(sys_get_temp_dir(), "member-directory-");
    if ($tempPath === false) {
        throw new RuntimeException("Unable to create the Word document.");
    }

    $zip = new ZipArchive();
    if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        unlink($tempPath);
        throw new RuntimeException("Unable to create the Word document.");
    }

    $relationships = [];
    $imageCount = 0;
    $memberRows = [];
    $memberCards = [];
    $body = directoryParagraph("Messiah Lutheran Church — Member Directory", true);
    $body .= directoryParagraph("Generated " . date("F j, Y"));

    foreach ($members as $member) {
        $private = directoryPrivateCategories($member);
        $displayName = directoryDisplayName($member);
        $includeName = in_array("name", $selectedFields, true) && !$private["name"] && $displayName !== "";
        $includePhoto = in_array("photo", $selectedFields, true) && !$private["photo"];
        $includeAddress = in_array("address", $selectedFields, true) && !$private["address"];
        $includePhones = in_array("phone", $selectedFields, true) && !$private["phone"];
        $includeEmails = in_array("email", $selectedFields, true) && !$private["email"];
        $photoParagraph = "";
        if ($includePhoto) {
            [$photoParagraph, $photoRelationship] = directoryPhoto($member, $private, $zip, $imageCount);
            if ($photoRelationship !== "") {
                $relationships[] = $photoRelationship;
            }
        }

        $detailParagraphs = $includeName ? directoryParagraph($displayName, true) : "";
        $hasDetails = $includeName || $photoParagraph !== "";
        if ($includeAddress) {
            $street = [];
            $locality = [];
            foreach ($member as $field => $value) {
                $normalized = normalizeDirectoryField((string) $field);
                if (
                    directoryIsModificationField((string) $field) ||
                    !directoryIsAddressField($normalized) ||
                    str_contains($normalized, "private") ||
                    str_ends_with($normalized, "cp") ||
                    !is_scalar($value) ||
                    trim((string) $value) === ""
                ) {
                    continue;
                }
                $text = trim((string) $value);
                if (preg_match('/city|state|province|postal|zip|country|region/', $normalized) === 1) {
                    $locality[] = $text;
                } else {
                    $street[] = $text;
                }
            }
            $streetLine = implode(", ", $street);
            $localityLine = implode(", ", $locality);
            $detailParagraphs .= directoryParagraph($streetLine);
            $detailParagraphs .= directoryParagraph($localityLine);
            $hasDetails = $hasDetails || $streetLine !== "" || $localityLine !== "";
        }
        foreach ($member as $field => $value) {
            $normalized = normalizeDirectoryField((string) $field);
            if (
                directoryIsModificationField((string) $field) ||
                !is_scalar($value) ||
                trim((string) $value) === ""
            ) {
                continue;
            }
            if (
                $includePhones &&
                str_contains($normalized, "phone") &&
                !str_contains($normalized, "private") &&
                !str_ends_with($normalized, "cp")
            ) {
                $label = preg_match('/home/', $normalized) === 1
                    ? "Home Phone: "
                    : (preg_match('/cell|mobile/', $normalized) === 1 ? "Cell Phone: " : "Phone: ");
                $contactType = preg_match('/home/', $normalized) === 1
                    ? "homephone"
                    : (preg_match('/cell|mobile/', $normalized) === 1 ? "cellphone" : "");
                $preferenceMarker = $contactType !== ""
                    && directoryIsCommunicationPreference($member, $contactType)
                    ? "** "
                    : "";
                $detailParagraphs .= directoryParagraph($preferenceMarker . $label . trim((string) $value));
                $hasDetails = true;
            } elseif (
                $includeEmails &&
                str_contains($normalized, "email") &&
                !str_contains($normalized, "private") &&
                !str_ends_with($normalized, "cp")
            ) {
                $preferenceMarker = directoryIsCommunicationPreference($member, "email")
                    ? "** "
                    : "";
                $detailParagraphs .= directoryParagraph($preferenceMarker . trim((string) $value));
                $hasDetails = true;
            }
        }
        if (!$hasDetails) {
            continue;
        }

        $memberCards[] = $detailParagraphs;
        $memberRows[] = "<w:tbl><w:tblPr><w:tblW w:w=\"9360\" w:type=\"dxa\"/><w:tblLayout w:type=\"fixed\"/>"
            . "<w:tblBorders><w:top w:val=\"nil\"/><w:left w:val=\"nil\"/><w:bottom w:val=\"nil\"/>"
            . "<w:right w:val=\"nil\"/><w:insideH w:val=\"nil\"/><w:insideV w:val=\"nil\"/></w:tblBorders>"
            . "<w:tblCellMar><w:top w:w=\"100\" w:type=\"dxa\"/><w:bottom w:w=\"100\" w:type=\"dxa\"/>"
            . "<w:left w:w=\"120\" w:type=\"dxa\"/><w:right w:w=\"120\" w:type=\"dxa\"/></w:tblCellMar></w:tblPr>"
            . "<w:tblGrid><w:gridCol w:w=\"2800\"/><w:gridCol w:w=\"6560\"/></w:tblGrid><w:tr>"
            . "<w:trPr><w:cantSplit/></w:trPr>"
            . "<w:tc><w:tcPr><w:tcW w:w=\"2800\" w:type=\"dxa\"/><w:vAlign w:val=\"center\"/></w:tcPr>"
            . ($photoParagraph !== "" ? $photoParagraph : "<w:p/>")
            . "</w:tc><w:tc><w:tcPr><w:tcW w:w=\"6560\" w:type=\"dxa\"/><w:vAlign w:val=\"center\"/></w:tcPr>"
            . $detailParagraphs . "</w:tc></w:tr></w:tbl><w:p><w:pPr><w:spacing w:after=\"220\"/></w:pPr></w:p>";
    }

    if (in_array("photo", $selectedFields, true)) {
        $body .= implode("", $memberRows);
    } elseif ($memberCards !== []) {
        $body .= "<w:tbl><w:tblPr><w:tblW w:w=\"9360\" w:type=\"dxa\"/><w:tblLayout w:type=\"fixed\"/>"
            . "<w:tblBorders><w:top w:val=\"nil\"/><w:left w:val=\"nil\"/><w:bottom w:val=\"nil\"/>"
            . "<w:right w:val=\"nil\"/><w:insideH w:val=\"nil\"/><w:insideV w:val=\"nil\"/></w:tblBorders>"
            . "<w:tblCellMar><w:top w:w=\"100\" w:type=\"dxa\"/><w:bottom w:w=\"100\" w:type=\"dxa\"/>"
            . "<w:left w:w=\"160\" w:type=\"dxa\"/><w:right w:w=\"160\" w:type=\"dxa\"/></w:tblCellMar></w:tblPr>"
            . "<w:tblGrid><w:gridCol w:w=\"4680\"/><w:gridCol w:w=\"4680\"/></w:tblGrid>";
        foreach (array_chunk($memberCards, 2) as $cardPair) {
            $body .= "<w:tr><w:trPr><w:cantSplit/></w:trPr>";
            foreach ($cardPair as $card) {
                $body .= "<w:tc><w:tcPr><w:tcW w:w=\"4680\" w:type=\"dxa\"/><w:vAlign w:val=\"top\"/></w:tcPr>"
                    . $card . "</w:tc>";
            }
            if (count($cardPair) === 1) {
                $body .= "<w:tc><w:tcPr><w:tcW w:w=\"4680\" w:type=\"dxa\"/></w:tcPr><w:p/></w:tc>";
            }
            $body .= "</w:tr>";
        }
        $body .= "</w:tbl>";
    }

    $documentXml = "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        . "<w:document xmlns:w=\"http://schemas.openxmlformats.org/wordprocessingml/2006/main\" "
        . "xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\" "
        . "xmlns:wp=\"http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing\" "
        . "xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\" "
        . "xmlns:pic=\"http://schemas.openxmlformats.org/drawingml/2006/picture\"><w:body>"
        . $body . "<w:sectPr><w:pgSz w:w=\"12240\" w:h=\"15840\"/>"
        . "<w:pgMar w:top=\"720\" w:right=\"720\" w:bottom=\"720\" w:left=\"720\" "
        . "w:header=\"360\" w:footer=\"360\" w:gutter=\"0\"/></w:sectPr></w:body></w:document>";
    $relationshipXml = "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        . "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">"
        . "<Relationship Id=\"rId1\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>"
        . implode("", $relationships) . "</Relationships>";
    $contentTypeXml = "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        . "<Types xmlns=\"http://schemas.openxmlformats.org/package/2006/content-types\">"
        . "<Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/>"
        . "<Default Extension=\"xml\" ContentType=\"application/xml\"/>"
        . "<Default Extension=\"jpg\" ContentType=\"image/jpeg\"/>"
        . "<Default Extension=\"png\" ContentType=\"image/png\"/>"
        . "<Default Extension=\"gif\" ContentType=\"image/gif\"/>"
        . "<Default Extension=\"webp\" ContentType=\"image/webp\"/>"
        . "<Override PartName=\"/word/document.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml\"/>"
        . "<Override PartName=\"/word/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml\"/>"
        . "</Types>";
    $stylesXml = "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        . "<w:styles xmlns:w=\"http://schemas.openxmlformats.org/wordprocessingml/2006/main\">"
        . "<w:style w:type=\"paragraph\" w:default=\"1\" w:styleId=\"Normal\"><w:name w:val=\"Normal\"/>"
        . "<w:rPr><w:rFonts w:ascii=\"Arial\" w:hAnsi=\"Arial\"/><w:sz w:val=\"20\"/></w:rPr></w:style></w:styles>";
    $zip->addFromString("[Content_Types].xml", $contentTypeXml);
    $zip->addFromString("_rels/.rels", "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>"
        . "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">"
        . "<Relationship Id=\"rId1\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument\" Target=\"word/document.xml\"/>"
        . "</Relationships>");
    $zip->addFromString("word/document.xml", $documentXml);
    $zip->addFromString("word/_rels/document.xml.rels", $relationshipXml);
    $zip->addFromString("word/styles.xml", $stylesXml);
    if (!$zip->close()) {
        throw new RuntimeException("Unable to finish the Word document.");
    }

    $document = file_get_contents($tempPath);
    unlink($tempPath);
    if ($document === false) {
        throw new RuntimeException("Unable to read the generated Word document.");
    }

    header("Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document");
    header('Content-Disposition: attachment; filename="member-directory.docx"');
    header("Content-Length: " . strlen($document));
    echo $document;
} catch (Throwable $error) {
    error_log("Unable to generate member directory: " . $error->getMessage());
    if (isset($tempPath) && is_string($tempPath) && is_file($tempPath)) {
        unlink($tempPath);
    }
    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: text/plain; charset=utf-8");
    }
    echo "Unable to generate the member directory. Please try again or contact an administrator.";
}
