<?php

require_once __DIR__ . "/helpers.php";
tsa_load_env();

$host = tsa_env("DB_HOST", "localhost");
$dbname = tsa_env("DB_NAME", "tsa_shop");
$username = tsa_env("DB_USER", "root");
$password = tsa_env("DB_PASSWORD", "");

$pdo = null;
$db_connected = false;
$db_error = null;

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $db_connected = true;
} catch (PDOException $e) {
    $pdo = null;
    $db_connected = false;
    tsa_log_error("database_connection", $e);
    $db_error = null;
}

function get_db_connection() {
    global $pdo;
    return $pdo;
}