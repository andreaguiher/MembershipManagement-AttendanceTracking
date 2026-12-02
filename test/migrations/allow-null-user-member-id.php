<?php

require_once dirname(__DIR__) . "/auth.php";
require_authenticated_user();
require_once dirname(__DIR__) . "/db.php";
if (!can_manage_database_migrations($pdo)) {
    http_response_code(403);
    exit("Only Admin and Power Users can run database migrations.");
}

header("Content-Type: text/html; charset=utf-8");
header("Cache-Control: no-store");

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["member_id_migration_token"])) {
    $_SESSION["member_id_migration_token"] = bin2hex(random_bytes(32));
}

$message = "";
$isError = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["token"] ?? "";
    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["member_id_migration_token"], $submittedToken)
    ) {
        http_response_code(400);
        $message = "The migration request could not be verified. Reload the page and try again.";
        $isError = true;
    } else {
        try {
            $columnStatement = $pdo->query(
                "SELECT IS_NULLABLE
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                    AND TABLE_NAME = 'User'
                    AND COLUMN_NAME = 'member_id'"
            );
            $isNullable = $columnStatement->fetchColumn();

            if ($isNullable === false) {
                throw new RuntimeException("The User.member_id column was not found.");
            }

            if ($isNullable === "YES") {
                $message = "User.member_id already allows NULL. No change was needed.";
            } else {
                $tableStatement = $pdo->query("SHOW CREATE TABLE `User`");
                $tableDefinition = $tableStatement->fetch(PDO::FETCH_NUM)[1] ?? "";
                $matched = preg_match(
                    '/^[ \t]*`member_id`[ \t]+(.*?)[ \t]*,?[ \t]*$/mi',
                    $tableDefinition,
                    $columnMatch
                );

                if ($matched !== 1) {
                    throw new RuntimeException(
                        "Could not safely read the User.member_id column definition."
                    );
                }

                $columnDefinition = rtrim($columnMatch[1], " \t,");
                $nullableDefinition = preg_replace(
                    '/\bNOT\s+NULL\b/i',
                    "NULL",
                    $columnDefinition,
                    1,
                    $replacements
                );

                if ($replacements !== 1 || !is_string($nullableDefinition)) {
                    throw new RuntimeException(
                        "Could not safely update the User.member_id nullability."
                    );
                }

                $pdo->exec(
                    "ALTER TABLE `User` MODIFY COLUMN `member_id` " . $nullableDefinition
                );
                $message = "Migration complete. User.member_id now allows NULL; its type and foreign key were preserved.";
            }
        } catch (Throwable $exception) {
            error_log("Unable to make User.member_id nullable: " . $exception);
            http_response_code(500);
            $message = $exception->getMessage();
            $isError = true;
        }
    }
}

$escapedMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
$escapedToken = htmlspecialchars(
    $_SESSION["member_id_migration_token"],
    ENT_QUOTES | ENT_SUBSTITUTE,
    "UTF-8"
);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Allow unlinked user accounts</title>
</head>
<body>
  <main>
    <h1>Allow unlinked user accounts</h1>
    <p>This one-time migration changes <code>User.member_id</code> to allow NULL. It preserves the existing column type and foreign key.</p>
    <?php if ($message !== ""): ?>
      <p role="status" style="color: <?= $isError ? "#a00" : "#075b37" ?>"><?= $escapedMessage ?></p>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="token" value="<?= $escapedToken ?>">
      <button type="submit">Run migration</button>
    </form>
  </main>
</body>
</html>
