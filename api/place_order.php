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
    echo json_encode(["success" => false, "message" => "Invalid security token. Refresh and try again."]);
    exit;
}

require_once __DIR__ . "/../config/database.php";

if (!$db_connected || !$pdo) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Database service unavailable."]);
    exit;
}

$inputRaw = file_get_contents("php://input");
$data = json_decode((string)$inputRaw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid JSON payload."]);
    exit;
}

$customerName = trim((string)($data["customerName"] ?? ""));
$customerPhone = trim((string)($data["customerPhone"] ?? ""));
$customerPin = trim((string)($data["customerPin"] ?? ""));
$customerCity = trim((string)($data["customerCity"] ?? ""));
$customerState = trim((string)($data["customerState"] ?? ""));
$customerHouse = trim((string)($data["customerHouse"] ?? ""));
$customerAddress = trim((string)($data["customerAddress"] ?? ""));
$deliveryMethod = trim((string)($data["deliveryMethod"] ?? "standard"));
$paymentMethod = trim((string)($data["paymentMethod"] ?? "Cash on Delivery"));
$cartItems = $data["cart"] ?? [];

if ($customerName === "" || $customerPhone === "" || $customerPin === "" ||
    $customerCity === "" || $customerState === "" || $customerHouse === "" ||
    $customerAddress === "" || !is_array($cartItems) || count($cartItems) === 0) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please provide complete delivery details and at least one item."]);
    exit;
}

if (!preg_match('/^[0-9]{10}$/', $customerPhone) || !preg_match('/^[0-9]{6}$/', $customerPin)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Please provide a valid 10-digit phone and 6-digit pincode."]);
    exit;
}

if (!in_array($deliveryMethod, ["standard", "fast"], true)) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Invalid delivery method."]);
    exit;
}

if ($paymentMethod !== "Cash on Delivery") {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Online payments are not available yet. Please use Cash on Delivery."]);
    exit;
}

try {
    $pdo->beginTransaction();

    // Guest orders stay unassigned. Never match a guest account by phone.
    $userId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;

    $normalizedCart = [];
    foreach ($cartItems as $item) {
        if (!is_array($item)) {
            throw new RuntimeException("INVALID_CART");
        }
        $productId = filter_var($item["id"] ?? null, FILTER_VALIDATE_INT, [
            "options" => ["min_range" => 1]
        ]);
        $quantity = filter_var($item["qty"] ?? null, FILTER_VALIDATE_INT, [
            "options" => ["min_range" => 1, "max_range" => 99]
        ]);
        if (!$productId || !$quantity) {
            throw new RuntimeException("INVALID_CART");
        }
        $id = (int)$productId;
        $qty = (int)$quantity;
        $normalizedCart[$id] = ($normalizedCart[$id] ?? 0) + $qty;
        if ($normalizedCart[$id] > 99) {
            throw new RuntimeException("INVALID_CART");
        }
    }
    if (count($normalizedCart) > 50) {
        throw new RuntimeException("INVALID_CART");
    }

    $subtotal = 0.0;
    $validatedItems = [];
    $productStmt = $pdo->prepare(
        "SELECT id, name, price, stock, status FROM products WHERE id = ? FOR UPDATE"
    );
    $stockStmt = $pdo->prepare(
        "UPDATE products SET stock = stock - ? WHERE id = ? AND status = 'active' AND stock >= ?"
    );

    foreach ($normalizedCart as $productId => $quantity) {
        $productStmt->execute([$productId]);
        $product = $productStmt->fetch();
        if (!$product || $product["status"] !== "active") {
            throw new RuntimeException("PRODUCT_UNAVAILABLE");
        }
        if ((int)$product["stock"] < $quantity) {
            throw new RuntimeException("INSUFFICIENT_STOCK");
        }

        $price = (float)$product["price"];
        $lineSubtotal = $price * $quantity;
        $subtotal += $lineSubtotal;
        $validatedItems[] = [
            "id" => (int)$product["id"],
            "name" => (string)$product["name"],
            "price" => $price,
            "qty" => $quantity,
            "subtotal" => $lineSubtotal,
        ];

        $stockStmt->execute([$quantity, $productId, $quantity]);
        if ($stockStmt->rowCount() !== 1) {
            throw new RuntimeException("INSUFFICIENT_STOCK");
        }
    }

    $addrStmt = $pdo->prepare(
        "INSERT INTO addresses (user_id, full_name, phone, house_no, street, city, state, pincode)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $addrStmt->execute([
        $userId,
        $customerName,
        $customerPhone,
        $customerHouse,
        $customerAddress,
        $customerCity,
        $customerState,
        $customerPin
    ]);
    $addressId = $pdo->lastInsertId();

    $deliveryCharge = ($deliveryMethod === "fast") ? 99.00 : (($subtotal >= 499.00) ? 0.00 : 49.00);
    $totalAmount = $subtotal + $deliveryCharge;
    $orderNumber = "TSA" . strtoupper(substr(uniqid(), -6)) . rand(10, 99);

    $orderStmt = $pdo->prepare(
        "INSERT INTO orders
         (user_id, address_id, order_number, subtotal, delivery_charge, total_amount,
          payment_method, payment_status, order_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'confirmed')"
    );
    $orderStmt->execute([
        $userId,
        $addressId,
        $orderNumber,
        $subtotal,
        $deliveryCharge,
        $totalAmount,
        $paymentMethod
    ]);
    $orderId = $pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        "INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($validatedItems as $item) {
        $itemStmt->execute([
            $orderId,
            $item["id"],
            $item["name"],
            $item["price"],
            $item["qty"],
            $item["subtotal"]
        ]);
    }

    $historyStmt = $pdo->prepare(
        "INSERT INTO order_status_history
         (order_id, order_status, payment_status, note, changed_by_user_id)
         VALUES (?, 'confirmed', 'pending', 'Order placed', ?)"
    );
    $historyStmt->execute([$orderId, $userId]);

    $pdo->commit();

    $email = isset($_SESSION["user_email"]) ? trim((string)$_SESSION["user_email"]) : "";
    if ($email !== "") {
        tsa_queue_notification(
            $pdo,
            $userId,
            "email",
            $email,
            "TSA Shop order " . $orderNumber,
            "Thank you for your order. Your order " . $orderNumber . " is confirmed. Total: INR " . number_format($totalAmount, 2)
        );
    }
    tsa_queue_notification(
        $pdo,
        $userId,
        "sms",
        $customerPhone,
        null,
        "TSA Shop: Order " . $orderNumber . " confirmed. Total INR " . number_format($totalAmount, 2)
    );

    $days = ($deliveryMethod === "fast") ? 2 : 5;
    $deliveryDate = new DateTime();
    $deliveryDate->modify("+{$days} days");

    echo json_encode([
        "success" => true,
        "order_id" => $orderId,
        "order_number" => $orderNumber,
        "total" => $totalAmount,
        "payment" => $paymentMethod,
        "delivery_date" => $deliveryDate->format("d M Y"),
        "message" => "Order placed successfully."
    ]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $messages = [
        "INVALID_CART" => "The cart contains invalid items or quantities.",
        "PRODUCT_UNAVAILABLE" => "One or more products are no longer available.",
        "INSUFFICIENT_STOCK" => "One or more products do not have enough stock.",
    ];
    http_response_code(422);
    echo json_encode([
        "success" => false,
        "message" => $messages[$e->getMessage()] ?? "The order could not be placed.",
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    tsa_log_error("place_order", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "The order could not be placed. Please try again."]);
}
