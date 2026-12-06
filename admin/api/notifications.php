<?php

require_once __DIR__ . "/../../config/helpers.php";
require_once __DIR__ . "/../../config/database.php";
tsa_start_secure_session();
header("Content-Type: application/json; charset=UTF-8");
tsa_require_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed."]);
    exit;
}
if (!tsa_verify_api_csrf()) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Invalid security token."]);
    exit;
}
if (!$db_connected || !$pdo) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Database service unavailable."]);
    exit;
}

$sent = tsa_send_queued_notifications($pdo);
$counts = $pdo->query(
    "SELECT status, COUNT(*) AS total
     FROM notifications
     GROUP BY status"
)->fetchAll();

echo json_encode([
    "success" => true,
    "sent" => $sent,
    "counts" => $counts,
]);
