# VTS ??? DB backup procedure (Module 03). CLI only.
# Creates a single-transaction, routines+triggers dump under database/backups/.
# Usage:
#   powershell -File db-backup.ps1 [-Database vts_app] [-OutDir <path>] [-Keep 10]
param(
    [string]$Database = "vts_app",
    [string]$OutDir = "C:\xampp\htdocs\vts\database\backups",
    [int]$Keep = 10
)
$ErrorActionPreference = "Stop"
if ($Database -match 'test|shadow|scratch') {
    throw "Refusing to name a backup of a disposable schema ??? rename your intent (live DB only)."
}
$mysql = "C:\xampp\mysql\bin\mysqldump.exe"
if (-not (Test-Path $mysql)) { throw "mysqldump.exe not found" }
New-Item -ItemType Directory -Force -Path $OutDir | Out-Null

$stamp = Get-Date -Format "yyyyMMdd_HHmmss"
$stampFile = Join-Path $OutDir "${Database}_${stamp}.sql"

# Single transaction for a consistent InnoDB snapshot without locking
& $mysql --user=root --single-transaction --quick --routines --triggers --events `
         $Database | Out-File -FilePath $stampFile -Encoding utf8

if ($LASTEXITCODE -ne 0) { throw "mysqldump failed with exit code $LASTEXITCODE" }
$size = (Get-Item $stampFile).Length
if ($size -lt 10KB) { throw "suspiciously small dump ($size bytes) ??? aborting" }
Write-Output "backup OK: $stampFile ($([math]::Round($size/1KB,1)) KB)"

# Retention: prune oldest beyond $Keep
$old = Get-ChildItem $OutDir -Filter "${Database}_*.sql" | Sort-Object LastWriteTime -Descending
if ($old.Count -gt $Keep) {
    $old | Select-Object -Skip $Keep | Remove-Item -Force
    Write-Output "pruned $($old.Count - $Keep) old backup(s)"
}

