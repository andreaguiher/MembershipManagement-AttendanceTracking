<?php

$host = "Mysql.finance.messiahhbg.org";
$dbname = "finance_messiahhbg_org";
$username = "financemessiahhb";
$password = "XS8vP9Nc";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
