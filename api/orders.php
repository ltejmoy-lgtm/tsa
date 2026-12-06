<?php

require_once __DIR__ . "/../config/helpers.php";
tsa_start_secure_session();

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/database.php";

if (!$db_connected || !$pdo) {
    echo json_encode([
        "success" => false,
        "message" => "Database offline",
        "orders" => []
    ]);
    exit;
}

$userId = $_SESSION["user_id"] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Please sign in to view your orders.", "orders" => []]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT o.*, a.full_name, a.city, a.state
        FROM orders o
        LEFT JOIN addresses a ON o.address_id = a.id
        WHERE o.user_id = ?
        ORDER BY o.id DESC
    ");
    $stmt->execute([$userId]);

    $orders = $stmt->fetchAll();

    // Fetch items for each order
    $itemStmt = $pdo->prepare("
        SELECT oi.*, p.image
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");

    foreach ($orders as &$order) {
        $itemStmt->execute([$order["id"]]);
        $order["items"] = $itemStmt->fetchAll();
    }

    echo json_encode([
        "success" => true,
        "count" => count($orders),
        "orders" => $orders
    ]);

} catch (PDOException $e) {
    tsa_log_error("fetch_orders", $e);
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Orders could not be loaded.",
        "orders" => []
    ]);
}
