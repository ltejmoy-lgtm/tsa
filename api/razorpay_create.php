<?php

require_once __DIR__ . "/../config/helpers.php";
tsa_start_secure_session();
header("Content-Type: application/json; charset=UTF-8");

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

require_once __DIR__ . "/../config/database.php";
$keyId = tsa_env("RAZORPAY_KEY_ID", "");
$keySecret = tsa_env("RAZORPAY_KEY_SECRET", "");
if (!$keyId || !$keySecret) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Online payments are not configured."]);
    exit;
}
if (!$db_connected || !$pdo) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Database service unavailable."]);
    exit;
}

$data = json_decode((string)file_get_contents("php://input"), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid JSON payload."]);
    exit;
}

$name = trim((string)($data["customerName"] ?? ""));
$phone = trim((string)($data["customerPhone"] ?? ""));
$pin = trim((string)($data["customerPin"] ?? ""));
$city = trim((string)($data["customerCity"] ?? ""));
$state = trim((string)($data["customerState"] ?? ""));
$house = trim((string)($data["customerHouse"] ?? ""));
$address = trim((string)($data["customerAddress"] ?? ""));
$cart = $data["cart"] ?? [];
$deliveryMethod = ($data["deliveryMethod"] ?? "standard") === "fast" ? "fast" : "standard";
$paymentMethod = trim((string)($data["paymentMethod"] ?? ""));

if ($name === "" || !preg_match('/^[0-9]{10}$/', $phone) ||
    !preg_match('/^[0-9]{6}$/', $pin) || $city === "" || $state === "" ||
    $house === "" || $address === "" || !is_array($cart) || !$cart ||
    !in_array($paymentMethod, ["UPI", "Credit / Debit Card"], true)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please provide complete and valid checkout details."]);
    exit;
}

try {
    $pdo->beginTransaction();
    $normalized = [];
    foreach ($cart as $item) {
        if (!is_array($item)) throw new RuntimeException("INVALID_CART");
        $id = filter_var($item["id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
        $qty = filter_var($item["qty"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 99]]);
        if (!$id || !$qty) throw new RuntimeException("INVALID_CART");
        $normalized[(int)$id] = ($normalized[(int)$id] ?? 0) + (int)$qty;
        if ($normalized[(int)$id] > 99) throw new RuntimeException("INVALID_CART");
    }
    if (!$normalized || count($normalized) > 50) throw new RuntimeException("INVALID_CART");

    $subtotal = 0.0;
    $items = [];
    $productStmt = $pdo->prepare("SELECT id, name, price, stock, status FROM products WHERE id = ? FOR UPDATE");
    $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND status = 'active' AND stock >= ?");
    foreach ($normalized as $productId => $quantity) {
        $productStmt->execute([$productId]);
        $product = $productStmt->fetch();
        if (!$product || $product["status"] !== "active") throw new RuntimeException("PRODUCT_UNAVAILABLE");
        if ((int)$product["stock"] < $quantity) throw new RuntimeException("INSUFFICIENT_STOCK");
        $price = (float)$product["price"];
        $items[] = [
            "id" => (int)$product["id"],
            "name" => (string)$product["name"],
            "price" => $price,
            "qty" => $quantity,
            "subtotal" => $price * $quantity,
        ];
        $subtotal += $price * $quantity;
        $stockStmt->execute([$quantity, $productId, $quantity]);
        if ($stockStmt->rowCount() !== 1) throw new RuntimeException("INSUFFICIENT_STOCK");
    }

    $deliveryCharge = $deliveryMethod === "fast" ? 99.0 : ($subtotal >= 499.0 ? 0.0 : 49.0);
    $total = $subtotal + $deliveryCharge;
    $userId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;

    $addressStmt = $pdo->prepare(
        "INSERT INTO addresses (user_id, full_name, phone, house_no, street, city, state, pincode)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $addressStmt->execute([$userId, $name, $phone, $house, $address, $city, $state, $pin]);
    $addressId = $pdo->lastInsertId();

    $orderNumber = "TSA" . strtoupper(substr(uniqid(), -6)) . rand(10, 99);
    $orderStmt = $pdo->prepare(
        "INSERT INTO orders
         (user_id, address_id, order_number, subtotal, delivery_charge, total_amount,
          payment_method, payment_status, order_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'confirmed')"
    );
    $orderStmt->execute([$userId, $addressId, $orderNumber, $subtotal, $deliveryCharge, $total, $paymentMethod]);
    $localOrderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        "INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($items as $item) {
        $itemStmt->execute([$localOrderId, $item["id"], $item["name"], $item["price"], $item["qty"], $item["subtotal"]]);
    }

    $gatewayPayload = json_encode([
        "amount" => (int)round($total * 100),
        "currency" => "INR",
        "receipt" => $orderNumber,
        "notes" => ["local_order_id" => (string)$localOrderId]
    ]);
    $ch = curl_init("https://api.razorpay.com/v1/orders");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $gatewayPayload,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_USERPWD => $keyId . ":" . $keySecret,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    $gatewayRaw = curl_exec($ch);
    $gatewayHttp = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($gatewayRaw === false || $gatewayHttp < 200 || $gatewayHttp >= 300) {
        curl_close($ch);
        throw new RuntimeException("GATEWAY_ERROR");
    }
    curl_close($ch);
    $gateway = json_decode((string)$gatewayRaw, true);
    if (!is_array($gateway) || empty($gateway["id"])) throw new RuntimeException("GATEWAY_ERROR");

    $paymentStmt = $pdo->prepare(
        "INSERT INTO payments
         (order_id, gateway_order_id, payment_method, amount, currency, status)
         VALUES (?, ?, ?, ?, 'INR', 'pending')"
    );
    $paymentStmt->execute([$localOrderId, $gateway["id"], $paymentMethod, $total]);

    $historyStmt = $pdo->prepare(
        "INSERT INTO order_status_history
         (order_id, order_status, payment_status, note, changed_by_user_id)
         VALUES (?, 'confirmed', 'pending', 'Online payment initiated', ?)"
    );
    $historyStmt->execute([$localOrderId, $userId]);

    $pdo->commit();
    echo json_encode([
        "success" => true,
        "key_id" => $keyId,
        "gateway_order_id" => $gateway["id"],
        "local_order_id" => $localOrderId,
        "amount" => (int)round($total * 100),
        "currency" => "INR",
        "order_number" => $orderNumber,
        "customer_name" => $name,
        "customer_phone" => $phone,
    ]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $messages = [
        "INVALID_CART" => "The cart contains invalid items or quantities.",
        "PRODUCT_UNAVAILABLE" => "One or more products are no longer available.",
        "INSUFFICIENT_STOCK" => "One or more products do not have enough stock.",
        "GATEWAY_ERROR" => "The payment provider could not be reached.",
    ];
    $code = in_array($e->getMessage(), ["INVALID_CART", "PRODUCT_UNAVAILABLE", "INSUFFICIENT_STOCK"], true) ? 422 : 502;
    http_response_code($code);
    echo json_encode(["success" => false, "message" => $messages[$e->getMessage()] ?? "Payment could not be started."]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    tsa_log_error("razorpay_create", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Payment could not be started."]);
}
