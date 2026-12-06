param(
    [string]$BackupDirectory = ".\backups",
    [string]$DatabaseName = "tsa_shop",
    [string]$DatabaseHost = "localhost",
    [string]$DatabaseUser = "root",
    [string]$DatabasePassword = ""
)

$mysqlDump = "C:\xampp\mysql\bin\mysqldump.exe"
$resolvedDirectory = (Resolve-Path (Split-Path -Parent $MyInvocation.MyCommand.Path)).Path
$backupRoot = Join-Path $resolvedDirectory "..\$BackupDirectory"
New-Item -ItemType Directory -Path $backupRoot -Force | Out-Null

$stamp = Get-Date -Format "yyyyMMdd-HHmmss"
$backupFile = Join-Path $backupRoot ("$DatabaseName-$stamp.sql")

$arguments = @(
    "--host=$DatabaseHost",
    "--user=$DatabaseUser",
    "--routines",
    "--triggers",
    "--single-transaction",
    "--databases",
    $DatabaseName
)

if ($DatabasePassword -ne "") {
    $arguments += "--password=$DatabasePassword"
}

& $mysqlDump @arguments | Set-Content -Encoding utf8 $backupFile
if ($LASTEXITCODE -ne 0) {
    Remove-Item -Path $backupFile -ErrorAction SilentlyContinue
    throw "Database backup failed."
}

Write-Output $backupFile
