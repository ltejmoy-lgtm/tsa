<?php

require_once __DIR__ . "/../config/helpers.php";
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../config/database.php";

$raw = file_get_contents("php://input");
$signature = $_SERVER["HTTP_X_RAZORPAY_SIGNATURE"] ?? "";
$secret = tsa_env("RAZORPAY_WEBHOOK_SECRET", "");
if (!$secret || $signature === "") {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Webhook authentication unavailable."]);
    exit;
}
$expected = hash_hmac("sha256", (string)$raw, $secret);
if (!hash_equals($expected, $signature)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid webhook signature."]);
    exit;
}

$event = json_decode((string)$raw, true);
if (!is_array($event) || empty($event["event"])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid webhook payload."]);
    exit;
}

try {
    $payload = $event["payload"]["payment"]["entity"] ?? [];
    $paymentId = (string)($payload["id"] ?? "");
    $gatewayOrderId = (string)($payload["order_id"] ?? "");
    $amount = isset($payload["amount"]) ? ((float)$payload["amount"] / 100) : null;
    if (!$paymentId || !$gatewayOrderId) {
        http_response_code(200);
        echo json_encode(["success" => true]);
        exit;
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        "SELECT p.id, p.order_id, p.amount
         FROM payments p WHERE p.gateway_order_id = ? FOR UPDATE"
    );
    $stmt->execute([$gatewayOrderId]);
    $payment = $stmt->fetch();
    if (!$payment) {
        $pdo->rollBack();
        http_response_code(200);
        echo json_encode(["success" => true]);
        exit;
    }

    if ($event["event"] === "payment.captured") {
        $update = $pdo->prepare("UPDATE payments SET payment_id = ?, status = 'success' WHERE id = ?");
        $update->execute([$paymentId, $payment["id"]]);
        $orderUpdate = $pdo->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'confirmed' WHERE id = ?");
        $orderUpdate->execute([$payment["order_id"]]);
        $history = $pdo->prepare(
            "INSERT INTO order_status_history
             (order_id, order_status, payment_status, note, changed_by_user_id)
             VALUES (?, 'confirmed', 'paid', 'Razorpay webhook: payment captured', NULL)"
        );
        $history->execute([$payment["order_id"]]);
    } elseif ($event["event"] === "payment.failed") {
        $update = $pdo->prepare("UPDATE payments SET payment_id = ?, status = 'failed' WHERE id = ?");
        $update->execute([$paymentId, $payment["id"]]);
        $orderUpdate = $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?");
        $orderUpdate->execute([$payment["order_id"]]);

        $items = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL");
        $items->execute([$payment["order_id"]]);
        $stock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        foreach ($items->fetchAll() as $item) {
            $stock->execute([(int)$item["quantity"], (int)$item["product_id"]]);
        }
    } elseif ($event["event"] === "refund.processed") {
        $refund = $event["payload"]["refund"]["entity"] ?? [];
        $refundAmount = isset($refund["amount"]) ? ((float)$refund["amount"] / 100) : 0;
        $update = $pdo->prepare(
            "UPDATE payments SET status = 'refunded', refunded_amount = refunded_amount + ? WHERE id = ?"
        );
        $update->execute([$refundAmount, $payment["id"]]);
        $orderUpdate = $pdo->prepare("UPDATE orders SET payment_status = 'refunded', order_status = 'refunded' WHERE id = ?");
        $orderUpdate->execute([$payment["order_id"]]);
    }

    $pdo->commit();
    http_response_code(200);
    echo json_encode(["success" => true]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    tsa_log_error("razorpay_webhook", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Webhook processing failed."]);
}
