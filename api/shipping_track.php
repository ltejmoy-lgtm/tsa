<?php

require_once __DIR__ . "/../config/helpers.php";
tsa_start_secure_session();
header("Content-Type: application/json; charset=UTF-8");

$awb = trim((string)($_GET["awb"] ?? ""));
if (!preg_match('/^[A-Za-z0-9_-]{6,150}$/', $awb)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "A valid tracking number is required."]);
    exit;
}

$email = tsa_env("SHIPROCKET_EMAIL", "");
$password = tsa_env("SHIPROCKET_PASSWORD", "");
$baseUrl = rtrim((string)tsa_env("SHIPROCKET_BASE_URL", "https://apiv2.shiprocket.in/v1/external"), "/");
if (!$email || !$password) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Shipping tracking is not configured."]);
    exit;
}

$ch = curl_init($baseUrl . "/auth/login");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(["email" => $email, "password" => $password]),
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
]);
$authRaw = curl_exec($ch);
$authCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$auth = json_decode((string)$authRaw, true);
if (!$authRaw || $authCode < 200 || $authCode >= 300 || empty($auth["token"])) {
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Shipping provider authentication failed."]);
    exit;
}

$ch = curl_init($baseUrl . "/courier/track/awb/" . rawurlencode($awb));
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => ["Authorization: Bearer " . $auth["token"]],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
]);
$trackingRaw = curl_exec($ch);
$trackingCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$tracking = json_decode((string)$trackingRaw, true);
if (!$trackingRaw || $trackingCode < 200 || $trackingCode >= 300) {
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Tracking data could not be loaded."]);
    exit;
}

echo json_encode([
    "success" => true,
    "awb" => $awb,
    "tracking" => $tracking,
]);
