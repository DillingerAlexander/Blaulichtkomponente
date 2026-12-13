# Blaulicht Komponente — Projektplan

## Vision
Freie, moderne Joomla 5/6-Komponente für Hilfsorganisationen zur Verwaltung und
Darstellung von Einsatzberichten. Vollständiger Ersatz der eingestellten
Einsatzkomponente (com_einsatzkomponente).

## Feature-Übersicht

### Kern (v1.0)
- Einsatzverwaltung (CRUD, Kategorien, Einsatzarten, Alarmierungsarten)
- Fahrzeugverwaltung (Fuhrpark, Aufgebot je Einsatz)
- Bildergalerie pro Einsatz
- Einsatzkarte (OpenStreetMap, iframe-basiert)
- Statistiken (Jahr, Monat, Art)
- Responsive Frontend (Bootstrap 5)
- ACL-Integration (Joomla-Rechtesystem)
- Module: letzte Einsätze, Statistik-Widget

### Erweiterungen (v1.1)
- REST API (Joomla API-Komponente, JSON:API)
- ALAMOS-Import (FirEmergency-Schnittstelle)
- Unwetterwarnungs-Modul (DWD-API)

### Zukunft (v2.0)
- Mehrere Organisationen (Mandantenfähig)
- App-Push-Benachrichtigungen

---

## Datenbankmodell

```
#__blaulicht_einsaetze
  id, titel, beschreibung, datum_alarm, datum_ende,
  einsatzart_id, kategorie_id, einsatzort, lat, lng,
  einsatzleiter, alarmierungsart_id, state, created, modified

#__blaulicht_einsatzarten
  id, name, farbe, icon, ordering, state

#__blaulicht_alarmierungsarten
  id, name, ordering, state

#__blaulicht_kategorien
  id, name, beschreibung, parent_id, ordering, state

#__blaulicht_fahrzeuge
  id, name, kurzname, funkrufname, baujahr, bild, ordering, state

#__blaulicht_einsatz_fahrzeuge   [n:m]
  einsatz_id, fahrzeug_id, besatzung

#__blaulicht_einsatz_bilder
  id, einsatz_id, dateiname, beschreibung, ordering
```

---

## Sprint-Plan

### Sprint 1 — Grundgerüst (Woche 1-2)
- [ ] Verzeichnisstruktur anlegen
- [ ] manifest.xml (com_blaulicht)
- [ ] provider.php + Services/
- [ ] Basis-Controller + Router
- [ ] SQL Install-Script
- [ ] PHPUnit-Setup + erster Smoke-Test
- [ ] .claude/settings.json (Hooks)

**Definition of Done:** Komponente installierbar, Backend erreichbar

### Sprint 2 — Einsatz-CRUD Backend (Woche 3-4)
- [ ] Model: Einsatz, Einsaetze
- [ ] View: Einsatz (Form), Einsaetze (Liste)
- [ ] Controller: Einsatz
- [ ] Formular: einsatz.xml
- [ ] Tabellen: Einsatzarten, Alarmierungsarten, Kategorien
- [ ] Unit Tests: Models
- [ ] ACL: access.xml

**Definition of Done:** Einsätze vollständig im Backend verwaltbar

### Sprint 3 — Fahrzeuge + Bilder (Woche 5)
- [ ] Fahrzeugverwaltung (CRUD)
- [ ] n:m Fahrzeug-Einsatz-Verknüpfung
- [ ] Bildupload (Joomla Media Manager)
- [ ] Unit Tests

**Definition of Done:** Fahrzeuge anlegen, Einsatz zuordnen, Bilder hochladen

### Sprint 4 — Frontend (Woche 6-7)
- [ ] View: Einsatzliste (Filter Jahr/Monat/Art)
- [ ] View: Einsatz-Detail
- [ ] View: Fahrzeugliste
- [ ] View: Statistiken
- [ ] ~~Leaflet.js Einsatzkarte~~ (iframe-Lösung ausreichend)
- [ ] Responsive CSS

