#!/usr/bin/env bash
# =============================================================================
# build.sh — Build-Script fuer com_blaulicht
#
# Erstellt ein installierbares Joomla-ZIP-Paket aus den Quelldateien unter src/.
# Kompatibel mit Git Bash (Windows), WSL und nativem Linux/macOS.
#
# Aufruf:
#   bash build.sh
#   # oder nach chmod +x:
#   ./build.sh
#
# Das Script ist idempotent — mehrfaches Ausfuehren ist problemlos.
# =============================================================================

set -euo pipefail

# ---------------------------------------------------------------------------
# Pfade (relativ zum Skript-Verzeichnis, damit der Aufruf aus jedem
# Arbeitsverzeichnis heraus funktioniert)
# ---------------------------------------------------------------------------
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SRC_DIR="${SCRIPT_DIR}/src"
MANIFEST="${SRC_DIR}/administrator/components/com_blaulicht/blaulicht.xml"
DIST_DIR="${SCRIPT_DIR}/dist"

# ---------------------------------------------------------------------------
# Hilfsfunktionen
# ---------------------------------------------------------------------------
info()    { printf '\033[0;36m%s\033[0m\n' "$*"; }
success() { printf '\033[0;32m%s\033[0m\n' "$*"; }
warn()    { printf '\033[0;33m%s\033[0m\n' "$*" >&2; }
die()     { printf '\033[0;31mFEHLER: %s\033[0m\n' "$*" >&2; exit 1; }

# ---------------------------------------------------------------------------
# Voraussetzungen pruefen
# ---------------------------------------------------------------------------
# zip-Befehl ermitteln: native zip bevorzugt, auf Windows-Systemen (Git Bash /
# WSL) kann powershell.exe als Fallback genutzt werden.
ZIP_CMD=""
if command -v zip >/dev/null 2>&1; then
    ZIP_CMD="native"
elif command -v powershell.exe >/dev/null 2>&1; then
    ZIP_CMD="powershell"
    warn "  'zip' nicht gefunden — nutze PowerShell als Fallback (Windows)."
else
    die "'zip' ist nicht installiert und PowerShell ist nicht verfuegbar.\nBitte installieren: apt install zip  (oder choco install zip auf Windows)."
fi

command -v grep >/dev/null 2>&1 || die "'grep' ist nicht verfuegbar."

[[ -f "${MANIFEST}" ]] || die "Manifest nicht gefunden: ${MANIFEST}"

# ---------------------------------------------------------------------------
# Version aus blaulicht.xml auslesen
# ---------------------------------------------------------------------------
# Extrahiert den Inhalt des <version>-Tags, entfernt fuehrende/nachfolgende Leerzeichen.
# Funktioniert mit GNU grep (-oP), BSD/macOS grep (-oE) und einfachem POSIX grep + sed.
if grep -oP '' /dev/null 2>/dev/null; then
    # GNU grep mit Perl-Regex verfuegbar
    VERSION=$(grep -oP '(?<=<version>)[^<]+' "${MANIFEST}" | tr -d '[:space:]')
else
    # Fallback: POSIX-kompatibel via sed
    VERSION=$(grep '<version>' "${MANIFEST}" | sed 's|.*<version>\([^<]*\)</version>.*|\1|' | tr -d '[:space:]')
fi

[[ -n "${VERSION}" ]] || die "Version konnte nicht aus blaulicht.xml gelesen werden."

info "Blaulicht Build-Script"
printf '  Version  : %s\n' "${VERSION}"
printf '  Quelle   : %s\n' "${SRC_DIR}"

# ---------------------------------------------------------------------------
# dist/-Ordner anlegen (idempotent)
# ---------------------------------------------------------------------------
mkdir -p "${DIST_DIR}"

# ---------------------------------------------------------------------------
# Ziel-ZIP-Datei
# ---------------------------------------------------------------------------
ZIP_NAME="com_blaulicht_v${VERSION}.zip"
ZIP_PATH="${DIST_DIR}/${ZIP_NAME}"

# Alte Version des ZIPs loeschen, damit das Script idempotent bleibt
if [[ -f "${ZIP_PATH}" ]]; then
    rm -f "${ZIP_PATH}"
    printf '  Alte ZIP-Datei geloescht: %s\n' "${ZIP_NAME}"
fi

# ---------------------------------------------------------------------------
# Temporaeres Staging-Verzeichnis aufbauen
# ---------------------------------------------------------------------------
TMP_DIR="$(mktemp -d)"

# Aufraeumen bei Abbruch oder normalem Ende
cleanup() {
    rm -rf "${TMP_DIR}"
}
trap cleanup EXIT

