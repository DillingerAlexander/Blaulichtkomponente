#Requires -Version 5.1
<#
.SYNOPSIS
    Pre-Deployment-Check-Script fuer com_blaulicht (Joomla 5/6 Komponente)

.DESCRIPTION
    Fuehrt vor jedem Server-Upload automatisierte Qualitaetspruefungen durch:
    - PHPUnit-Tests
    - PHPCS Code-Style-Pruefung
    - Legacy-Code-Scan (verbotene Patterns)
    - PHP-Syntax-Check

.NOTES
    Bei kritischen Fehlern (PHPUnit, Legacy-Code, Syntax) wird mit Exit-Code 1 abgebrochen.
    PHPCS-Fehler fuehren nur zu einer Warnung, da der Server andere Standards haben kann.
#>

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

# Projektstamm-Verzeichnis (Skript befindet sich im Projektstamm)
$ProjectRoot = $PSScriptRoot
$SrcDir      = Join-Path $ProjectRoot 'src'
$TestsDir    = Join-Path $ProjectRoot 'tests\Unit'

# Zaehler fuer Warnungen (nicht-kritische Fehler)
$WarningCount = 0
# Flag fuer kritische Fehler
$CriticalError = $false

# ---------------------------------------------------------------------------
# Hilfsfunktionen
# ---------------------------------------------------------------------------

function Write-Header {
    param([string]$Text)
    Write-Host ''
    Write-Host ('=' * 60) -ForegroundColor Cyan
    Write-Host "  $Text" -ForegroundColor Cyan
    Write-Host ('=' * 60) -ForegroundColor Cyan
}

function Write-StepInfo {
    param([string]$Text)
    Write-Host ''
    Write-Host "[CHECK] $Text" -ForegroundColor Yellow
}

function Write-Success {
    param([string]$Text)
    Write-Host "[OK]    $Text" -ForegroundColor Green
}

function Write-Warning_ {
    param([string]$Text)
    Write-Host "[WARN]  $Text" -ForegroundColor DarkYellow
}

function Write-Failure {
    param([string]$Text)
    Write-Host "[FAIL]  $Text" -ForegroundColor Red
}

function Exit-WithError {
    param([string]$Message)
    Write-Host ''
    Write-Host ('!' * 60) -ForegroundColor Red
    Write-Host "  ABBRUCH: $Message" -ForegroundColor Red
    Write-Host ('!' * 60) -ForegroundColor Red
    Write-Host ''
    exit 1
}

# ---------------------------------------------------------------------------
# Vorbedingungen pruefen
# ---------------------------------------------------------------------------

Write-Header 'com_blaulicht — Pre-Deployment-Check'
Write-Host "  Projektpfad: $ProjectRoot" -ForegroundColor Gray
Write-Host "  Datum/Zeit:  $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')" -ForegroundColor Gray

# Pruefen ob src/ Verzeichnis existiert
if (-not (Test-Path $SrcDir)) {
    Exit-WithError "Quellverzeichnis nicht gefunden: $SrcDir"
}

# PHP-Verfuegbarkeit pruefen
try {
    $phpVersion = & php -r 'echo PHP_VERSION;' 2>&1
    Write-Host "  PHP-Version: $phpVersion" -ForegroundColor Gray
} catch {
    Exit-WithError 'PHP nicht gefunden. Bitte PHP im PATH registrieren.'
}

# ---------------------------------------------------------------------------
# CHECK 1: PHPUnit-Tests
# ---------------------------------------------------------------------------

Write-Header 'Check 1/4 — PHPUnit Tests'
Write-StepInfo 'Fuehre Unit-Tests aus...'

$PhpUnitBin = Join-Path $ProjectRoot 'vendor\bin\phpunit'

