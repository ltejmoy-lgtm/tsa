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
$secret = tsa_env("RAZORPAY_KEY_SECRET", "");
if (!$secret || !$db_connected || !$pdo) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Payment verification is unavailable."]);
    exit;
}

$data = json_decode((string)file_get_contents("php://input"), true);
$gatewayOrderId = trim((string)($data["razorpay_order_id"] ?? ""));
$paymentId = trim((string)($data["razorpay_payment_id"] ?? ""));
$signature = trim((string)($data["razorpay_signature"] ?? ""));
$localOrderId = filter_var($data["local_order_id"] ?? null, FILTER_VALIDATE_INT);

if (!$gatewayOrderId || !$paymentId || !$signature || !$localOrderId) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Incomplete payment response."]);
    exit;
}

$expected = hash_hmac("sha256", $gatewayOrderId . "|" . $paymentId, $secret);
if (!hash_equals($expected, $signature)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Payment signature verification failed."]);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        "SELECT o.id, o.total_amount, o.user_id,
                p.id AS payment_record_id, p.gateway_order_id
         FROM orders o
         JOIN payments p ON p.order_id = o.id
         WHERE o.id = ? AND p.gateway_order_id = ? AND o.user_id <=> ?
         FOR UPDATE"
    );
    $userId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;
    $stmt->execute([(int)$localOrderId, $gatewayOrderId, $userId]);
    $record = $stmt->fetch();
    if (!$record) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Payment order not found."]);
        exit;
    }

    $update = $pdo->prepare(
        "UPDATE payments SET payment_id = ?, gateway_signature = ?, status = 'success'
         WHERE id = ?"
    );
    $update->execute([$paymentId, $signature, (int)$record["payment_record_id"]]);

    $orderUpdate = $pdo->prepare(
        "UPDATE orders SET payment_status = 'paid', order_status = 'confirmed' WHERE id = ?"
    );
    $orderUpdate->execute([(int)$localOrderId]);

    $history = $pdo->prepare(
        "INSERT INTO order_status_history
         (order_id, order_status, payment_status, note, changed_by_user_id)
         VALUES (?, 'confirmed', 'paid', 'Razorpay payment verified', ?)"
    );
    $history->execute([(int)$localOrderId, $userId]);

    $pdo->commit();
    $email = isset($_SESSION["user_email"]) ? trim((string)$_SESSION["user_email"]) : "";
    if ($email !== "") {
        tsa_queue_notification(
            $pdo,
            $userId,
            "email",
            $email,
            "TSA Shop payment confirmed",
            "Payment for order #" . $localOrderId . " was confirmed successfully."
        );
    }
    echo json_encode([
        "success" => true,
        "message" => "Payment verified successfully.",
        "order_id" => (int)$localOrderId,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    tsa_log_error("razorpay_verify", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Payment verification failed."]);
}
