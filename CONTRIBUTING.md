# Mitmachen bei der Blaulicht Komponente

Danke, dass du helfen willst! Ob Fehlermeldung, Übersetzung oder Code: Jeder Beitrag hilft den
Wehren und Organisationen, die die Komponente nutzen.

## Ein KI-basiertes Projekt

Die Blaulicht Komponente ist vollständig mit Künstlicher Intelligenz entstanden. Code, Analysen und
Issues wurden mit KI erstellt; der Maintainer steuert das Projekt, testet und entscheidet über
Veröffentlichungen. Für dich heißt das:

- **Menschliche Reviews sind besonders wertvoll.** Wenn du PHP und Joomla kennst, schau gern
  kritisch in den Code, auch ohne eigene Änderung. Auffälligkeiten bitte als Issue melden.
- **Du darfst selbst KI nutzen.** Teste deine Änderungen aber vor dem Einreichen auf einer echten
  Joomla-Installation und kreuze im Pull Request an, dass KI beteiligt war.
- **Du bleibst verantwortlich** für das, was du einreichst, egal ob von Hand oder mit KI geschrieben.

## Fehler melden und Wünsche äußern

- **Fehler:** [Neues Issue → „Fehler melden“](../../issues/new/choose). Bitte immer Joomla-, PHP- und
  Komponenten-Version angeben und die Fehlermeldung wörtlich einfügen
  (Joomla: *System → Globale Konfiguration → Server → Fehler berichten: Maximum*).
- **Feature-Wunsch:** [Neues Issue → „Feature-Wunsch“](../../issues/new/choose).
- **Fragen zur Einrichtung:** lieber im [Forum](https://www.blaulichtkomponente.de/forum).
- **Sicherheitslücken:** nicht öffentlich, siehe [SECURITY.md](SECURITY.md).

Schau vorher kurz, ob es schon ein Issue dazu gibt.

## Branches

| Branch | Zweck |
|---|---|
| `master` | Veröffentlichte Versionen |
| `beta` | Entwicklungsstand — **Pull Requests bitte gegen `beta`** |

## Pull Requests

1. Repository forken und von `beta` einen Branch anlegen, z. B. `fix/bilder-exif-drehung`
   oder `feature/karte-ausblenden`.
2. Änderung umsetzen, Tests und Code-Style prüfen (siehe unten).
3. Pull Request gegen `beta` öffnen und das zugehörige Issue verlinken (`Fixes #12`).
4. Ein PR = ein Thema. Lieber mehrere kleine PRs als einen großen.

Commit-Nachrichten auf Deutsch, mit Präfix: `Fix: …`, `Feature: …`, `Refactor: …`, `Docs: …`.

## Entwicklungsumgebung

```bash
composer install

# Tests
vendor/bin/phpunit tests/

# Code-Style
vendor/bin/phpcs --standard=Joomla src/
```

Installierbare Pakete baust du mit `build.ps1` (Windows PowerShell 5.1, oder PowerShell 7 unter
Linux/macOS). Die ZIPs für Joomla 5 und 6 landen in `dist/`. `build.sh` ist veraltet und baut nur
die Komponente ohne Mediendateien und Module — bitte nicht für Test-Pakete verwenden.

Schemaänderungen kommen als neue Datei `sql/updates/<version>.sql` dazu, z. B. `1.0.4.sql`
(nicht mehr `*.mysql.utf8.sql`).

## Coding-Regeln

Die Komponente ist eine reine Joomla-5/6-Neuentwicklung. Bitte halte dich an diese Regeln:

**PHP**
- `declare(strict_types=1);` in jeder PHP-Datei, Type Hints für Parameter und Rückgabewerte
- PSR-12 + Joomla Coding Standards
- Namespace-Root: `Blaulicht\Component\Blaulicht` (`…\Administrator`, `…\Site`, `…\Api`)
- Kein Legacy-Code: kein `JFactory`, `JDatabase`, `jimport`
- Kein direkter Zugriff auf `$_GET`/`$_POST` — immer `$app->getInput()`
- Klassen möglichst unter 200 Zeilen, sonst aufteilen

**Datenbank**
- Datenbank über `$this->getDatabase()` bzw. den DI-Container, nie selbst instanziieren
- Immer Prepared Statements (`$query->bind()`), kein `SELECT *`
- Tabellennamen immer mit Präfix `#__blaulicht_…`
- Schemaänderungen als neues Update-Skript in `sql/updates/` **und** in `install.mysql.utf8.sql`;
  SQL muss auf MySQL 8 **und** MariaDB laufen

**Frontend**
- Bootstrap 5, Vanilla JS — kein jQuery
- Keine externen CDNs, Assets über den Web Asset Manager (`joomla.asset.json`)
- Keine Inline-Styles, sondern CSS-Dateien

**Sicherheit**
- Ausgaben escapen (`$this->escape()`, `htmlspecialchars()`)
- CSRF-Token bei allen POST-Formularen, Rechte über `access.xml` und `$user->authorise()`

**Texte**
- Keine fest eingebauten Texte: alles in die Sprachdateien (`language/de-DE/…`, `language/en-GB/…`)
- Schlüssel-Format: `COM_BLAULICHT_[BEREICH]_[BESCHREIBUNG]`
- Deutsch ist die Primärsprache; neue Schlüssel bitte in beiden Sprachen anlegen

## Lizenz

Mit deinem Beitrag erklärst du dich einverstanden, dass er unter der
[GNU GPL v2 oder später](LICENSE.txt) veröffentlicht wird.
