<?php

require_once __DIR__ . "/config/helpers.php";
tsa_load_env();

$host = tsa_env("DB_HOST", "localhost");
$user = tsa_env("DB_USER", "root");
$password = tsa_env("DB_PASSWORD", "");
$database = tsa_env("DB_NAME", "tsa_shop");

$conn = mysqli_init();

mysqli_report(MYSQLI_REPORT_OFF);

if (!@mysqli_real_connect($conn, $host, $user, $password, $database)) {
    $conn = null;
}

if ($conn) {
    mysqli_set_charset($conn, "utf8mb4");
}
