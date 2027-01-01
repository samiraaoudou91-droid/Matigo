param(
    [string]$HostName = "127.0.0.1",
    [int]$Port = 5432,
    [string]$Database = "matigo",
    [string]$Username = "postgres",
    [string]$OutputDirectory = "$PSScriptRoot/../../08_archive/backups/postgresql"
)

$ErrorActionPreference = "Stop"
$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
New-Item -ItemType Directory -Force -Path $OutputDirectory | Out-Null
$outputFile = Join-Path $OutputDirectory "${Database}_${timestamp}.dump"

if (-not (Get-Command pg_dump -ErrorAction SilentlyContinue)) {
    throw "pg_dump est introuvable. Ajoute le dossier bin PostgreSQL au PATH."
}
if (-not $env:PGPASSWORD) {
    throw "Définis PGPASSWORD dans la session avant de lancer ce script; aucun mot de passe n'est stocké dans le dépôt."
}

& pg_dump --host=$HostName --port=$Port --username=$Username --format=custom --no-owner --no-privileges --file=$outputFile $Database
if ($LASTEXITCODE -ne 0) {
    throw "pg_dump a échoué avec le code $LASTEXITCODE."
}
Write-Output "Sauvegarde créée : $outputFile"
