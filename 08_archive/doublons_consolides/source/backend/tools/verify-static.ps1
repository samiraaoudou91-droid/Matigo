$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

$phpFiles = Get-ChildItem -Path app,bootstrap,config,database,routes,tests,public -Recurse -File -Filter '*.php'
$failed = @()
foreach ($file in $phpFiles) {
    & php -l $file.FullName | Out-Host
    if ($LASTEXITCODE -ne 0) { $failed += $file.FullName }
}

& php -l (Join-Path $ProjectRoot 'artisan') | Out-Host
if ($LASTEXITCODE -ne 0) { $failed += 'artisan' }

try {
    Get-Content -Raw composer.json | ConvertFrom-Json | Out-Null
    Write-Host 'composer.json : JSON valide' -ForegroundColor Green
} catch {
    $failed += 'composer.json'
}

if (Get-Command composer -ErrorAction SilentlyContinue) {
    composer validate --no-check-publish
    if ($LASTEXITCODE -ne 0) { $failed += 'composer validate' }
} else {
    Write-Warning 'Composer absent : composer validate non exécuté.'
}

& php (Join-Path $PSScriptRoot 'verify-decimal.php')
if ($LASTEXITCODE -ne 0) { $failed += 'verify-decimal.php' }

if ($failed.Count -gt 0) {
    Write-Error ("Échec de validation : " + ($failed -join ', '))
    exit 1
}

Write-Host ("Validation statique réussie : " + $phpFiles.Count + " fichiers PHP + artisan analysés.") -ForegroundColor Green
