<?php

require_once __DIR__ . "/../../config/helpers.php";
require_once __DIR__ . "/../../config/database.php";
tsa_start_secure_session();
header("Content-Type: application/json; charset=UTF-8");

tsa_require_admin();

if (!$db_connected || !$pdo) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Database service unavailable."]);
    exit;
}

try {
    $summary = $pdo->query(
        "SELECT
           COUNT(*) AS total_orders,
           COALESCE(SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_orders,
           COALESCE(SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END), 0) AS delivered_orders,
           COALESCE(SUM(total_amount), 0) AS gross_sales
         FROM orders"
    )->fetch();

    $productCount = (int)$pdo->query(
        "SELECT COUNT(*) FROM products WHERE status = 'active'"
    )->fetchColumn();
    $customerCount = (int)$pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'customer'"
    )->fetchColumn();
    $lowStock = (int)$pdo->query(
        "SELECT COUNT(*) FROM products WHERE status = 'active' AND stock <= 10"
    )->fetchColumn();

    echo json_encode([
        "success" => true,
        "summary" => [
            "total_orders" => (int)$summary["total_orders"],
            "cancelled_orders" => (int)$summary["cancelled_orders"],
            "delivered_orders" => (int)$summary["delivered_orders"],
            "gross_sales" => (float)$summary["gross_sales"],
            "active_products" => $productCount,
            "customers" => $customerCount,
            "low_stock" => $lowStock,
        ]
    ]);
} catch (Throwable $e) {
    tsa_log_error("admin_analytics", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Analytics could not be loaded."]);
}
