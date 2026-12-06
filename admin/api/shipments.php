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

$email = tsa_env("SHIPROCKET_EMAIL", "");
$password = tsa_env("SHIPROCKET_PASSWORD", "");
$pickupPincode = tsa_env("SHIPROCKET_PICKUP_PINCODE", "");
$baseUrl = rtrim((string)tsa_env("SHIPROCKET_BASE_URL", "https://apiv2.shiprocket.in/v1/external"), "/");
if (!$email || !$password || !$pickupPincode) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Shipping provider credentials are not configured."]);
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
    $orderStmt = $pdo->prepare(
        "SELECT o.id, o.order_number, o.total_amount, o.payment_status,
                a.full_name, a.phone, a.house_no, a.street, a.city, a.state, a.pincode
         FROM orders o
         JOIN addresses a ON a.id = o.address_id
         WHERE o.id = ?"
    );
    $orderStmt->execute([(int)$orderId]);
    $order = $orderStmt->fetch();
    if (!$order) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Order not found."]);
        exit;
    }

    $itemsStmt = $pdo->prepare(
        "SELECT product_name, quantity, subtotal FROM order_items WHERE order_id = ?"
    );
    $itemsStmt->execute([(int)$orderId]);
    $items = $itemsStmt->fetchAll();
    if (!$items) {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "The order has no shipment items."]);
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

    $orderItems = [];
    foreach ($items as $item) {
        $orderItems[] = [
            "name" => $item["product_name"],
            "sku" => "TSA-" . (string)$orderId,
            "units" => (int)$item["quantity"],
            "selling_price" => (float)$item["subtotal"] / max(1, (int)$item["quantity"]),
        ];
    }

    $payload = [
        "order_id" => $order["order_number"],
        "order_date" => date("Y-m-d"),
        "pickup_location" => "Primary",
        "billing_customer_name" => $order["full_name"],
        "billing_last_name" => "",
        "billing_address" => trim($order["house_no"] . " " . $order["street"]),
        "billing_city" => $order["city"],
        "billing_pincode" => $order["pincode"],
        "billing_state" => $order["state"],
        "billing_country" => "India",
        "billing_email" => "",
        "billing_phone" => $order["phone"],
        "shipping_is_billing" => true,
        "order_items" => $orderItems,
        "payment_method" => $order["payment_status"] === "paid" ? "Prepaid" : "COD",
        "sub_total" => (float)$order["total_amount"],
        "length" => 20,
        "breadth" => 15,
        "height" => 10,
        "weight" => 0.5,
    ];

    $ch = curl_init($baseUrl . "/orders/create/adhoc");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $auth["token"],
            "Content-Type: application/json",
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $createRaw = curl_exec($ch);
    $createCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $create = json_decode((string)$createRaw, true);
    if (!$createRaw || $createCode < 200 || $createCode >= 300 || empty($create["shipment_id"])) {
        http_response_code(502);
        echo json_encode(["success" => false, "message" => "Shipment creation failed."]);
        exit;
    }

    $pdo->beginTransaction();
    $shipmentStmt = $pdo->prepare(
        "INSERT INTO shipments
         (order_id, provider, provider_order_id, shipment_id, awb_code, courier_name, tracking_url, status)
         VALUES (?, 'shiprocket', ?, ?, ?, ?, ?, 'created')"
    );
    $shipmentStmt->execute([
        (int)$orderId,
        $create["order_id"] ?? null,
        $create["shipment_id"] ?? null,
        $create["awb_code"] ?? null,
        $create["courier_name"] ?? null,
        $create["tracking_url"] ?? null,
    ]);

    $updateOrder = $pdo->prepare(
        "UPDATE orders SET shipping_status = 'created', shipping_tracking_id = ?, shipping_courier = ?, order_status = 'packed' WHERE id = ?"
    );
    $updateOrder->execute([
        $create["awb_code"] ?? null,
        $create["courier_name"] ?? null,
        (int)$orderId,
    ]);
    $pdo->commit();

    $customerEmail = $pdo->prepare("SELECT u.email FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?");
    $customerEmail->execute([(int)$orderId]);
    $email = trim((string)($customerEmail->fetchColumn() ?: ""));
    if ($email !== "") {
        tsa_queue_notification(
            $pdo,
            null,
            "email",
            $email,
            "TSA Shop shipment created",
            "Shipment created for order #" . $order["order_number"] . ". Tracking: " . ($create["awb_code"] ?? "Pending")
        );
    }

    echo json_encode([
        "success" => true,
        "message" => "Shipment created.",
        "shipment" => $create,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    tsa_log_error("shiprocket_create_shipment", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Shipment could not be created."]);
}
