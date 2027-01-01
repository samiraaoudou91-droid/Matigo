param(
    [Parameter(Mandatory = $true)]
    [ValidateNotNullOrEmpty()]
    [string]$BackendPath
)

$ErrorActionPreference = 'Stop'
$packageRoot = Split-Path -Parent $PSScriptRoot
$sourceBackend = Join-Path $packageRoot 'backend'

if (-not (Test-Path (Join-Path $BackendPath 'artisan'))) { throw "Backend Laravel introuvable : $BackendPath" }
if (-not (Test-Path (Join-Path $BackendPath 'app/Modules'))) { throw 'Dossier app/Modules absent dans le backend cible.' }

$files = @()
$moduleSource = Join-Path $sourceBackend 'app/Modules'
Get-ChildItem -Path $moduleSource -Recurse -File | ForEach-Object {
    $relative = $_.FullName.Substring($moduleSource.Length).TrimStart([char]'\',[char]'/')
    $files += [pscustomobject]@{ Source = $_.FullName; Destination = Join-Path (Join-Path $BackendPath 'app/Modules') $relative }
}
$files += [pscustomobject]@{ Source = (Join-Path $sourceBackend 'routes/api/v1.php'); Destination = (Join-Path $BackendPath 'routes/api/v1.php') }
$files += [pscustomobject]@{ Source = (Join-Path $sourceBackend 'database/seeders/MatigoBusinessPermissionSeeder.php'); Destination = (Join-Path $BackendPath 'database/seeders/MatigoBusinessPermissionSeeder.php') }
$files += [pscustomobject]@{ Source = (Join-Path $sourceBackend 'tests/Unit/BusinessResourceCatalogTest.php'); Destination = (Join-Path $BackendPath 'tests/Unit/BusinessResourceCatalogTest.php') }

foreach ($item in $files) {
    if (-not (Test-Path $item.Source -PathType Leaf)) { throw "Fichier source manquant : $($item.Source)" }
}
$collisions = @($files | Where-Object { Test-Path $_.Destination })
if ($collisions.Count -gt 0) {
    $collisions | ForEach-Object { Write-Host "Collision : $($_.Destination)" -ForegroundColor Red }
    throw 'Précontrôle échoué : aucun fichier n’a été copié. Examiner les collisions manuellement.'
}

foreach ($item in $files) {
    New-Item -ItemType Directory -Force -Path (Split-Path -Parent $item.Destination) | Out-Null
    Copy-Item -LiteralPath $item.Source -Destination $item.Destination
}

Write-Host ''
Write-Host "Copie terminée : $($files.Count) fichiers, sans écrasement." -ForegroundColor Green
Write-Host 'Ajouter manuellement dans le groupe auth:sanctum + active.user + throttle:matigo-api du groupe /v1 :'
Write-Host "require __DIR__.'/api/v1.php';"
Write-Host 'Lire ensuite backend/docs/INSTALLATION/INTEGRATION.md.'
