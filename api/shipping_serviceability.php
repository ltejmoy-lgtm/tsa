<?php

require_once __DIR__ . "/../config/helpers.php";
header("Content-Type: application/json; charset=UTF-8");

$pincode = trim((string)($_GET["pincode"] ?? ""));
if (!preg_match('/^[0-9]{6}$/', $pincode)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please provide a valid 6-digit pincode."]);
    exit;
}

$email = tsa_env("SHIPROCKET_EMAIL", "");
$password = tsa_env("SHIPROCKET_PASSWORD", "");
$pickupPincode = tsa_env("SHIPROCKET_PICKUP_PINCODE", "");
$baseUrl = rtrim((string)tsa_env("SHIPROCKET_BASE_URL", "https://apiv2.shiprocket.in/v1/external"), "/");
if (!$email || !$password || !$pickupPincode) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Shipping serviceability is not configured."]);
    exit;
}

function tsa_shiprocket_request(string $url, string $method, array $headers, ?array $payload = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }
    $raw = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [(bool)$raw, $httpCode, $raw === false ? null : json_decode((string)$raw, true)];
}

[$authOk, $authCode, $auth] = tsa_shiprocket_request(
    $baseUrl . "/auth/login",
    "POST",
    ["Content-Type: application/json"],
    ["email" => $email, "password" => $password]
);
if (!$authOk || $authCode < 200 || $authCode >= 300 || empty($auth["token"])) {
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Shipping provider authentication failed."]);
    exit;
}

$weight = max(0.1, (float)($_GET["weight"] ?? 0.5));
$url = $baseUrl . "/courier/serviceability/?pickup_postcode=" . rawurlencode($pickupPincode)
    . "&delivery_postcode=" . rawurlencode($pincode)
    . "&weight=" . rawurlencode((string)$weight)
    . "&cod=0";
[$serviceOk, $serviceCode, $service] = tsa_shiprocket_request(
    $url,
    "GET",
    ["Authorization: Bearer " . $auth["token"], "Content-Type: application/json"]
);
if (!$serviceOk || $serviceCode < 200 || $serviceCode >= 300) {
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Delivery serviceability could not be checked."]);
    exit;
}

$couriers = $service["data"]["available_courier_companies"] ?? [];
if (!is_array($couriers) || !$couriers) {
    http_response_code(404);
    echo json_encode(["success" => false, "serviceable" => false, "message" => "Delivery is not available for this pincode."]);
    exit;
}

$courier = $couriers[0];
foreach ($couriers as $candidate) {
    if (!empty($candidate["courier_name"]) && (float)($candidate["rate"] ?? 999999) <
        (float)($courier["rate"] ?? 999999)) {
        $courier = $candidate;
    }
}

$deliveryDays = (int)($courier["etd"] ?? $courier["estimated_delivery_days"] ?? 5);
if ($deliveryDays < 1) $deliveryDays = 5;
echo json_encode([
    "success" => true,
    "serviceable" => true,
    "pincode" => $pincode,
    "courier" => $courier["courier_name"] ?? null,
    "delivery_days" => $deliveryDays,
    "rate" => isset($courier["rate"]) ? (float)$courier["rate"] : null,
]);