# Pruefe ob phpunit vorhanden ist
if (-not (Test-Path $PhpUnitBin) -and -not (Test-Path "$PhpUnitBin.bat")) {
    Write-Warning_ 'vendor/bin/phpunit nicht gefunden — Tests werden uebersprungen.'
    Write-Warning_ 'Hinweis: "composer install" ausfuehren um Abhaengigkeiten zu installieren.'
    $WarningCount++
} elseif (-not (Test-Path $TestsDir)) {
    Write-Warning_ "Test-Verzeichnis nicht gefunden: $TestsDir — Tests werden uebersprungen."
    $WarningCount++
} else {
    # PHPUnit ausfuehren (ohne Coverage fuer Geschwindigkeit)
    $phpUnitOutput = & php $PhpUnitBin $TestsDir '--no-coverage' 2>&1
    $phpUnitExit   = $LASTEXITCODE

    # Ausgabe anzeigen
    $phpUnitOutput | ForEach-Object { Write-Host "  $_" -ForegroundColor Gray }

    if ($phpUnitExit -ne 0) {
        Write-Failure 'PHPUnit-Tests fehlgeschlagen!'
        Exit-WithError 'Unit-Tests sind nicht gruen. Deployment abgebrochen.'
    } else {
        Write-Success 'Alle Unit-Tests bestanden.'
    }
}

# ---------------------------------------------------------------------------
# CHECK 2: PHPCS Code-Style
# ---------------------------------------------------------------------------

Write-Header 'Check 2/4 — PHPCS Code-Style (PSR-12)'
Write-StepInfo 'Pruefe Code-Style nach PSR-12...'

$PhpCsBin = Join-Path $ProjectRoot 'vendor\bin\phpcs'

if (-not (Test-Path $PhpCsBin) -and -not (Test-Path "$PhpCsBin.bat")) {
    Write-Warning_ 'vendor/bin/phpcs nicht gefunden — PHPCS wird uebersprungen.'
    Write-Warning_ 'Hinweis: "composer install" ausfuehren um Abhaengigkeiten zu installieren.'
    $WarningCount++
} else {
    $phpcsOutput = & php $PhpCsBin '--standard=PSR12' $SrcDir '--extensions=php' 2>&1
    $phpcsExit   = $LASTEXITCODE

    if ($phpcsExit -ne 0) {
        # Nur Warnung — kein Abbruch (Server kann andere Standards haben)
        Write-Warning_ 'PHPCS hat Code-Style-Verletztungen gefunden (kein Abbruch):'
        $phpcsOutput | ForEach-Object { Write-Host "  $_" -ForegroundColor DarkYellow }
        Write-Warning_ 'Tipp: "vendor/bin/phpcbf --standard=PSR12 src/" korrigiert viele Fehler automatisch.'
        $WarningCount++
    } else {
        Write-Success 'Code-Style entspricht PSR-12.'
    }
}

# ---------------------------------------------------------------------------
# CHECK 3: Legacy-Code-Scan
# ---------------------------------------------------------------------------

Write-Header 'Check 3/4 — Legacy-Code-Scan'
Write-StepInfo 'Scanne auf verbotene Code-Patterns...'

# Verbotene Patterns mit Beschreibung
$ForbiddenPatterns = @(
    @{ Pattern = 'JFactory';    Description = 'JFactory ist verboten — stattdessen DI-Container verwenden' },
    @{ Pattern = 'jimport';     Description = 'jimport() ist verboten — stattdessen use-Statements verwenden' },
    @{ Pattern = '\$_GET';      Description = '$_GET ist verboten — stattdessen $input->get() verwenden' },
    @{ Pattern = '\$_POST';     Description = '$_POST ist verboten — stattdessen $input->get() verwenden' },
    @{ Pattern = '\$_REQUEST';  Description = '$_REQUEST ist verboten — stattdessen $input->get() verwenden' },
    @{ Pattern = 'SELECT \*';   Description = 'SELECT * ist verboten — immer explizite Felder angeben' }
)

# Alle PHP-Dateien im src/ Verzeichnis sammeln
$PhpFiles = Get-ChildItem -Path $SrcDir -Recurse -Filter '*.php' -ErrorAction SilentlyContinue