# ---------------------------------------------------------------------------
# Hilfsfunktion: Einen Quellteilbaum gefiltert ins Staging kopieren
#
# Parameter:
#   $1 — Quellpfad  (z. B. src/administrator/components/com_blaulicht)
#   $2 — Zielpfad   (z. B. <tmp>/administrator/components/com_blaulicht)
#
# Ausgeschlossen werden:
#   - Verzeichnisse: .git  tests  vendor  dist  node_modules  .claude
#   - Dateiendungen: .md
# ---------------------------------------------------------------------------
copy_component_tree() {
    local src="$1"
    local dst="$2"

    if [[ ! -d "${src}" ]]; then
        warn "  Uebersprungen (nicht vorhanden): ${src}"
        return 0
    fi

    mkdir -p "${dst}"

    # Alle Dateien kopieren; Verzeichnisse und Endungen per find-Pruning ausfiltern
    find "${src}" \
        \( \
            -name '.git'        -o \
            -name 'tests'       -o \
            -name 'vendor'      -o \
            -name 'dist'        -o \
            -name 'node_modules' -o \
            -name '.claude' \
        \) -prune \
        -o -type f \
        ! -name '*.md' \
        -print | while IFS= read -r file; do

        # Relativen Pfad berechnen
        rel="${file#${src}/}"
        dest_file="${dst}/${rel}"
        dest_dir="$(dirname "${dest_file}")"

        mkdir -p "${dest_dir}"
        cp "${file}" "${dest_file}"
    done
}

# ---------------------------------------------------------------------------
# Die drei Komponenten-Baeume ins Staging kopieren
# ---------------------------------------------------------------------------
printf '  Kopiere Quelldateien ...\n'

# 1. Administrator-Bereich
copy_component_tree \
    "${SRC_DIR}/administrator/components/com_blaulicht" \
    "${TMP_DIR}/administrator/components/com_blaulicht"

# 2. Site-Frontend
copy_component_tree \
    "${SRC_DIR}/components/com_blaulicht" \
    "${TMP_DIR}/components/com_blaulicht"

# 3. API
copy_component_tree \
    "${SRC_DIR}/api/components/com_blaulicht" \
    "${TMP_DIR}/api/components/com_blaulicht"

# ---------------------------------------------------------------------------
# Manifest ins ZIP-Root kopieren (Joomla-Pflicht: blaulicht.xml muss im
# Wurzelverzeichnis des ZIPs liegen, damit der Installer es findet)
# ---------------------------------------------------------------------------
cp "${MANIFEST}" "${TMP_DIR}/blaulicht.xml"

# ---------------------------------------------------------------------------
# ZIP-Archiv erstellen
# Wechsel ins Staging-Verzeichnis, damit die Pfade im ZIP relativ (ohne
# fuehrendes /) gespeichert werden — Joomla erwartet genau das.
# ---------------------------------------------------------------------------
printf '  Erstelle ZIP-Paket ...\n'

if [[ "${ZIP_CMD}" == "native" ]]; then
    # Nativer zip-Befehl (Linux / macOS / WSL mit zip-Paket)
    (
        cd "${TMP_DIR}"
        zip -r -9 -q "${ZIP_PATH}" .
    )
else
    # PowerShell-Fallback fuer Git Bash / Windows ohne zip
    # Pfade in Windows-Schreibweise umwandeln (cygpath falls verfuegbar)
    if command -v cygpath >/dev/null 2>&1; then
        WIN_TMP="$(cygpath -w "${TMP_DIR}")"
        WIN_ZIP="$(cygpath -w "${ZIP_PATH}")"
    else
        WIN_TMP="${TMP_DIR}"
        WIN_ZIP="${ZIP_PATH}"
    fi
    powershell.exe -NoProfile -NonInteractive -Command "
        Add-Type -AssemblyName System.IO.Compression.FileSystem
        [System.IO.Compression.ZipFile]::CreateFromDirectory(
            '${WIN_TMP}',
            '${WIN_ZIP}',
            [System.IO.Compression.CompressionLevel]::Optimal,
            \$false
        )
    "
fi

# ---------------------------------------------------------------------------
# Erfolgsmeldung mit Dateigroesse
# ---------------------------------------------------------------------------
if command -v du >/dev/null 2>&1; then
    # Groesse human-readable (GNU du / BSD du)
    SIZE=$(du -sh "${ZIP_PATH}" 2>/dev/null | cut -f1)
else
    SIZE="$(wc -c < "${ZIP_PATH}") Bytes"
fi

printf '\n'
success "  Fertig!"
printf '  Paket   : %s\n' "${ZIP_PATH}"
printf '  Groesse : %s\n' "${SIZE}"
printf '\n'
