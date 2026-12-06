param(
    [string]$BaseUrl = "http://127.0.0.1:8080"
)

$checks = @(
    @{ Name = "Storefront"; Url = "$BaseUrl/index.php"; Expect = 200 },
    @{ Name = "Health"; Url = "$BaseUrl/api/health.php"; Expect = 200 },
    @{ Name = "Products"; Url = "$BaseUrl/api/products.php"; Expect = 200 },
    @{ Name = "Sitemap"; Url = "$BaseUrl/sitemap.php"; Expect = 200 },
    @{ Name = "Privacy page"; Url = "$BaseUrl/pages.php?page=privacy"; Expect = 200 }
)

$failed = @()
foreach ($check in $checks) {
    try {
        $response = Invoke-WebRequest -Uri $check.Url -UseBasicParsing -TimeoutSec 20
        $code = [int]$response.StatusCode
        if ($code -ne $check.Expect) {
            $failed += "$($check.Name): HTTP $code"
        } else {
            Write-Output "PASS $($check.Name): HTTP $code"
        }
    } catch {
        $failed += "$($check.Name): $($_.Exception.Message)"
    }
}

$protected = Invoke-WebRequest -Uri "$BaseUrl/admin/api/analytics.php" -UseBasicParsing -SkipHttpErrorCheck
if ([int]$protected.StatusCode -ne 403) {
    $failed += "Admin API: expected HTTP 403"
} else {
    Write-Output "PASS Admin API: HTTP 403"
}

if ($failed.Count -gt 0) {
    throw "Smoke test failed:`n" + ($failed -join "`n")
}

Write-Output "TSA Shop smoke test passed."
