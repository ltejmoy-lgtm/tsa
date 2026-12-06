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

$method = $_SERVER["REQUEST_METHOD"];

try {
    if ($method === "GET") {
        $stmt = $pdo->query(
            "SELECT o.id, o.order_number, o.user_id, o.subtotal, o.delivery_charge,
                    o.total_amount, o.payment_method, o.payment_status, o.order_status,
                    o.created_at, u.name AS customer_name, u.email AS customer_email,
                    a.phone AS customer_phone, a.city, a.state
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id
             LEFT JOIN addresses a ON a.id = o.address_id
             ORDER BY o.id DESC"
        );
        $orders = $stmt->fetchAll();

        $itemStmt = $pdo->prepare(
            "SELECT oi.order_id, oi.product_name, oi.price, oi.quantity, oi.subtotal
             FROM order_items oi WHERE oi.order_id = ?"
        );
        foreach ($orders as &$order) {
            $itemStmt->execute([$order["id"]]);
            $order["items"] = $itemStmt->fetchAll();
        }

        echo json_encode(["success" => true, "orders" => $orders]);
        exit;
    }

    if (!tsa_verify_api_csrf()) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Invalid security token."]);
        exit;
    }

    if ($method === "PATCH") {
        $data = json_decode((string)file_get_contents("php://input"), true);
        $orderId = filter_var($data["id"] ?? null, FILTER_VALIDATE_INT);
        $orderStatus = strtolower(trim((string)($data["order_status"] ?? "")));
        $paymentStatus = strtolower(trim((string)($data["payment_status"] ?? "")));

        $allowedOrder = ["pending", "confirmed", "processing", "packed", "shipped",
                         "out_for_delivery", "delivered", "cancelled", "return_requested",
                         "returned", "refund_processing", "refunded"];
        $allowedPayment = ["pending", "paid", "failed", "refund_pending", "refunded"];
        if (!$orderId || !in_array($orderStatus, $allowedOrder, true) ||
            !in_array($paymentStatus, $allowedPayment, true)) {
            http_response_code(422);
            echo json_encode(["success" => false, "message" => "Invalid order status update."]);
            exit;
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?"
        );
        $stmt->execute([$orderStatus, $paymentStatus, (int)$orderId]);
        $history = $pdo->prepare(
            "INSERT INTO order_status_history
             (order_id, order_status, payment_status, note, changed_by_user_id)
             VALUES (?, ?, ?, 'Updated by administrator', ?)"
        );
        $history->execute([
            (int)$orderId,
            $orderStatus,
            $paymentStatus,
            $_SESSION["user_id"]
        ]);
        $pdo->commit();

        echo json_encode(["success" => true, "message" => "Order status updated."]);
        exit;
    }

    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed."]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    tsa_log_error("admin_orders", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "The order request could not be completed."]);
}
