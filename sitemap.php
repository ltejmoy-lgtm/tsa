<?php

require_once __DIR__ . "/config/helpers.php";
require_once __DIR__ . "/config/database.php";

header("Content-Type: application/xml; charset=UTF-8");
$siteUrl = rtrim((string)tsa_env("APP_URL", "http://localhost/tsa-shop"), "/");
$urls = [
    $siteUrl . "/index.php",
];
foreach (["about", "contact", "payments", "shipping", "returns", "faq", "terms", "privacy", "security", "compliance"] as $page) {
    $urls[] = $siteUrl . "/pages.php?page=" . rawurlencode($page);
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $url): ?>
  <url>
    <loc><?php echo htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, "UTF-8"); ?></loc>
  </url>
<?php endforeach; ?>
</urlset>
