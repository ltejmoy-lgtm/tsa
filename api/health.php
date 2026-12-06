<?php

require_once __DIR__ . "/../config/helpers.php";
require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json; charset=UTF-8");
$ok = $db_connected && $pdo !== null;

http_response_code($ok ? 200 : 503);
echo json_encode([
    "status" => $ok ? "ok" : "unavailable",
    "timestamp" => gmdate("c"),
]);
