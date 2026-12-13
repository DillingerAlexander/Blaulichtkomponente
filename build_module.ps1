#Requires -Version 5.1
param(
    [string]$ModuleName = "mod_blaulicht_statistik"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.IO.Compression.FileSystem

$ProjectRoot = $PSScriptRoot
$ModuleDir   = Join-Path $ProjectRoot "modules\$ModuleName"
$DistDir     = Join-Path $ProjectRoot "dist"
$ZipPath     = Join-Path $DistDir "$ModuleName.zip"

if (-not (Test-Path $ModuleDir)) {
    Write-Error "Modulverzeichnis nicht gefunden: $ModuleDir"
    exit 1
}

if (-not (Test-Path $DistDir)) {
    New-Item -ItemType Directory -Path $DistDir | Out-Null
}

if (Test-Path $ZipPath) {
    Remove-Item $ZipPath -Force
}

$basePath = (Resolve-Path $ModuleDir).Path

$zip = [System.IO.Compression.ZipFile]::Open($ZipPath, 'Create')

Get-ChildItem -Path $ModuleDir -Recurse -File | ForEach-Object {
    $fullPath = $_.FullName
    $relative = $fullPath.Substring($basePath.Length).TrimStart('\', '/')
    $entryName = $relative.Replace('\', '/')
    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $fullPath, $entryName) | Out-Null
    Write-Host "  + $entryName"
}

$zip.Dispose()

$size = [math]::Round((Get-Item $ZipPath).Length / 1KB, 1)
Write-Host ""
Write-Host "ZIP erstellt: $ZipPath (${size} KB)" -ForegroundColor Green
