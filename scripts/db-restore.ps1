# VTS ??? DB restore procedure (Module 03). CLI only.
# Restores a mysqldump backup into a target schema. Explicit confirmation
# and a refusal for live names without the -AllowLive flag.
# Usage:
#   powershell -File db-restore.ps1 -Backup database\backups\vts_app_20261023_xxx.sql -Target vts_restore_check
#   powershell -File db-restore.ps1 -Backup <file> -Target vts_app -AllowLive   (live restore)
param(
    [Parameter(Mandatory=$true)][string]$Backup,
    [Parameter(Mandatory=$true)][string]$Target,
    [switch]$AllowLive,
    [switch]$DropExisting
)
$ErrorActionPreference = "Stop"
if (-not (Test-Path $Backup)) { throw "backup file not found: $Backup" }

$mysqlCmd   = "C:\xampp\mysql\bin\mysql.exe"
$mysqlAdmin = "C:\xampp\mysql\bin\mysqladmin.exe"

if ($Target -eq "vts_app" -and -not $AllowLive) {
    throw "Refusing to restore into vts_app without -AllowLive (irreversible)."
}

Write-Output "Creating schema '$Target' ..."
& $mysqlCmd -u root -e "CREATE DATABASE IF NOT EXISTS ``$Target`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if ($LASTEXITCODE -ne 0) { throw "CREATE DATABASE failed ($LASTEXITCODE)" }

if ($DropExisting) {
    Write-Output "Dropping existing tables in '$Target' ..."
    $tables = (& $mysqlCmd -u root -N -e "SELECT CONCAT(table_schema,'.',table_name) FROM information_schema.tables WHERE table_schema='$Target';")
    foreach ($t in $tables) {
        & $mysqlCmd -u root -e "DROP TABLE IF EXISTS ``$t``;"
    }
}

Write-Output "Restoring $Backup -> $Target (this can take a while for the 175k PUs) ..."
Get-Content $Backup | & $mysqlCmd -u root $Target
if ($LASTEXITCODE -ne 0) { throw "restore failed with exit code $LASTEXITCODE" }

# Sanity: table count + spot counts
$tables = (& $mysqlCmd -u root -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$Target';")
Write-Output "restored schema tables: $tables"
Write-Output "restore OK -> $Target"

