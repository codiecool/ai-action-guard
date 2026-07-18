# Deploy shippable plugin files to Local WP (my-test)
# Usage: powershell -File scripts/deploy-to-local.ps1

$ErrorActionPreference = "Stop"
$src = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
# script lives in ai-action-guard/scripts/ → repo root is parent of scripts
$src = Split-Path $PSScriptRoot -Parent
$dst = "C:\Users\user\Local Sites\my-test\app\public\wp-content\plugins\ai-action-guard"

Write-Host "Source: $src"
Write-Host "Dest:   $dst"

if (Test-Path $dst) {
  Remove-Item -LiteralPath $dst -Recurse -Force
}
New-Item -ItemType Directory -Path $dst -Force | Out-Null

foreach ($dir in @("assets", "includes", "languages")) {
  robocopy (Join-Path $src $dir) (Join-Path $dst $dir) /E /NFL /NDL /NJH /NJS /nc /ns /np | Out-Null
}

Copy-Item (Join-Path $src "ai-action-guard.php") $dst -Force
Copy-Item (Join-Path $src "readme.txt") $dst -Force
Copy-Item (Join-Path $src "uninstall.php") $dst -Force
Copy-Item (Join-Path $src "LICENSE") $dst -Force

Write-Host "Deployed. Contents:"
Get-ChildItem $dst -Force | ForEach-Object { $_.Name }
if (Test-Path (Join-Path $dst ".git")) { throw ".git should not be deployed" }
if (Test-Path (Join-Path $dst ".gitignore")) { throw ".gitignore should not be deployed" }
Write-Host "OK"
