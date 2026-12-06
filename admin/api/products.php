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
        $search = trim((string)($_GET["search"] ?? ""));
        $conditions = [];
        $params = [];
        if ($search !== "") {
            $conditions[] = "(p.name LIKE ? OR p.brand LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        $where = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";
        $stmt = $pdo->prepare(
            "SELECT p.*, c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             {$where}
             ORDER BY p.id DESC"
        );
        $stmt->execute($params);
        $products = $stmt->fetchAll();
        echo json_encode(["success" => true, "products" => $products]);
        exit;
    }

    if (!tsa_verify_api_csrf()) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Invalid security token."]);
        exit;
    }

    $data = json_decode((string)file_get_contents("php://input"), true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Invalid JSON payload."]);
        exit;
    }

    if ($method === "POST" || $method === "PUT") {
        $name = trim((string)($data["name"] ?? ""));
        $description = trim((string)($data["description"] ?? ""));
        $brand = trim((string)($data["brand"] ?? "TSA"));
        $categoryId = filter_var($data["category_id"] ?? null, FILTER_VALIDATE_INT);
        $price = filter_var($data["price"] ?? null, FILTER_VALIDATE_FLOAT);
        $mrp = filter_var($data["mrp"] ?? null, FILTER_VALIDATE_FLOAT);
        $discount = filter_var($data["discount"] ?? 0, FILTER_VALIDATE_INT);
        $stock = filter_var($data["stock"] ?? null, FILTER_VALIDATE_INT);
        $image = trim((string)($data["image"] ?? ""));
        $rating = filter_var($data["rating"] ?? 0, FILTER_VALIDATE_FLOAT);
        $status = ($data["status"] ?? "active") === "inactive" ? "inactive" : "active";

        if ($name === "" || !$categoryId || $price === false || $mrp === false ||
            $stock === false || (float)$price < 0 || (float)$mrp < 0 ||
            (int)$stock < 0 || (int)$discount < 0 || (int)$discount > 100) {
            http_response_code(422);
            echo json_encode(["success" => false, "message" => "Please provide valid product details."]);
            exit;
        }

        if ($method === "POST") {
            $stmt = $pdo->prepare(
                "INSERT INTO products
                 (category_id, name, description, brand, price, mrp, discount, stock, image, rating, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                (int)$categoryId, $name, $description, $brand, (float)$price, (float)$mrp,
                (int)$discount, (int)$stock, $image ?: null, (float)$rating, $status
            ]);
            $productId = (int)$pdo->lastInsertId();
        } else {
            $productId = filter_var($data["id"] ?? null, FILTER_VALIDATE_INT);
            if (!$productId) {
                http_response_code(422);
                echo json_encode(["success" => false, "message" => "A valid product ID is required."]);
                exit;
            }
            $stmt = $pdo->prepare(
                "UPDATE products SET category_id = ?, name = ?, description = ?, brand = ?,
                 price = ?, mrp = ?, discount = ?, stock = ?, image = ?, rating = ?, status = ?
                 WHERE id = ?"
            );
            $stmt->execute([
                (int)$categoryId, $name, $description, $brand, (float)$price, (float)$mrp,
                (int)$discount, (int)$stock, $image ?: null, (float)$rating, $status, (int)$productId
            ]);
        }

        echo json_encode(["success" => true, "message" => "Product saved.", "product_id" => (int)$productId]);
        exit;
    }

    if ($method === "DELETE") {
        $productId = filter_var($data["id"] ?? null, FILTER_VALIDATE_INT);
        if (!$productId) {
            http_response_code(422);
            echo json_encode(["success" => false, "message" => "A valid product ID is required."]);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ?");
        $stmt->execute([(int)$productId]);
        echo json_encode(["success" => true, "message" => "Product archived."]);
        exit;
    }

    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed."]);
} catch (PDOException $e) {
    tsa_log_error("admin_products", $e);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "The product request could not be completed."]);
}
