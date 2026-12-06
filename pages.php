<?php
$page = strtolower(trim((string)($_GET["page"] ?? "about")));
require_once __DIR__ . "/config/helpers.php";
$siteUrl = rtrim((string)tsa_env("APP_URL", "http://localhost/tsa-shop"), "/");
$pages = [
    "about" => [
        "title" => "About TSA",
        "copy" => "TSA Shop is an Indian everyday essentials storefront built around thoughtful quality, simple shopping, and dependable customer support.",
    ],
    "contact" => [
        "title" => "Contact",
        "copy" => "For order assistance, account questions, or delivery support, contact the TSA Shop support team through the official communication channels published on this website.",
    ],
    "careers" => [
        "title" => "Careers",
        "copy" => "TSA Shop does not publish open applications through this demo page. Future role openings and application instructions will be announced here.",
    ],
    "press" => [
        "title" => "Press",
        "copy" => "Media and partnership enquiries can be sent to the TSA Shop business contact address once it is published.",
    ],
    "payments" => [
        "title" => "Payments",
        "copy" => "TSA Shop supports Cash on Delivery and secure online payment through the supported payment gateway. Payment credentials are handled only by the payment provider.",
    ],
    "shipping" => [
        "title" => "Shipping",
        "copy" => "Delivery estimates depend on pickup, destination, courier availability, and order timing. Pincode serviceability and tracking are checked through the configured shipping provider.",
    ],
    "returns" => [
        "title" => "Returns & Refunds",
        "copy" => "Return eligibility is reviewed by TSA Shop support. Approved refunds are processed according to the original payment method and provider rules.",
    ],
    "faq" => [
        "title" => "Frequently Asked Questions",
        "copy" => "Use the account dashboard to view orders. For cancellation, refund, payment, or delivery questions, contact TSA Shop support and include your order number.",
    ],
    "terms" => [
        "title" => "Terms of Service",
        "copy" => "By using TSA Shop, you agree to provide accurate order and delivery information, use the service lawfully, and pay for confirmed purchases.",
    ],
    "privacy" => [
        "title" => "Privacy Policy",
        "copy" => "TSA Shop uses account, address, order, payment, and shipping information to provide store and fulfilment services. Sensitive gateway secrets remain server-side and are never displayed in the storefront.",
    ],
    "security" => [
        "title" => "Security",
        "copy" => "TSA Shop uses prepared database queries, server-side pricing, session protections, CSRF checks, password hashing, and role-based administration. Report suspected security issues privately.",
    ],
    "compliance" => [
        "title" => "Compliance",
        "copy" => "Before launch, TSA Shop must publish verified business identity, tax information, customer grievance details, applicable return and privacy disclosures, and payment-provider compliance information.",
    ],
];
if (!isset($pages[$page])) {
    $page = "about";
}
$content = $pages[$page];
$canonicalUrl = $siteUrl . "/pages.php?page=" . rawurlencode($page);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($content["title"]); ?> - TSA Shop</title>
  <meta name="description" content="<?php echo htmlspecialchars(substr($content["copy"], 0, 160)); ?>">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl); ?>">
  <meta property="og:type" content="article">
  <meta property="og:title" content="<?php echo htmlspecialchars($content["title"]); ?> - TSA Shop">
  <meta property="og:description" content="<?php echo htmlspecialchars(substr($content["copy"], 0, 160)); ?>">
  <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl); ?>">
  <style>
    body{margin:0;background:#eef1ee;color:#121611;font-family:Segoe UI,sans-serif}.topbar{max-width:1120px;margin:auto;min-height:74px;padding:0 24px;display:flex;align-items:center;justify-content:space-between}.topbar a{text-decoration:none;color:#121611}.brand{font-size:28px;font-weight:800}.brand span{color:#7fcf9d}main{max-width:1120px;margin:0 auto;padding:54px 24px 90px}.card{max-width:760px;border:1px solid rgba(24,31,25,.12);border-radius:18px;background:white;padding:34px}.eyebrow{color:#5d8d70;font-size:12px;text-transform:uppercase;letter-spacing:.14em;font-weight:800}h1{font-size:46px;line-height:1;margin:12px 0 20px}p{line-height:1.8;color:#4d5951}.back{display:inline-flex;margin-top:18px;color:#28583d;font-weight:800;text-decoration:none}@media(max-width:600px){main{padding:30px 16px}h1{font-size:36px}.card{padding:24px}}
  </style>
</head>
<body>
  <header class="topbar"><a class="brand" href="index.php">TSA<span>.</span></a><a href="index.php">Back to shop</a></header>
  <main>
    <article class="card">
      <div class="eyebrow">TSA Shop</div>
      <h1><?php echo htmlspecialchars($content["title"]); ?></h1>
      <p><?php echo htmlspecialchars($content["copy"]); ?></p>
      <a class="back" href="index.php">Continue shopping →</a>
    </article>
  </main>
</body>
</html>
