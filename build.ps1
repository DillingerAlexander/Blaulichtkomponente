#Requires -Version 5.1
<#
.SYNOPSIS
    Build-Script fuer pkg_blaulicht — erstellt installierbare Joomla-Paket-ZIPs.

.DESCRIPTION
    Baut alle drei Sub-ZIPs (com_blaulicht, mod_blaulicht_last, mod_blaulicht_statistik)
    und buendelt sie mit dem Package-Manifest.

    Aufruf:
        .\build.ps1           # baut beide Pakete (J5 + J6)
        .\build.ps1 -Target j5  # nur Joomla 5
        .\build.ps1 -Target j6  # nur Joomla 6

.PARAMETER Target
    Ziel-Joomla-Version: 'j5', 'j6' oder 'all' (Standard: 'all')
#>
param(
    [ValidateSet('j5','j6','all')]
    [string]$Target = 'all'
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem

# ---------------------------------------------------------------------------
# Pfade
# ---------------------------------------------------------------------------
$ProjectRoot   = $PSScriptRoot
$SrcDir        = Join-Path $ProjectRoot 'src'
$DistDir       = Join-Path $ProjectRoot 'dist'
$LicenseFile   = Join-Path $ProjectRoot 'LICENSE.txt'
$ManifestFile  = Join-Path $SrcDir 'administrator\components\com_blaulicht\blaulicht.xml'
$PkgManifest   = Join-Path $SrcDir 'packages\pkg_blaulicht.xml'

# ---------------------------------------------------------------------------
# Version aus blaulicht.xml lesen
# ---------------------------------------------------------------------------
[xml]$manifest = Get-Content $ManifestFile -Encoding UTF8
$Version = $manifest.extension.version.Trim()
if ([string]::IsNullOrWhiteSpace($Version)) {
    Write-Error 'Version konnte nicht aus blaulicht.xml gelesen werden.'
    exit 1
}

Write-Host ''
Write-Host '=== Blaulicht Package Build ===' -ForegroundColor Cyan
Write-Host "  Version : $Version"
Write-Host "  Target  : $Target"
Write-Host ''

# dist/-Ordner anlegen
if (-not (Test-Path $DistDir)) { New-Item -ItemType Directory -Path $DistDir | Out-Null }

# ---------------------------------------------------------------------------
# Hilfsfunktionen
# ---------------------------------------------------------------------------
$ExcludeDirs = @('.git', 'tests', 'vendor', 'dist', 'node_modules', '.claude', 'packages')
$ExcludeExts = @('.md')

function Copy-Tree([string]$Src, [string]$Dst) {
    if (-not (Test-Path $Src)) { return }
    New-Item -ItemType Directory -Path $Dst -Force | Out-Null
    Get-ChildItem -Path $Src -Recurse -File | ForEach-Object {
        $parts = $_.FullName.Substring($Src.Length).Split([IO.Path]::DirectorySeparatorChar)
        foreach ($p in $parts) { if ($ExcludeDirs -contains $p) { return } }
        if ($ExcludeExts -contains $_.Extension.ToLower()) { return }
        $rel  = $_.FullName.Substring($Src.Length).TrimStart('\', '/')
        $dest = Join-Path $Dst $rel
        $dir  = Split-Path $dest -Parent
        if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
        Copy-Item $_.FullName $dest -Force
    }
}

function New-ZipFromDir {
    param([string]$SourcePath, [string]$ZipPath, [string]$OverrideManifest = '')

    if (Test-Path $ZipPath) { Remove-Item $ZipPath -Force }

    $basePath = (Resolve-Path $SourcePath).Path
    $zip = [System.IO.Compression.ZipFile]::Open($ZipPath, 'Create')

    Get-ChildItem -Path $SourcePath -Recurse -File | ForEach-Object {
        $file = $_
        $parts = $file.FullName.Substring($basePath.Length).Split([IO.Path]::DirectorySeparatorChar)
        foreach ($part in $parts) {
            if ($ExcludeDirs -contains $part) { return }
        }
        if ($ExcludeExts -contains $file.Extension.ToLower()) { return }
        $entryName = $file.FullName.Substring($basePath.Length).TrimStart('\', '/').Replace('\', '/')
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $file.FullName, $entryName) | Out-Null
    }

    if (Test-Path $LicenseFile) {
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $LicenseFile, 'LICENSE.txt') | Out-Null
    }

    $zip.Dispose()
}

function Add-FileToZip {
    param([System.IO.Compression.ZipArchive]$Zip, [string]$FilePath, [string]$EntryName)
    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($Zip, $FilePath, $EntryName) | Out-Null
}

# ---------------------------------------------------------------------------
# Manifest fuer eine Zielversion anpassen (gibt Pfad zur Temp-Datei zurueck)
# ---------------------------------------------------------------------------
function New-ComponentManifest([string]$JoomlaTarget) {
    [xml]$xml = Get-Content $ManifestFile -Encoding UTF8

    # Alle targetplatform-Nodes entfernen
    $toRemove = $xml.extension.SelectNodes('targetplatform')
    foreach ($node in @($toRemove)) { $xml.extension.RemoveChild($node) | Out-Null }

    # Nur die gewuenschte Plattform hinzufuegen
    $versions = if ($JoomlaTarget -eq 'j5') { @('5.*') } else { @('6.*') }
    foreach ($ver in $versions) {
        $node = $xml.CreateElement('targetplatform')
        $node.SetAttribute('name', 'joomla')
        $node.SetAttribute('version', $ver)
        $xml.extension.AppendChild($node) | Out-Null
    }

    # php_minimum anpassen
    $phpMin = if ($JoomlaTarget -eq 'j5') { '8.1' } else { '8.2' }
    $xml.extension.php_minimum = $phpMin

    # updateserver auf den passenden ARS-Stream setzen (wie beim Paket)
    Set-UpdateServer $xml $JoomlaTarget

    $tmp = [System.IO.Path]::GetTempFileName() -replace '\.tmp$', '.xml'
    $xml.Save($tmp)
    return $tmp
}

# ARS-Update-Streams: j5 = id 2, j6 = id 1
function Set-UpdateServer([xml]$Xml, [string]$JoomlaTarget) {
    $serverNode = $Xml.extension.updateservers.server
    if ($serverNode) {
        $arsId = if ($JoomlaTarget -eq 'j5') { '2' } else { '1' }
        $serverNode.InnerText = "https://blaulichtkomponente.de/index.php?option=com_ars&view=update&task=stream&format=xml&id=$arsId"
    }
}

function New-PackageManifest([string]$JoomlaTarget) {
    [xml]$xml = Get-Content $PkgManifest -Encoding UTF8

    # targetplatform anpassen
    $toRemove = $xml.extension.SelectNodes('targetplatform')
    foreach ($node in @($toRemove)) { $xml.extension.RemoveChild($node) | Out-Null }

    $ver = if ($JoomlaTarget -eq 'j5') { '5.*' } else { '6.*' }
    $node = $xml.CreateElement('targetplatform')
    $node.SetAttribute('name', 'joomla')
    $node.SetAttribute('version', $ver)
    $xml.extension.AppendChild($node) | Out-Null

    # php_minimum anpassen
    $phpMin = if ($JoomlaTarget -eq 'j5') { '8.1' } else { '8.2' }
    $xml.extension.php_minimum = $phpMin

    # Beschreibung anpassen
    $jLabel = if ($JoomlaTarget -eq 'j5') { 'Joomla 5' } else { 'Joomla 6' }
    $xml.extension.description = "Einsatzberichts-Komponente fuer $jLabel. Verwaltet und veroeffentlicht Einsatzberichte fuer Feuerwehr, THW, Rettungsdienst und weitere Hilfsorganisationen."

    # name anpassen
    $xml.extension.name = "pkg_blaulicht_$JoomlaTarget"

    # Paketversion = Komponentenversion. Weicht sie ab, bietet Joomla das
    # Update nach der Installation endlos erneut an (Issue #8).
    $xml.extension.version = $Version

    Set-UpdateServer $xml $JoomlaTarget

    $tmp = [System.IO.Path]::GetTempFileName() -replace '\.tmp$', '.xml'
    $xml.Save($tmp)
    return $tmp
}

# ---------------------------------------------------------------------------
# Sub-ZIPs bauen (gemeinsam fuer alle Targets)
# ---------------------------------------------------------------------------
Write-Host '--- Baue Sub-ZIPs (gemeinsame Codebasis) ...' -ForegroundColor Yellow

# com_blaulicht.zip (vorlaeufig, wird pro Target mit passendem Manifest ueberschrieben)
$TempComp = Join-Path ([System.IO.Path]::GetTempPath()) "blaulicht_comp_$(Get-Random)"
New-Item -ItemType Directory -Path $TempComp | Out-Null

try {
    Copy-Tree (Join-Path $SrcDir 'administrator\components\com_blaulicht') (Join-Path $TempComp 'administrator\components\com_blaulicht')
    Copy-Tree (Join-Path $SrcDir 'components\com_blaulicht')              (Join-Path $TempComp 'components\com_blaulicht')
    Copy-Tree (Join-Path $SrcDir 'api\components\com_blaulicht')          (Join-Path $TempComp 'api\components\com_blaulicht')
    Copy-Tree (Join-Path $SrcDir 'media\com_blaulicht')                   (Join-Path $TempComp 'media\com_blaulicht')

    # Installer-Skript gehoert wie das Manifest ins ZIP-Root
    Copy-Item (Join-Path $SrcDir 'administrator\components\com_blaulicht\script.php') (Join-Path $TempComp 'script.php') -Force

    # Module-ZIPs (gleich fuer J5 und J6)
    $ModLastZip = Join-Path $DistDir 'mod_blaulicht_last.zip'
    New-ZipFromDir -SourcePath (Join-Path $ProjectRoot 'modules\mod_blaulicht_last') -ZipPath $ModLastZip

    $ModStatZip = Join-Path $DistDir 'mod_blaulicht_statistik.zip'
    New-ZipFromDir -SourcePath (Join-Path $ProjectRoot 'modules\mod_blaulicht_statistik') -ZipPath $ModStatZip

    Write-Host "  [OK] mod_blaulicht_last.zip" -ForegroundColor Green
    Write-Host "  [OK] mod_blaulicht_statistik.zip" -ForegroundColor Green

    # ---------------------------------------------------------------------------
    # Pro Zielversion ein Paket bauen
    # ---------------------------------------------------------------------------
    $targets = if ($Target -eq 'all') { @('j5', 'j6') } else { @($Target) }

    foreach ($t in $targets) {
        $label = if ($t -eq 'j5') { 'Joomla 5 (PHP 8.1+)' } else { 'Joomla 6 (PHP 8.2+)' }
        Write-Host ''
        Write-Host "--- Baue Paket fuer $label ..." -ForegroundColor Yellow

        # Angepasstes Komponenten-Manifest in TempComp kopieren
        $tmpCompManifest = New-ComponentManifest $t
        Copy-Item $tmpCompManifest (Join-Path $TempComp 'blaulicht.xml') -Force
        Remove-Item $tmpCompManifest -Force

        # com_blaulicht.zip mit angepasstem Manifest
        $CompZip = Join-Path $DistDir "com_blaulicht_${t}.zip"
        New-ZipFromDir -SourcePath $TempComp -ZipPath $CompZip
        $sz = [math]::Round((Get-Item $CompZip).Length / 1KB, 1)
        Write-Host "  [OK] com_blaulicht_${t}.zip (${sz} KB)" -ForegroundColor Green

        # Package-Manifest anpassen
        $tmpPkgManifest = New-PackageManifest $t

        # pkg_blaulicht_jX_vY.Z.W.zip zusammenstellen
        $PkgZip = Join-Path $DistDir "pkg_blaulicht_${t}_v${Version}.zip"
        if (Test-Path $PkgZip) { Remove-Item $PkgZip -Force }

        $pkg = [System.IO.Compression.ZipFile]::Open($PkgZip, 'Create')
        Add-FileToZip $pkg $tmpPkgManifest 'pkg_blaulicht.xml'
        Add-FileToZip $pkg $CompZip        'com_blaulicht.zip'
        Add-FileToZip $pkg $ModLastZip     'mod_blaulicht_last.zip'
        Add-FileToZip $pkg $ModStatZip     'mod_blaulicht_statistik.zip'
        if (Test-Path $LicenseFile) { Add-FileToZip $pkg $LicenseFile 'LICENSE.txt' }
        $pkg.Dispose()

        Remove-Item $tmpPkgManifest -Force

        $finalSize = [math]::Round((Get-Item $PkgZip).Length / 1KB, 1)
        Write-Host "  [OK] pkg_blaulicht_${t}_v${Version}.zip (${finalSize} KB)" -ForegroundColor Green

        # Intermediates aufraeumen
        Remove-Item $CompZip -Force
    }

} finally {
    if (Test-Path $TempComp) { Remove-Item $TempComp -Recurse -Force }
}

Write-Host ''
Write-Host '===============================' -ForegroundColor Cyan
Write-Host '  Fertig!' -ForegroundColor Green
Write-Host ''

$targets = if ($Target -eq 'all') { @('j5', 'j6') } else { @($Target) }
foreach ($t in $targets) {
    $PkgZip = Join-Path $DistDir "pkg_blaulicht_${t}_v${Version}.zip"
    $sz = [math]::Round((Get-Item $PkgZip).Length / 1KB, 1)
    Write-Host "  $( if ($t -eq 'j5') { 'Joomla 5' } else { 'Joomla 6' } ): pkg_blaulicht_${t}_v${Version}.zip (${sz} KB)"
}
Write-Host ''