if ($null -eq $PhpFiles -or $PhpFiles.Count -eq 0) {
    Write-Warning_ "Keine PHP-Dateien in $SrcDir gefunden."
    $WarningCount++
} else {
    Write-Host "  Pruefe $($PhpFiles.Count) PHP-Datei(en)..." -ForegroundColor Gray

    $LegacyFound = $false

    foreach ($ForbiddenEntry in $ForbiddenPatterns) {
        $Pattern     = $ForbiddenEntry.Pattern
        $Description = $ForbiddenEntry.Description

        # Alle Dateien nach dem Pattern durchsuchen
        $Matches_ = $PhpFiles | Select-String -Pattern $Pattern -CaseSensitive -ErrorAction SilentlyContinue

        if ($Matches_ -and $Matches_.Count -gt 0) {
            $LegacyFound    = $true
            $CriticalError  = $true

            Write-Failure "Verbotenes Pattern gefunden: '$Pattern'"
            Write-Host "  Grund: $Description" -ForegroundColor Red
            Write-Host "  Fundorte:" -ForegroundColor Red

            foreach ($Match in $Matches_) {
                # Relativen Pfad berechnen fuer bessere Lesbarkeit
                $RelativePath = $Match.Path.Replace($ProjectRoot, '').TrimStart('\').TrimStart('/')
                Write-Host "    Zeile $($Match.LineNumber): $RelativePath" -ForegroundColor Red
                Write-Host "      -> $($Match.Line.Trim())" -ForegroundColor DarkRed
            }
            Write-Host ''
        }
    }

    if ($LegacyFound) {
        Exit-WithError 'Legacy-Code oder verbotene Patterns gefunden. Deployment abgebrochen.'
    } else {
        Write-Success 'Keine verbotenen Patterns gefunden.'
    }
}

# ---------------------------------------------------------------------------
# CHECK 4: PHP-Syntax-Check
# ---------------------------------------------------------------------------

Write-Header 'Check 4/4 — PHP-Syntax-Check'
Write-StepInfo 'Pruefe PHP-Syntax aller Quelldateien...'

# Alle PHP-Dateien erneut laden (falls noch nicht geschehen)
if ($null -eq $PhpFiles) {
    $PhpFiles = Get-ChildItem -Path $SrcDir -Recurse -Filter '*.php' -ErrorAction SilentlyContinue
}

if ($null -eq $PhpFiles -or $PhpFiles.Count -eq 0) {
    Write-Warning_ "Keine PHP-Dateien in $SrcDir gefunden — Syntax-Check uebersprungen."
    $WarningCount++
} else {
    Write-Host "  Pruefe Syntax von $($PhpFiles.Count) PHP-Datei(en)..." -ForegroundColor Gray

    $SyntaxErrors = @()

    foreach ($File in $PhpFiles) {
        # php -l gibt bei Fehler Exit-Code 255 zurueck
        $lintOutput = & php '-l' $File.FullName 2>&1
        $lintExit   = $LASTEXITCODE

        if ($lintExit -ne 0) {
            $RelativePath  = $File.FullName.Replace($ProjectRoot, '').TrimStart('\').TrimStart('/')
            $SyntaxErrors += [PSCustomObject]@{
                File    = $RelativePath
                Message = ($lintOutput -join ' ').Trim()
            }
        }
    }

    if ($SyntaxErrors.Count -gt 0) {
        Write-Failure "$($SyntaxErrors.Count) PHP-Syntaxfehler gefunden:"
        foreach ($SyntaxError in $SyntaxErrors) {
            Write-Host "  Datei:   $($SyntaxError.File)" -ForegroundColor Red
            Write-Host "  Fehler:  $($SyntaxError.Message)" -ForegroundColor DarkRed
            Write-Host ''
        }
        Exit-WithError 'PHP-Syntaxfehler gefunden. Deployment abgebrochen.'
    } else {
        Write-Success "PHP-Syntax aller $($PhpFiles.Count) Datei(en) korrekt."
    }
}

# ---------------------------------------------------------------------------
# Zusammenfassung
# ---------------------------------------------------------------------------

Write-Host ''
Write-Host ('=' * 60) -ForegroundColor Green
Write-Host ''

if ($WarningCount -gt 0) {
    Write-Host "  $WarningCount Warnung(en) aufgetreten — siehe oben." -ForegroundColor DarkYellow
    Write-Host ''
}

Write-Host '  [OK] Alle Checks bestanden - bereit fuer Deployment' -ForegroundColor Green
Write-Host ''
Write-Host ('=' * 60) -ForegroundColor Green
Write-Host ''

exit 0
