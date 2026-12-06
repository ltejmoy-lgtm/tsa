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

$keyId = tsa_env("RAZORPAY_KEY_ID", "");
$keySecret = tsa_env("RAZORPAY_KEY_SECRET", "");
if (!$keyId || !$keySecret || !$db_connected || !$pdo) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Refund service unavailable."]);
    exit;
}

$data = json_decode((string)file_get_contents("php://input"), true);
$orderId = filter_var($data["order_id"] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "A valid order is required."]);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT p.payment_id, p.amount, p.refunded_amount
         FROM payments p JOIN orders o ON o.id = p.order_id
         WHERE p.order_id = ? AND p.status = 'success' FOR UPDATE"
    );
    $stmt->execute([(int)$orderId]);
    $payment = $stmt->fetch();
    if (!$payment || !$payment["payment_id"]) {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "No refundable successful payment was found."]);
        exit;
    }

    $remaining = (float)$payment["amount"] - (float)$payment["refunded_amount"];
    if ($remaining <= 0) {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "The payment is already fully refunded."]);
        exit;
    }
    $refundAmount = isset($data["amount"])
        ? filter_var($data["amount"], FILTER_VALIDATE_FLOAT)
        : $remaining;
    if ($refundAmount === false || (float)$refundAmount <= 0 || (float)$refundAmount > $remaining) {
        http_response_code(422);
        echo json_encode(["success" => false, "message" => "Refund amount is invalid."]);
        exit;
    }

    $payload = json_encode(["amount" => (int)round(((float)$refundAmount) * 100)]);
    $ch = curl_init("https://api.razorpay.com/v1/payments/" . rawurlencode($payment["payment_id"]) . "/refund");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_USERPWD => $keyId . ":" . $keySecret,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    $raw = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $http < 200 || $http >= 300) {
        http_response_code(502);
        echo json_encode(["success" => false, "message" => "The refund provider request failed."]);
        exit;
    }

    echo json_encode(["success" => true, "message" => "Refund requested.", "provider_response" => json_decode((string)$raw, true)]);
} catch (Throwable $e) {
    tsa_log_error("admin_refund", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "The refund could not be requested."]);
}
