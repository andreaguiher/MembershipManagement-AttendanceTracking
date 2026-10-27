<?php

function read_import_csv(
    array $upload,
    int $maximumRows = 500,
    bool $allowUnlabeledColumns = false,
    bool $detectAttendanceHeader = false
): array
{
    if (($upload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException("Choose a CSV file to continue.");
    }
    if (($upload["size"] ?? 0) > 2 * 1024 * 1024) {
        throw new InvalidArgumentException("CSV files must be 2 MB or smaller.");
    }

    $stream = fopen((string) $upload["tmp_name"], "rb");
    if ($stream === false) {
        throw new RuntimeException("Unable to read the uploaded CSV file.");
    }

    try {
        $allRows = [];
        while (($row = fgetcsv($stream, null, ",", "\"", "")) !== false) {
            $allRows[] = $row;
        }
        if ($allRows === []) {
            throw new InvalidArgumentException("The CSV file must include a header row.");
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
        $headers = $allRows[$headerRow];
        if (!is_array($headers) || $headers === []) {
            throw new InvalidArgumentException("The CSV file must include a header row.");
        }
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', "", (string) $headers[0]);
        $headers = array_map(static fn ($header): string => trim((string) $header), $headers);
        if (
            !$allowUnlabeledColumns &&
            (in_array("", $headers, true) || count(array_unique(array_map("strtolower", $headers))) !== count($headers))
        ) {
            throw new InvalidArgumentException("CSV column names must be non-empty and unique.");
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
            if (count($values) !== count($headers)) {
                throw new InvalidArgumentException("CSV row " . $line . " has a different number of values than the header.");
            }
            $rows[] = ["line" => $line, "values" => array_map(
                static fn ($value): string => trim((string) $value),
                $values
            )];
            if (count($rows) > $maximumRows) {
                throw new InvalidArgumentException("CSV files may contain at most " . $maximumRows . " data rows.");
            }
        }
        if ($rows === []) {
            throw new InvalidArgumentException("The CSV file does not contain any data rows.");
        }

        return ["headers" => $headers, "rows" => $rows];
    } finally {
        fclose($stream);
    }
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