**Definition of Done:** Vollständiges Frontend, mobiloptimiert

### Sprint 5 — Module (Woche 8)
- [x] mod_blaulicht_last (letzte X Einsätze)
- [ ] mod_blaulicht_statistik (Widget)
- [ ] Unit Tests Module

### Sprint 6 — REST API + FFagent Importer (Woche 9)
- [ ] API-Komponente (com_blaulicht/api/)
- [ ] Endpunkt: GET /v1/blaulicht/einsaetze
- [ ] Endpunkt: GET /v1/blaulicht/einsaetze/{id}
- [ ] Endpunkt: GET /v1/blaulicht/fahrzeuge
- [ ] Endpunkt: GET /v1/blaulicht/statistiken
- [ ] API-Authentifizierung
- [ ] OpenAPI-Dokumentation
- [ ] **plg_blaulicht_ffagent** — XML-Upload-Importer (bestehende Script-Logik)
- [ ] Upload-Formular im Backend (View: ffagentimport)
- [ ] Fahrzeug- + Einsatzart-Auto-Anlage
- [ ] Fixture: tests/fixtures/ffagent_sample.xml

### Sprint 7 — ALAMOS/FirEmergency Import (Woche 10)
- [ ] Import-Plugin (plg_blaulicht_alamos)
- [ ] XML/JSON Parser für ALAMOS-Format
- [ ] FirEmergency-Schnittstelle
- [ ] Automatischer Import via CLI

### Sprint 8 — Qualität & Release (Woche 11-12)
- [ ] Vollständige PHPUnit-Testabdeckung (>70%)
- [ ] Joomla 6 Kompatibilitätstest
- [ ] Installationspaket (.zip)
- [ ] Migrationsskript von alter Einsatzkomponente
- [ ] Dokumentation (README, CHANGELOG)

---

## Verzeichnisstruktur

```
com_blaulicht/
├── CLAUDE.md
├── composer.json
├── phpunit.xml
├── .claude/
│   ├── settings.json          # Hooks
│   └── rules/
│       ├── php-standards.md   # PHP-Regeln
│       └── joomla-api.md      # Joomla-spezifische Regeln
├── src/
│   ├── administrator/
│   │   └── components/com_blaulicht/
│   │       ├── blaulicht.xml  # manifest
│   │       ├── services/
│   │       │   └── provider.php
│   │       ├── src/
│   │       │   ├── Controller/
│   │       │   ├── Model/
│   │       │   ├── View/
│   │       │   ├── Table/
│   │       │   ├── Helper/
│   │       │   └── Extension/
│   │       │       └── BlaulichtComponent.php
│   │       ├── forms/
│   │       ├── sql/
│   │       │   ├── install.mysql.utf8.sql
│   │       │   └── updates/
│   │       ├── tmpl/
│   │       └── language/de-DE/
│   ├── components/com_blaulicht/
│   │   ├── services/
│   │   │   └── provider.php
│   │   ├── src/
│   │   │   ├── Controller/
│   │   │   ├── Model/
│   │   │   └── View/
│   │   ├── tmpl/
│   │   └── language/de-DE/
│   └── api/components/com_blaulicht/
│       ├── services/
│       └── src/
│           └── Controller/
├── modules/
│   ├── mod_blaulicht_last/
│   └── mod_blaulicht_statistik/
├── plugins/
│   └── blaulicht/
│       └── alamos/
└── tests/
    ├── Unit/
    └── Integration/
```

---

## Joomla 5/6 Kompatibilitäts-Checkliste

- [x] Namespaced PHP (kein Legacy-Autoloading)
- [x] MVCFactory Pattern
- [x] Web Asset Manager (`joomla.asset.json`)
- [x] Services-Container (provider.php)
- [x] Joomla Router (kein Legacy-Router)
- [x] API-Komponente
- [x] Bootstrap 5
- [x] Kein jQuery
- [ ] Joomla 6 Breaking Changes prüfen (laufend)
