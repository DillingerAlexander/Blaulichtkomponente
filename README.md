# com_blaulicht — Blaulicht Komponente für Joomla 5/6

Joomla-Komponente zur Verwaltung und Veröffentlichung von Einsatzberichten für Hilfsorganisationen
(Feuerwehr, THW, Rettungsdienst etc.). Neuentwicklung nach Joomla-5/6-Standards, angelehnt an das
Konzept der früheren Einsatzkomponente (com_einsatzkomponente).

Website, Downloads und Forum: [blaulichtkomponente.de](https://www.blaulichtkomponente.de)

> **🤖 Hinweis: Dieses Projekt ist KI-basiert.**
> Die Blaulicht Komponente ist vollständig mit Künstlicher Intelligenz entstanden: Code, Fehleranalysen
> und Issues wurden mit KI erstellt. Der Maintainer gibt die Richtung vor, testet die Ergebnisse auf
> echten Joomla-Seiten und entscheidet, was veröffentlicht wird.
> KI macht Fehler, manchmal andere als ein Mensch. Tests, Fehlermeldungen und ein kritischer Blick
> von Joomla- und PHP-Kundigen sind deshalb besonders wertvoll. Wie du dabei hilfst, steht unter
> [Mitmachen](#mitmachen).

## Features

- Einsatzverwaltung mit Alarm- und Endezeit, Einsatzart, Kategorie/Alarmstichwort, Fahrzeugen und Wachen
- Laufende Einsatznummer pro Jahr (automatisch)
- Bildergalerie je Einsatz mit automatischer Verkleinerung und Thumbnails
- Einsatzort-Karte (OpenStreetMap, optional Google Maps)
- Migration aus der Einsatzkomponente (com_einsatzkomponente)
- FFagent-Import (XML)
- Module: Letzte Einsätze, Statistik, Einsatzarten-Diagramm
- Mehrsprachig (Deutsch / Englisch)
- Kompatibel mit Joomla 5.x und 6.x

**Geplant:** REST API (`/api/index.php/v1/blaulicht/...`), Import-Schnittstellen (z. B. Alamos).
Den aktuellen Stand findest du in den [Issues](../../issues).

## Voraussetzungen

| Komponente | Version |
|---|---|
| Joomla | 5.x / 6.x |
| PHP | 8.2+ |
| MySQL / MariaDB | 8.0+ / 10.6+ |

## Installation

1. Paket `pkg_blaulicht_j5_*.zip` bzw. `pkg_blaulicht_j6_*.zip` von
   [blaulichtkomponente.de](https://www.blaulichtkomponente.de) herunterladen
2. Unter **System → Erweiterungen → Installieren** hochladen
3. Unter **Komponenten → Blaulicht** aufrufen
4. Menüpunkt im Frontend anlegen (Einsatzliste bzw. Einsatzbericht)

## Aufbau

```
src/
├── administrator/components/com_blaulicht/   # Backend (MVC)
│   ├── src/Controller/  src/Model/  src/View/
│   ├── forms/                                # Joomla Form-XML
│   ├── sql/                                  # Install- und Update-Skripte
│   └── tmpl/                                 # Admin-Templates
├── components/com_blaulicht/                 # Frontend (MVC)
├── api/components/com_blaulicht/             # REST API (im Aufbau)
├── media/com_blaulicht/                      # JS, Bilder, Web Assets
└── packages/pkg_blaulicht.xml                # Paket-Manifest
modules/                                      # Frontend-Module
plugins/                                      # Plugins (Importe)
tests/                                        # PHPUnit-Tests
```

## Mitmachen

Fehlermeldungen, Ideen und Pull Requests sind willkommen. Wie das abläuft, steht in
[CONTRIBUTING.md](CONTRIBUTING.md). Sicherheitslücken bitte **nicht** als öffentliches Issue melden,
sondern wie in [SECURITY.md](SECURITY.md) beschrieben.

## Lizenz

GNU General Public License v2.0 oder später — siehe [LICENSE.txt](LICENSE.txt)

## Autor

Alexander Dillinger — [blaulichtkomponente.de](https://www.blaulichtkomponente.de) — info@blaulichtkomponente.de
