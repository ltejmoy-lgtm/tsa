<?php

require_once __DIR__ . "/db.php";

if (!$conn) {
    http_response_code(500);
    echo "TSA Shop database connection failed.";
    exit;
}

echo "TSA Shop Database Connected Successfully!";
