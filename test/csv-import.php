<?php

function read_import_csv(
    array $upload,
    int $maximumRows = 500,
    bool $allowUnlabeledColumns = false,
    bool $detectAttendanceHeader = false
): array
{
    if (($upload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException("Choose a spreadsheet file to continue.");
    }
    if (($upload["size"] ?? 0) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException("Spreadsheet files must be 5 MB or smaller.");
    }

    $stream = fopen((string) $upload["tmp_name"], "rb");
    if ($stream === false) {
        throw new RuntimeException("Unable to read the uploaded spreadsheet file.");
    }

    try {
        $allRows = [];
        while (($row = fgetcsv($stream, null, ",", "\"", "")) !== false) {
            $allRows[] = $row;
        }
    } finally {
        fclose($stream);
    }

    return normalize_import_rows($allRows, $maximumRows, $allowUnlabeledColumns, $detectAttendanceHeader, "CSV");
}

function read_import_spreadsheet(
    array $upload,
    int $maximumRows = 500,
    bool $allowUnlabeledColumns = false,
    bool $detectAttendanceHeader = false
): array {
    if (($upload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException("Choose an Excel or CSV file to continue.");
    }
    if (($upload["size"] ?? 0) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException("Spreadsheet files must be 5 MB or smaller.");
    }

    $extension = strtolower(pathinfo((string) ($upload["name"] ?? ""), PATHINFO_EXTENSION));
    if ($extension === "csv") {
        return read_import_csv($upload, $maximumRows, $allowUnlabeledColumns, $detectAttendanceHeader);
    }
    if ($extension !== "xlsx") {
        throw new InvalidArgumentException("Choose an Excel workbook (.xlsx) or CSV file.");
    }
    if (!class_exists(ZipArchive::class) || !class_exists(DOMDocument::class)) {
        throw new RuntimeException("Excel import requires the PHP ZIP and XML extensions to be enabled.");
    }

    $workbook = new ZipArchive();
    if ($workbook->open((string) $upload["tmp_name"]) !== true) {
        throw new InvalidArgumentException("This Excel file could not be opened. Save it as an .xlsx workbook and try again.");
    }
    try {
        $workbookXml = read_workbook_entry($workbook, "xl/workbook.xml");
        $relationshipXml = read_workbook_entry($workbook, "xl/_rels/workbook.xml.rels");
        $workbookDocument = load_workbook_xml($workbookXml);
        $relationshipDocument = load_workbook_xml($relationshipXml);
        $workbookXPath = new DOMXPath($workbookDocument);
        $relationshipXPath = new DOMXPath($relationshipDocument);
        $sheetNodes = $workbookXPath->query("//*[local-name()='sheets']/*[local-name()='sheet']");
        if ($sheetNodes === false || $sheetNodes->length === 0) {
            throw new InvalidArgumentException("The Excel workbook does not contain a worksheet.");
        }
        $relationshipId = $sheetNodes->item(0)->getAttributeNS(
            "http://schemas.openxmlformats.org/officeDocument/2006/relationships",
            "id"
        );
        $relationshipNodes = $relationshipXPath->query(
            "//*[local-name()='Relationship'][@Id=" . xpath_literal($relationshipId) . "]"
        );
        if ($relationshipNodes === false || $relationshipNodes->length === 0) {
            throw new InvalidArgumentException("The first worksheet could not be found in this Excel workbook.");
        }
        $target = $relationshipNodes->item(0)->getAttribute("Target");
        if (str_starts_with($target, "/")) {
            $sheetPath = ltrim($target, "/");
        } elseif (str_starts_with($target, "xl/")) {
            $sheetPath = $target;
        } else {
            $sheetPath = "xl/" . $target;
        }
        if (str_contains($sheetPath, "..")) {
            throw new InvalidArgumentException("The Excel workbook contains an invalid worksheet path.");
        }

        $sharedStrings = [];
        if ($workbook->locateName("xl/sharedStrings.xml") !== false) {
            $sharedStringDocument = load_workbook_xml(read_workbook_entry($workbook, "xl/sharedStrings.xml"));
            $sharedStringXPath = new DOMXPath($sharedStringDocument);
            $stringNodes = $sharedStringXPath->query("//*[local-name()='sst']/*[local-name()='si']");
            if ($stringNodes !== false) {
                foreach ($stringNodes as $stringNode) {
                    $sharedStrings[] = $stringNode->textContent;
                }
            }
        }

        $dateStyles = [];
        $stylesIndex = $workbook->locateName("xl/styles.xml");
        if ($stylesIndex !== false) {
            $stylesDocument = load_workbook_xml(read_workbook_entry($workbook, "xl/styles.xml"));
            $dateStyles = workbook_date_styles($stylesDocument);
        }

        $date1904 = false;
        $dateNodes = $workbookXPath->query("//*[local-name()='workbookPr']");
        if ($dateNodes !== false && $dateNodes->length > 0) {
            $date1904 = in_array(
                strtolower($dateNodes->item(0)->getAttribute("date1904")),
                ["1", "true"],
                true
            );
        }

        $sheetDocument = load_workbook_xml(read_workbook_entry($workbook, $sheetPath));
        $sheetXPath = new DOMXPath($sheetDocument);
        $rowNodes = $sheetXPath->query("//*[local-name()='sheetData']/*[local-name()='row']");
        if ($rowNodes === false || $rowNodes->length > $maximumRows + 20) {
            throw new InvalidArgumentException("The Excel worksheet contains too many rows to import.");
        }
        $allRows = [];
        foreach ($rowNodes as $rowNode) {
            $rowNumber = (int) $rowNode->getAttribute("r");
            if ($rowNumber < 1 || $rowNumber > $maximumRows + 20) {
                throw new InvalidArgumentException("The Excel worksheet contains too many rows to import.");
            }
            $values = [];
            $cellNodes = $rowNode->childNodes;
            foreach ($cellNodes as $cellNode) {
                if (!$cellNode instanceof DOMElement || $cellNode->localName !== "c") {
                    continue;
                }
                $reference = $cellNode->getAttribute("r");
                if (preg_match("/^([A-Z]+)/i", $reference, $columnMatch) !== 1) {
                    throw new InvalidArgumentException("The Excel worksheet contains an invalid cell reference.");
                }
                $columnIndex = 0;
                foreach (str_split(strtoupper($columnMatch[1])) as $letter) {
                    $columnIndex = $columnIndex * 26 + ord($letter) - ord("A") + 1;
                }
                if ($columnIndex > 200) {
                    throw new InvalidArgumentException("The Excel worksheet may contain at most 200 columns.");
                }
                $columnIndex--;
                $type = $cellNode->getAttribute("t");
                $valueNodes = $cellNode->getElementsByTagNameNS("*", "v");
                $value = $valueNodes->length > 0 ? $valueNodes->item(0)->textContent : "";
                if ($type === "inlineStr") {
                    $inlineNodes = $cellNode->getElementsByTagNameNS("*", "is");
                    $value = $inlineNodes->length > 0 ? $inlineNodes->item(0)->textContent : "";
                } elseif ($type === "s" && $value !== "") {
                    $sharedIndex = filter_var($value, FILTER_VALIDATE_INT);
                    if ($sharedIndex === false || !array_key_exists($sharedIndex, $sharedStrings)) {
                        throw new InvalidArgumentException("The Excel workbook contains an invalid shared string.");
                    }
                    $value = $sharedStrings[$sharedIndex];
                } elseif ($type === "b") {
                    $value = $value === "1" ? "TRUE" : "FALSE";
                } elseif ($value !== "" && !empty($dateStyles[(int) $cellNode->getAttribute("s")])) {
                    if (!is_numeric($value)) {
                        throw new InvalidArgumentException("The Excel workbook contains an invalid date value.");
                    }
                    $serial = (float) $value;
                    if ($serial < 0 || $serial > 2958465) {
                        throw new InvalidArgumentException("The Excel workbook contains an out-of-range date.");
                    }
                    $base = $date1904 ? new DateTimeImmutable("1904-01-01 00:00:00", new DateTimeZone("UTC"))
                        : new DateTimeImmutable("1899-12-30 00:00:00", new DateTimeZone("UTC"));
                    $value = $base->modify("+" . (int) floor($serial) . " days")->format("Y-m-d");
                }
                $values[$columnIndex] = trim((string) $value);
            }
            if ($values !== []) {
                $lastColumn = max(array_keys($values));
                $allRows[$rowNumber - 1] = array_replace(array_fill(0, $lastColumn + 1, ""), $values);
            }
        }
        ksort($allRows);
        $allRows = array_replace(array_fill(0, max(array_keys($allRows)) + 1, []), $allRows);
        return normalize_import_rows($allRows, $maximumRows, $allowUnlabeledColumns, $detectAttendanceHeader, "Excel");
    } finally {
        $workbook->close();
    }
}

function normalize_import_rows(
    array $allRows,
    int $maximumRows,
    bool $allowUnlabeledColumns,
    bool $detectAttendanceHeader,
    string $format
): array {
    if ($allRows === []) {
        throw new InvalidArgumentException("The " . $format . " file does not contain a header row.");
    }

    $headerRow = 0;
    if ($detectAttendanceHeader) {
        foreach (array_slice($allRows, 0, 20, true) as $index => $candidate) {
            $normalized = array_map(
                static fn ($value): string => normalize_import_header((string) $value),
                $candidate
            );
            if (
                in_array("date", $normalized, true) &&
                (
                    in_array("total", $normalized, true) ||
                    in_array("attendance", $normalized, true) ||
                    in_array("attendancecount", $normalized, true)
                )
            ) {
                $headerRow = $index;
                break;
            }
        }
    }
    $headers = $allRows[$headerRow] ?? null;
    if (!is_array($headers) || $headers === []) {
        throw new InvalidArgumentException("The " . $format . " file does not contain a header row.");
    }
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', "", (string) $headers[0]);
    $headers = array_map(static fn ($header): string => trim((string) $header), $headers);
    if (
        !$allowUnlabeledColumns &&
        (in_array("", $headers, true) || count(array_unique(array_map("strtolower", $headers))) !== count($headers))
    ) {
        throw new InvalidArgumentException($format . " column names must be non-empty and unique.");
    }
    if ($allowUnlabeledColumns) {
        foreach ($headers as $index => &$header) {
            if ($header === "") {
                $header = "__unlabeled_column_" . ($index + 1);
            }
        }
        unset($header);
    }

    $rows = [];
    for ($index = $headerRow + 1; $index < count($allRows); $index++) {
        $values = $allRows[$index];
        $line = $index + 1;
        if ($values === [null] || $values === []) {
            continue;
        }
        if (count($values) > count($headers)) {
            throw new InvalidArgumentException($format . " row " . $line . " has more values than the header.");
        }
        if (count($values) < count($headers)) {
            $values = array_pad($values, count($headers), "");
        }
        $rows[] = ["line" => $line, "values" => array_map(
            static fn ($value): string => trim((string) $value),
            $values
        )];
        if (count($rows) > $maximumRows) {
            throw new InvalidArgumentException($format . " files may contain at most " . $maximumRows . " data rows.");
        }
    }
    if ($rows === []) {
        throw new InvalidArgumentException("The " . $format . " file does not contain any data rows.");
    }

    return ["headers" => $headers, "rows" => $rows];
}

function read_workbook_entry(ZipArchive $workbook, string $name, int $maximumBytes = 15 * 1024 * 1024): string
{
    $index = $workbook->locateName($name);
    if ($index === false) {
        throw new InvalidArgumentException("This Excel workbook is missing required worksheet data.");
    }
    $stat = $workbook->statIndex($index);
    if (!is_array($stat) || ($stat["size"] ?? 0) > $maximumBytes) {
        throw new InvalidArgumentException("This Excel workbook contains an oversized worksheet.");
    }
    $stream = $workbook->getStream($name);
    if ($stream === false) {
        throw new InvalidArgumentException("This Excel workbook could not be read.");
    }
    $contents = stream_get_contents($stream, $maximumBytes + 1);
    fclose($stream);
    if (!is_string($contents) || strlen($contents) > $maximumBytes) {
        throw new InvalidArgumentException("This Excel workbook contains an oversized worksheet.");
    }

    return $contents;
}

function load_workbook_xml(string $contents): DOMDocument
{
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try {
        if (!$document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS)) {
            throw new InvalidArgumentException("This Excel workbook contains invalid XML.");
        }
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }

    return $document;
}

function xpath_literal(string $value): string
{
    if (!str_contains($value, "'")) {
        return "'" . $value . "'";
    }
    if (!str_contains($value, '"')) {
        return '"' . $value . '"';
    }
    return "concat('" . str_replace("'", "',\"'\",'", $value) . "')";
}

function workbook_date_styles(DOMDocument $document): array
{
    $xpath = new DOMXPath($document);
    $customFormats = [];
    $formatNodes = $xpath->query("//*[local-name()='numFmts']/*[local-name()='numFmt']");
    if ($formatNodes !== false) {
        foreach ($formatNodes as $formatNode) {
            $customFormats[(int) $formatNode->getAttribute("numFmtId")] = $formatNode->getAttribute("formatCode");
        }
    }

    $dateFormats = array_fill_keys([14, 15, 16, 17, 18, 19, 20, 21, 22, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 45, 46, 47, 50, 51, 52, 53, 54, 55, 56, 57, 58], true);
    $cellFormats = $xpath->query("//*[local-name()='cellXfs']/*[local-name()='xf']");
    $styles = [];
    if ($cellFormats !== false) {
        foreach ($cellFormats as $index => $cellFormat) {
            $formatId = (int) $cellFormat->getAttribute("numFmtId");
            $formatCode = $customFormats[$formatId] ?? "";
            $formatCode = preg_replace('/"[^"]*"|\\\\.|\\[[^]]*\\]/', "", $formatCode);
            $styles[$index] = isset($dateFormats[$formatId])
                || preg_match("/(?:y{1,4}|d{1,4}|h{1,2}|s{1,2})/i", (string) $formatCode) === 1;
        }
    }

    return $styles;
}

function normalize_import_header(string $header): string
{
    return strtolower((string) preg_replace("/[^a-z0-9]/i", "", $header));
}

function normalize_import_date(string $value): ?string
{
    foreach (["!Y-m-d", "!n/j/Y", "!n/j/y", "!m/d/Y", "!m/d/y"] as $format) {
        $parsed = DateTimeImmutable::createFromFormat($format, $value);
        $errors = DateTimeImmutable::getLastErrors();
        $displayFormat = ltrim($format, "!");
        if (
            $parsed !== false &&
            ($errors === false || ($errors["warning_count"] === 0 && $errors["error_count"] === 0)) &&
            $parsed->format($displayFormat) === $value
        ) {
            return $parsed->format("Y-m-d");
        }
    }

    return null;
}

function import_csv_error(int $status, string $message, array $details = []): void
{
    http_response_code($status);
    echo json_encode([
        "success" => false,
        "message" => $message,
        ...$details
    ], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function require_import_csrf_token(): void
{
    $expected = $_SESSION["csv_import_token"] ?? null;
    $submitted = $_POST["csrf_token"] ?? null;
    if (
        !is_string($expected) ||
        !is_string($submitted) ||
        !hash_equals($expected, $submitted)
    ) {
        import_csv_error(403, "Refresh the page and try the import again.");
    }
}

function require_transactional_table(PDO $pdo, string $table): void
{
    $statement = $pdo->prepare(
        "SELECT ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
    );
    $statement->execute([$table]);
    if (strtolower((string) $statement->fetchColumn()) !== "innodb") {
        import_csv_error(409, "CSV import requires the " . $table . " table to use InnoDB so the import can be rolled back safely.");
    }
}
