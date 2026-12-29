# Easy Webseite Generator

Nextcloud-35-App, die eine statische Vereinswebseite erzeugt. Verbindlich ist [PLAN.md](PLAN.md): Ziel, Architektur, Arbeitsschritte, Design (Kapitel 13). Vor jedem Schritt das passende Kapitel lesen und danach den Fortschritt in Kapitel 14 pflegen.

## Grenzen

- Nie auf die Nextcloud des Vereins, die bestehende Webseite, Domain oder DNS zugreifen.
- Keine Konten anlegen, keine Entwicklerzugänge beantragen, keine Bedingungen bestätigen.
- Zugangsdaten nie erfragen, ausgeben oder ins Repo schreiben.
- Keine Sicherheitsprüfung abschalten oder umgehen, auch nicht mit `--no-verify`.
- Offene Fragen stellen, nichts annehmen. Währenddessen an unabhängigen Teilen weiterarbeiten.
- Änderungen über Branch und Pull Request, mergen nur bei grüner CI.
- Das Design in `design/` ist freigegeben. Nicht ohne Rückfrage ändern.

## Regeln

- Oberfläche, Doku und Commits auf Deutsch, Bezeichner im Code auf Englisch.
- Keine Vereinsdaten im Code. Tests verwenden den erfundenen „Musterverein“.
- Nur `OCP` verwenden, nie `OC`. So wenige Abhängigkeiten wie möglich.
- Jede Route prüft Rechte auf dem Server, Standard ist verboten. Keine öffentlichen Routen. CSRF-Schutz nie bei Routen abschalten, die etwas ändern.
- Neue Eingabefelder brauchen einen Eintrag in `lib/Content/ContentSchema.php`, `lib/Content/SiteDataMapper.php` und `src/sections.js`.
- Neue Tabellen und Einstellungen auch in `tests/zustand.php` eintragen, sonst verändert der Integrationstest die Testinstanz.
- Quellen liegen in `lib/Source/`. Ein Fehler darf den letzten erfolgreichen Stand nie überschreiben.
- Fremde Server nur über `lib/Source/WebClient.php` abfragen. Tests rufen nie echte Netzwerke auf, Beispielbeiträge legt `tests/beitraege.php` an.
- Schlüssel nur als vertraulicher Wert über `IAppConfig`, nie in Protokolle, Fehlermeldungen oder Adressen.
- Alle Ausgaben je nach Stelle maskieren (HTML, Attribut, URL). Links nur `https`, `mailto`, `tel`.
- Netzwerk nur zu festen Adressen über den HTTP-Client von Nextcloud, mit Größen- und Zeitgrenze.
- XML ohne externe Entitäten. Zielpfade auflösen und prüfen. Eigene Dateinamen vergeben.
- Keine Fotos, internen Dokumente oder Kalenderlinks ins Repo.

Vollständig: PLAN.md, Kapitel 7.

## Befehle

```sh
tools/einrichten.sh      # einmalig: gitleaks und Commit-Schutz
composer install && npm ci
npm run build            # Oberfläche bauen (js/, css/)
npm run lint
composer cs              # Codestil, beheben mit composer cs:fix
composer stan
composer test
composer pruefe-info     # info.xml gegen das App-Store-Schema
dev/start.sh             # Nextcloud 35 auf http://localhost:8035, Webspace auf :8036, FTPS-Testserver
npm test                 # Unit-Tests der Oberfläche
tests/integration.sh     # Rechte, Speichern, Termine, Fotos und Bedienung gegen diese Nextcloud
tools/paket.sh           # Release-Paket mit Prüfsumme nach build/
npm run beispiel         # Beispielseite nach build/beispiel/, dazu Referenz und Vorlage
npm run test:browser     # Browsertests, vorher npm run beispiel
npm run design           # Platzhalterbilder und Schrift für design/index.html
```

`composer` braucht als root `COMPOSER_ALLOW_SUPERUSER=1`. Empfohlen ist Node 24, wie in der CI.
