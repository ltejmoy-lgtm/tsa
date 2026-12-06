<?php

function tsa_load_env(): void
{
    $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . ".env";
    if (!is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === "" || str_starts_with($line, "#") || !str_contains($line, "=")) {
            continue;
        }

        [$name, $value] = explode("=", $line, 2);
        $name = trim($name);
        $value = trim($value);
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }

        if ($name !== "" && getenv($name) === false && !array_key_exists($name, $_ENV)) {
            putenv($name . "=" . $value);
            $_ENV[$name] = $value;
        }
    }
}

function tsa_env(string $name, ?string $default = null): ?string
{
    $value = getenv($name);
    if ($value !== false && $value !== "") {
        return $value;
    }
    if (array_key_exists($name, $_ENV) && $_ENV[$name] !== "") {
        return (string)$_ENV[$name];
    }
    return $default;
}

function tsa_start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    tsa_load_env();
    $secure = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    if (strtolower((string)tsa_env("APP_ENV", "local")) === "production") {
        $secure = true;
    }

    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "domain" => "",
        "secure" => $secure,
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    ini_set("session.use_strict_mode", "1");
    ini_set("session.cookie_httponly", "1");
    ini_set("session.cookie_samesite", "Lax");
    session_start();
}

function tsa_csrf_token(): string
{
    tsa_start_secure_session();
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function tsa_verify_csrf(): bool
{
    tsa_start_secure_session();
    $token = $_POST["csrf_token"] ?? "";
    return is_string($token) &&
        is_string($_SESSION["csrf_token"] ?? null) &&
        hash_equals($_SESSION["csrf_token"], $token);
}

function tsa_verify_api_csrf(): bool
{
    tsa_start_secure_session();
    $token = "";
    if (function_exists("getallheaders")) {
        $headers = getallheaders();
        foreach ($headers as $name => $value) {
            if (strcasecmp($name, "X-CSRF-Token") === 0) {
                $token = (string)$value;
                break;
            }
        }
    }
    if ($token === "") {
        $raw = file_get_contents("php://input");
        $data = json_decode((string)$raw, true);
        $token = is_array($data) ? (string)($data["csrf_token"] ?? "") : "";
    }
    return is_string($_SESSION["csrf_token"] ?? null) &&
        is_string($token) &&
        hash_equals($_SESSION["csrf_token"], $token);
}

function tsa_login_is_limited(int $maximumAttempts = 5, int $windowSeconds = 900): bool
{
    tsa_start_secure_session();
    $key = "login_attempts";
    $now = time();
    $attempts = $_SESSION[$key] ?? [];
    $attempts = array_values(array_filter(
        $attempts,
        static fn($timestamp) => is_int($timestamp) && $timestamp > $now - $windowSeconds
    ));
    $_SESSION[$key] = $attempts;
    return count($attempts) >= $maximumAttempts;
}

function tsa_record_failed_login(): void
{
    tsa_start_secure_session();
    $_SESSION["login_attempts"][] = time();
}

function tsa_clear_login_attempts(): void
{
    tsa_start_secure_session();
    unset($_SESSION["login_attempts"]);
}

function tsa_safe_error(string $message): never
{
    http_response_code(500);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(["success" => false, "message" => $message]);
    exit;
}

function tsa_log_error(string $context, Throwable $error): void
{
    error_log(sprintf(
        "[TSA Shop][%s] %s at %s:%d",
        $context,
        $error->getMessage(),
        $error->getFile(),
        $error->getLine()
    ));
}

function tsa_require_admin(): void
{
    tsa_start_secure_session();
    if (empty($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
        http_response_code(403);
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode(["success" => false, "message" => "Administrator access required."]);
        exit;
    }
}

function tsa_queue_notification(
    PDO $pdo,
    ?int $userId,
    string $channel,
    string $recipient,
    ?string $subject,
    string $message
): void
{
    $recipient = trim($recipient);
    $channel = strtolower($channel);
    if ($recipient === "" || !in_array($channel, ["email", "sms"], true)) {
        return;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO notifications
         (user_id, channel, recipient, subject, message, status)
         VALUES (?, ?, ?, ?, ?, 'pending')"
    );
    $stmt->execute([$userId, $channel, $recipient, $subject, $message]);
}

function tsa_send_queued_notifications(PDO $pdo, int $limit = 20): int
{
    if (strtolower((string)tsa_env("NOTIFICATIONS_ENABLED", "false")) !== "true") {
        return 0;
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM notifications
         WHERE status = 'pending'
         ORDER BY id ASC
         LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $sent = 0;

    foreach ($stmt->fetchAll() as $notification) {
        $success = false;
        $providerReference = null;
        $error = null;

        try {
            if ($notification["channel"] === "email") {
                $fromName = (string)tsa_env("SMTP_FROM_NAME", "TSA Shop");
                $fromEmail = (string)tsa_env("SMTP_FROM_EMAIL", "");
                if ($fromEmail === "") {
                    throw new RuntimeException("SMTP_FROM_EMAIL is not configured");
                }
                $headers = [
                    "From: " . $fromName . " <" . $fromEmail . ">",
                    "Content-Type: text/plain; charset=UTF-8",
                    "X-Mailer: TSA Shop",
                ];
                $success = mail(
                    $notification["recipient"],
                    (string)($notification["subject"] ?? "TSA Shop Notification"),
                    $notification["message"],
                    implode("\r\n", $headers)
                );
            } elseif ($notification["channel"] === "sms") {
                $sid = (string)tsa_env("TWILIO_ACCOUNT_SID", "");
                $token = (string)tsa_env("TWILIO_AUTH_TOKEN", "");
                $from = (string)tsa_env("TWILIO_FROM_NUMBER", "");
                if (!$sid || !$token || !$from) {
                    throw new RuntimeException("Twilio SMS credentials are not configured");
                }
                $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/" . rawurlencode($sid) . "/Messages.json");
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => http_build_query([
                        "To" => $notification["recipient"],
                        "From" => $from,
                        "Body" => $notification["message"],
                    ]),
                    CURLOPT_USERPWD => $sid . ":" . $token,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 20,
                ]);
                $raw = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                $response = json_decode((string)$raw, true);
                $success = $raw !== false && $httpCode >= 200 && $httpCode < 300;
                $providerReference = is_array($response) ? ($response["sid"] ?? null) : null;
                if (!$success) {
                    $error = is_array($response) ? ($response["message"] ?? "SMS provider request failed") : "SMS provider request failed";
                }
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        if ($success) {
            $update = $pdo->prepare(
                "UPDATE notifications
                 SET status = 'sent', provider_reference = ?, sent_at = CURRENT_TIMESTAMP,
                     attempts = attempts + 1, last_error = NULL
                 WHERE id = ?"
            );
            $update->execute([$providerReference, $notification["id"]]);
            $sent++;
        } else {
            $update = $pdo->prepare(
                "UPDATE notifications
                 SET status = CASE WHEN attempts + 1 >= 3 THEN 'failed' ELSE 'pending' END,
                     attempts = attempts + 1, last_error = ?
                 WHERE id = ?"
            );
            $update->execute([substr((string)$error, 0, 255), $notification["id"]]);
        }
    }

    return $sent;
}
