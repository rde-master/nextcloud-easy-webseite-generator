# Plan: Easy Webseite Generator

Dieser Plan enthält alles, um das Projekt zu beginnen: Ziel, Architektur, Sicherheitsregeln, Arbeitsschritte und das freigegebene Design als fertigen Code (Kapitel 13). Er ist für Claude Code geschrieben und darf im öffentlichen Repo liegen, denn er enthält keine Zugangsdaten.

| | |
|---|---|
| Repo | `nextcloud-easy-webseite-generator`, öffentlich auf GitHub |
| App-ID | `easywebseitegenerator` (Nextcloud erlaubt nur Kleinbuchstaben und Unterstriche) |
| Anzeigename | Easy Webseite Generator |
| Nextcloud | nur Version 35: `min-version="35" max-version="35"` |
| PHP | ab 8.3 |
| Sprache | Oberfläche, Doku und Commits auf Deutsch, Bezeichner im Code auf Englisch |
| Erster Nutzer | Akkordeon Club Vöhringen e.V. |

## 1. Zuerst lesen: Arbeitsweise und Grenzen

**Du arbeitest selbständig.** Du darfst das Repo anlegen, Branches und Pull Requests erstellen, bei grüner CI selbst mergen und Releases veröffentlichen.

**Das darfst du nicht:**

- Auf die Nextcloud des Vereins zugreifen, sie verändern oder dort etwas installieren. Das macht der Nutzer selbst.
- Die bestehende Webseite, ihre Domain oder DNS-Einträge verändern.
- Konten anlegen, Entwicklerzugänge beantragen oder Bedingungen von Meta, Google oder anderen bestätigen.
- Zugangsdaten im Chat erfragen, ausgeben oder in Dateien im Repo schreiben.
- Eine Sicherheitsprüfung abschalten oder umgehen, damit ein Build durchläuft.

**Bei offenen Fragen fragst du nach und nimmst nichts an.** Arbeite währenddessen an Teilen weiter, die nicht davon abhängen.

**Vor dem ersten öffentlichen Push klärst du mit dem Nutzer:**

1. **Lizenz.** Sie ist noch nicht entschieden. Für den Nextcloud App Store verlangt Nextcloud AGPL-3.0-or-later oder eine dazu kompatible Lizenz.
2. **GitHub-Konto.** Zeige mit `gh auth status`, unter welchem Konto das Repo entstehen würde, und lass es dir bestätigen.

Lokal kannst du sofort beginnen.

## 2. Ziel

Eine statische Vereinswebseite auf einer einzigen Seite ersetzt WordPress. Gepflegt wird sie komplett in der Nextcloud. Die öffentliche Seite hat keinen Login, kein PHP (einzige Ausnahme: der Besucherzähler, wenn er eingeschaltet ist), keine Datenbank und keine Cookies und lädt beim Öffnen nichts von fremden Servern. Es gibt dort also keine Verwaltung, die man angreifen könnte.

Erfolgskriterien:

- Jemand ohne Technikkenntnisse ändert einen Text, prüft die Vorschau und veröffentlicht, ohne Anleitung.
- Termine, Fotos und neue Beiträge erscheinen ohne Handarbeit.
- Fällt die Nextcloud oder ein Netzwerk aus, bleibt die Webseite mit dem letzten Stand online.
- Die Webseite sieht aus wie das Design in Kapitel 13.

Nicht in Version 1: interner Mitgliederbereich, Spendenformular, mehrere Webseiten je Nextcloud, freier Seitenbaukasten.

## 3. Architektur

```text
Nextcloud 35
  Kalender ─┐
  Fotos ────┤
  PDFs ─────┼─> App: Quellen -> Zwischenspeicher -> Generator -> Prüfung -> Ablage
  Texte ────┤                                                              │
  Instagram, Facebook, YouTube                                             v
                                                     Webspace: HTML, CSS, JS, Bilder
```

| Baustein | Aufgabe |
|---|---|
| Quellen | Je Quelle eine Klasse hinter einer gemeinsamen Schnittstelle. Liefert einfache Datenobjekte. |
| Zwischenspeicher | Letzter erfolgreicher Stand je Quelle. Ein Fehler überschreibt ihn nie. |
| Inhalte | Entwurf und veröffentlichter Stand der Texte, versioniert. |
| Generator | Reine Funktion: Inhalte und Quelldaten hinein, Dateien heraus. Ohne Netzwerk, daher gut testbar. |
| Prüfung | Kontrolliert das Ergebnis, bevor etwas auf den Webspace kommt. |
| Ablage | Schnittstelle mit zwei Umsetzungen: lokaler Ordner und verschlüsselte Übertragung (SFTP oder FTPS). |

Vorgaben:

- Vereinsinhalte sind Daten in der App. Im Code stehen weder Vereinsname noch Adressen oder Links. Tests verwenden einen erfundenen „Musterverein“.
- Nur öffentliche Nextcloud-Schnittstellen (`OCP`) verwenden, nie `OC`.
- Oberfläche mit Vue und `@nextcloud/vue` in der Version, die die Doku für Nextcloud 35 nennt. Vor Beginn dort nachsehen, nicht aus dem Gedächtnis arbeiten.
- So wenige Abhängigkeiten wie möglich. Die Webseite selbst braucht keine.

Vorschlag für die Struktur:

```text
appinfo/          info.xml, Routen
lib/Controller/   Schnittstellen für die Oberfläche
lib/Middleware/   Rechteprüfung
lib/Source/       Kalender, Fotos, Instagram, Facebook, YouTube
lib/Generator/    Erzeugen und Prüfen der Seite
lib/Target/       Ablage auf dem Webspace
lib/BackgroundJob/ lib/Settings/ lib/Migration/ lib/Command/
site/             Vorlagen, style.css, seite.js, Schrift der öffentlichen Seite
src/              Vue-Oberfläche
tests/            Unit, Integration, Browser
docs/             Bedienung, Einrichtung, Update
```

## 4. Bedienung in der Nextcloud

Menüpunkt „Webseite“, sichtbar nur für Mitglieder der eingestellten Gruppe (Vorgabe: „Webseite“).

1. Links die Bereiche in der Reihenfolge der Webseite, in der Mitte die Felder, rechts die Vorschau (Computer und Handy umschaltbar).
2. Änderungen werden als Entwurf gespeichert. Öffentlich ändert sich erst etwas mit „Veröffentlichen“.
3. „Frühere Stände“ zeigt mindestens die letzten 10 Veröffentlichungen mit Datum und Person. Jeder Stand lässt sich ansehen und wiederherstellen.
4. Bearbeiten zwei Personen gleichzeitig, darf keine die Änderung der anderen unbemerkt überschreiben.
5. Eine Statusseite zeigt je Quelle den letzten erfolgreichen Abruf und Fehler in verständlichem Deutsch.

Felder je Bereich:

| Bereich | Felder |
|---|---|
| Allgemein | Vereinsname, Logo, Favicon, Akzentfarbe, Kurzbeschreibung für Suchmaschinen |
| Startbild | Bild, Bildausschnitt, Bildbeschreibung |
| Willkommen | Überschrift, Text |
| Große Veranstaltungen | bis zu 20, je: an/aus, Bild mit Link, Datum und Uhrzeit, Titel, Text, Ort, Knopftext, Link. Reihenfolge änderbar, Anzeige untereinander oder als Karussell. Nach dem Termin auf der Webseite ausgeblendet, in der App bleibt sie erhalten. |
| Termine | nur Anzeige und Hinweis, dass sie im Kalender gepflegt werden |
| Neues (Social Media) | Netzwerke an/aus, einzelne Beiträge ausblenden, oben anheften und mit der Maus sortieren |
| Orchester | Bild, Text, Probenzeiten, Repertoire (Liste), Besetzung (Liste), Fotogalerie |
| Schnupperkurs | Überschrift, Text, Bild, bis zu zwei Knöpfe mit E-Mail oder Link |
| Schüler | Text, Probenzeiten mit Hinweis, Weg ins Orchester (Stufen), Fotos |
| Verein | Stationen der Zeitleiste (empfohlen: drei), Geschichte, Downloads, Kontakt, Partnerlogo mit Link |
| Rechtliches | Impressum, Datenschutz |

- Leere Bereiche und leere Felder werden auf der Webseite vollständig weggelassen.
- Längere Texte werden in einem Editor mit Formatknöpfen bearbeitet: Absätze, zwei Größen Überschriften, fett, kursiv, unterstrichen, Listen, Links. Der Server setzt das HTML aus genau diesen Elementen neu zusammen.
- Die Akzentfarbe wird nur angenommen, wenn weiße Schrift darauf gut lesbar ist (Kontrast mindestens 4,5:1).
- Probenzeiten bestehen aus Wochentag, Beginn und Ende. Die Balkengrafik wird daraus berechnet.

Alle Mitglieder der Gruppe finden in der App links unter „Einstellungen“: Kalender, Fotoordner, Ablageziel, Zugangsschlüssel, E-Mail für Störungen. Nur Nextcloud-Administratoren wählen die Gruppe. (Geändert am 29.12.2026, siehe Kapitel 14.)

## 5. Datenquellen

### Termine

- Aus einem ausgewählten Nextcloud-Kalender, intern über `OCP\Calendar\IManager` (`newQuery`, `searchForPrincipal`). Kein öffentlicher Kalenderlink nötig.
- Alle künftigen Termine anzeigen, laufende bis zu ihrem Ende.
- Veröffentlicht werden nur Titel, Datum, Uhrzeit und Ort. Beschreibung, Teilnehmer und Anhänge nie. Als privat oder vertraulich markierte Termine werden übersprungen.
- Testfälle: ganztägig, mehrtägig, Serien mit Ausnahmen, abgesagt, Zeitumstellung, Zeitzone `Europe/Berlin`, Sonderzeichen, kein Termin vorhanden.
- Der Hintergrundjob hat keinen angemeldeten Benutzer. Das Konto, dem der Kalender gehört, kommt aus den Einstellungen.

### Fotos und Dokumente

- Ordner „Webseite“ mit Unterordnern, zum Beispiel „Startbild“, „Orchester“, „Schüler“, „Dokumente“. Was darin liegt, gilt als freigegeben. Darauf weist die App deutlich hin.
- Nur diesen Ordner lesen, keine anderen Dateien.
- Fotos neu berechnen: mehrere Größen als WebP, richtig gedreht, **ohne Metadaten** (Fotos vom Handy enthalten oft den Aufnahmeort).
- Dateityp am Inhalt erkennen, Größe und Pixelzahl begrenzen. Nicht lesbare Formate melden, nicht abbrechen. SVG nicht annehmen.
- Bildbeschreibungen werden in der App gepflegt. Fehlt eine, weist die App darauf hin.

### Instagram und Facebook

- Offizielle Schnittstellen von Meta, nur lesend, nur das eigene Konto und die eigene Seite. Aktuelle Version und nötige Rechte vor dem Bau in der Meta-Doku prüfen.
- Der Nutzer legt die Meta-App selbst an. Die Schritt-für-Schritt-Anleitung dafür steht in den Einstellungen der App (Wunsch des Nutzers, vorher `docs/`).
- Ein gemeinsamer Schlüssel der Facebook-Seite für beide Netzwerke, ohne festes Ablaufdatum. Das Instagram-Konto muss dafür professionell und mit der Seite verknüpft sein. Wird der Schlüssel ungültig, warnt die App. (Geändert am 29.12.2026, siehe Kapitel 14.)
- Bilder herunterladen und selbst ausliefern. Beiträge verlinken auf das Original.
- Steht derselbe Beitrag auf beiden Netzwerken, erscheint er einmal und gehört zu beiden Filtern. Erkennung über normalisierten Text und zeitliche Nähe. Ähnliche, aber verschiedene Beiträge dürfen nicht zusammenfallen.

### YouTube

- Zuerst den RSS-Feed des Kanals vom Server aus testen: `https://www.youtube.com/feeds/videos.xml?channel_id=<KANAL-ID>`. Geht das nicht, die YouTube Data API mit Schlüssel des Nutzers verwenden.
- Vorschaubild selbst ausliefern. Eine Verbindung zu YouTube entsteht erst nach dem Klick, über `youtube-nocookie.com`.

### Zeitplan

- Kalender und Fotos stündlich, soziale Netzwerke alle vier Stunden, über `OCP\BackgroundJob\TimedJob`. Dazu ein Knopf „Jetzt aktualisieren“.
- Automatische Läufe verwenden immer den **veröffentlichten** Text, nie den Entwurf. Ohne Änderung wird nichts hochgeladen.
- Nach drei Fehlern in Folge genau eine E-Mail an die hinterlegte Adresse und eine weitere, sobald es wieder läuft.
- Läufe dürfen sich nicht überschneiden. Laufzeit und Speicher eines gemieteten Webspace beachten: in kleinen Schritten arbeiten.

## 6. Veröffentlichen ohne halbfertige Seite

1. Seite in einem Arbeitsordner erzeugen.
2. Prüfen: HTML vollständig, alle verlinkten eigenen Dateien vorhanden, keine fremden Adressen in Bildern, Schriften, CSS oder Skripten, Größe plausibel, keine Zugangsschlüssel enthalten.
3. Zuerst neue Bilder, CSS und JS übertragen. Ihre Dateinamen enthalten eine Prüfsumme und ändern sich mit dem Inhalt.
4. `index.html` zuletzt unter einem Zwischennamen übertragen und dann umbenennen.
5. Danach nicht mehr benötigte Dateien entfernen, aber erst nach einer Schonfrist.

**Schutz des Webspace:** Die App legt im Zielordner eine Kennungsdatei und eine Liste ihrer eigenen Dateien an. Ist der Ordner beim ersten Mal weder leer noch von ihr angelegt, bricht sie ab. Sie überschreibt und löscht nur Dateien aus ihrer Liste.

Schlägt ein Schritt fehl, bleibt die bisherige Seite unverändert online.

## 7. Sicherheit

### Was nie ins Repo kommt

- Zugangsschlüssel, Passwörter, SFTP- oder FTP-Zugänge, Serverpfade
- Fotos von Personen, vor allem von Kindern
- interne Dokumente und E-Mails
- der Freigabelink des Vereinskalenders

Einrichten, **bevor** etwas veröffentlicht wird:

- `.gitignore` für `.env*`, Schlüsseldateien, `node_modules`, `vendor`, Build-Ergebnisse, `lokal/`, `bilder/` und alle Bildformate. Ausnahme ist nur ein Ordner mit selbst erzeugten Testbildern.
- `gitleaks` vor jedem Commit und zusätzlich in der CI über die ganze Historie.
- Auf GitHub: Secret Scanning mit Push Protection, Dependabot, private Meldung von Sicherheitslücken, geschützter Hauptzweig mit verpflichtender CI.
- GitHub Actions mit den kleinstmöglichen Rechten, fremde Actions auf die Commit-Prüfsumme festgelegt. Kein `pull_request_target` mit fremdem Code.
- `SECURITY.md` mit Meldeweg.

Gerät doch ein Geheimnis ins Repo: sofort dem Nutzer melden, damit er es sperrt. Löschen aus der Historie genügt nicht.

### App

- **Rechte:** Jede Route prüft serverseitig, ob die Person in der Gruppe ist. Das gilt auch für Einstellungen und Schlüssel. Die Gruppe wählen nur Administratoren. Als Quelle für Kalender und Fotos dürfen Mitglieder nur ihr eigenes Konto eintragen. Standard ist verboten.
- **CSRF:** Den Schutz von Nextcloud auf keiner Route abschalten. Keine öffentlichen Routen anlegen.
- **Schlüssel:** Als vertraulicher Wert über `IAppConfig` speichern, damit Nextcloud sie verschlüsselt. Die Oberfläche zeigt nur „hinterlegt“ oder „fehlt“. Nie in Protokolle, Fehlermeldungen oder Adressen schreiben, auch nicht über Ausnahmen des HTTP-Clients.
- **Ausgabe:** Alle Texte je nach Stelle maskieren (HTML, Attribut, URL). Das gilt auch für Kalender und soziale Netzwerke. Links nur mit `https`, `mailto` und `tel`.
- **Netzwerk:** Nur feste Adressen über den HTTP-Client von Nextcloud. Bilder nur von erwarteten Servern, nur per HTTPS, mit Größen- und Zeitgrenze, danach neu berechnen.
- **XML:** Feeds ohne externe Entitäten lesen.
- **Pfade:** Zielpfade auflösen und prüfen, dass sie im Zielordner bleiben. Keine Dateinamen aus Uploads übernehmen, sondern eigene vergeben.
- **Übertragung:** Bei SFTP den Serverschlüssel prüfen, bei FTPS das Zertifikat. Unverschlüsseltes FTP nicht anbieten.
- **Vorschau:** In einem abgeschotteten iframe (`sandbox`), damit Inhalte nicht auf die Nextcloud zugreifen.
- **Protokoll:** Festhalten, wer wann veröffentlicht oder wiederhergestellt hat.

### Öffentliche Seite

Die App erzeugt eine `.htaccess` mit:

```apache
Options -Indexes
<IfModule mod_headers.c>
  Header always set Content-Security-Policy "default-src 'none'; img-src 'self'; font-src 'self'; style-src 'self'; style-src-attr 'unsafe-inline'; script-src 'self'; connect-src 'self'; frame-src https://www.youtube-nocookie.com; base-uri 'none'; form-action 'none'; frame-ancestors 'none'"
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
</IfModule>
```

`style-src-attr` ist nötig, weil das Design Positionen und Verzögerungen als `style`-Attribut setzt. PHP im Zielordner abschalten, sofern der Anbieter das erlaubt. HSTS erst nach der Umstellung und nur mit Zustimmung des Nutzers.

## 8. Entwicklung und Testinstanz

### Lokal im Container

Entwickelt und getestet wird zuerst mit einer eigenen Nextcloud 35 im LXC-Container, entweder mit Docker oder, falls Docker dort nicht läuft, mit PHP, SQLite und dem Server-Branch `stable35`. Dort liegen nur erfundene Daten.

### Testinstanz bei All-Inkl

Die Testinstanz ist die zweite Stufe und zeigt, ob alles auf gemietetem Webspace läuft.

**Wichtig zum Zugang:** SSH gilt bei All-Inkl für den Hauptzugang. Ein solcher Schlüssel könnte auch die Vereins-Nextcloud erreichen, wenn beide im selben Vertrag liegen. Verwende deshalb **keinen SSH-Zugang zum Hauptaccount**. Der Nutzer richtet stattdessen einen eigenen FTP-Benutzer ein, der nur den App-Ordner der Testinstanz sieht (Übertragung nur per FTPS). Die Zugangsdaten legt er selbst im Container ab, außerhalb des Repos, zum Beispiel in `~/.config/easywebseitegenerator/test.env` mit Rechten `600`.

- Prüfe beim ersten Verbinden, dass wirklich nur dieser Ordner sichtbar ist. Siehst du mehr, brich ab und melde es.
- Aktivieren und nach einer Versionserhöhung aktualisieren muss der Nutzer im Browser. Sammle deshalb Änderungen und lade nicht jeden Zwischenstand hoch.
- Solange der Zugang fehlt, arbeite lokal weiter.

### Dort prüfen

- PHP-Version im Web und im Cronjob, verfügbare Erweiterungen (GD oder Imagick mit WebP)
- echter Cronjob statt Ausführung beim Seitenaufruf
- ob die App direkt in den Ordner der Testwebseite schreiben kann oder die verschlüsselte Übertragung braucht
- ob YouTube-Feed und Meta von diesem Server aus erreichbar sind
- ob `.htaccess` und die Kopfzeilen wirken

## 9. Tests und CI

| Art | Inhalt |
|---|---|
| Statisch | PHP-Codestil, Psalm oder PHPStan, ESLint, Prüfung der `info.xml` |
| Unit | Generator, Maskierung, Termine, Zusammenführen doppelter Beiträge, Pfadschutz |
| Integration | App in Nextcloud 35 installieren, aktivieren, Rechte je Rolle prüfen, veröffentlichen, wiederherstellen |
| Browser | Webseite bei 390, 768 und 1280 px in Chromium, Firefox und WebKit |
| Sicherheit | gitleaks, `composer audit`, `npm audit` |

PHP-Matrix: 8.3 und alle weiteren Versionen, die Nextcloud 35 laut Doku unterstützt.

Der Browsertest prüft mindestens:

- kein seitliches Scrollen
- keine Anfrage an fremde Server vor dem Klick auf ein Video
- keine Cookies
- alle Inhalte sichtbar, auch ohne JavaScript und bei reduzierter Bewegung
- Bedienung nur mit der Tastatur, keine schweren Fehler in `axe`

## 10. Arbeitsschritte

Jeder Schritt endet mit einem lauffähigen Stand, grüner CI und einem Release.

| Schritt | Inhalt | Fertig, wenn |
|---|---|---|
| 0 Grundlage | Repo, `CLAUDE.md`, `.gitignore`, gitleaks, CI, leere App | Ein absichtlich eingebauter Testschlüssel wird beim Commit gestoppt. Die leere App lässt sich in Nextcloud 35 aktivieren. |
| 1 Generator | Design aus Kapitel 13 in Vorlagen, feste Beispieldaten | Die erzeugte Seite gleicht der Referenz bei 390 und 1280 px. |
| 2 Bearbeiten | Felder, Entwurf, Vorschau, Gruppe und Rechte | Eine Person ohne Gruppe erhält auf jeder Route eine Ablehnung. |
| 3 Veröffentlichen | Ablage, Prüfung, frühere Stände, Schutz des Zielordners | Ein Abbruch mitten in der Übertragung lässt die alte Seite unversehrt. |
| 4 Termine und Fotos | Kalender, Fotoordner, Dokumente, stündlicher Lauf | Ein neuer Termin erscheint ohne Handarbeit. Veröffentlichte Fotos enthalten keine Metadaten. |
| 5 Neues | YouTube, dann Instagram, dann Facebook, doppelte Beiträge, Störungsmail | Fällt ein Netzwerk aus, bleiben die alten Beiträge stehen. |
| 6 Testinstanz | Prüfliste aus Kapitel 8, Bedienung in echt | Der Nutzer hat die Seite auf der Testadresse selbst bearbeitet. |
| 7 Übergabe | Anleitungen, Update-Skript, Umzugsliste, Version 1.0 | Der Nutzer kann die App ohne Hilfe installieren und aktualisieren. |

Ab Schritt 1 dem Nutzer nach jedem Schritt kurz zeigen, was er ausprobieren kann.

## 11. Installation, Update, Umstellung

- Das Release ist ein `.tar.gz` mit genau einem Ordner `easywebseitegenerator`, dazu eine SHA-256-Prüfsumme. `vendor` und die fertig gebaute Oberfläche sind enthalten, auf dem Server ist kein Build nötig.
- Ein kleines Update-Skript lädt das Release, prüft die Prüfsumme, sichert den alten App-Ordner, tauscht ihn aus und ruft `occ upgrade` auf. **Auf der Vereins-Nextcloud führt es nur der Nutzer aus.** Für eine Installation ohne Kommandozeile gibt es eine zweite Anleitung.
- Die Vereins-Nextcloud läuft noch auf 32 und wird vom Nutzer auf 35 gebracht. Vorher lässt sich die App dort nicht installieren.

Umzugsliste für den Nutzer, die du in Schritt 7 ausarbeitest:

1. Texte, Fotos und PDFs in die App übertragen.
2. Impressum und Datenschutz neu fassen und vom Verein freigeben lassen. Der alte Text passt nicht zur neuen Technik.
3. Weiterleitungen für alte Adressen, vor allem PDFs.
4. WordPress vollständig sichern.
5. Domain umstellen, WordPress noch einige Wochen gesperrt aufbewahren, dann löschen.

## 12. Was nur der Nutzer erledigen kann

| Aufgabe | Nötig für |
|---|---|
| Lizenz entscheiden, GitHub-Konto bestätigen | ersten öffentlichen Push |
| FTP-Benutzer nur für den App-Ordner der Testinstanz | Schritt 6 |
| Testadresse (Subdomain) mit eigenem leerem Ordner | Schritt 6 |
| Gruppe „Webseite“ anlegen und Mitglieder festlegen | Schritt 6 |
| Cronjob in der Testinstanz einrichten | Schritt 6 |
| Meta-App anlegen und Schlüssel in der App hinterlegen | Instagram und Facebook in Schritt 5 |
| Fotos vom Unterricht, Logo in hoher Auflösung | Übergabe |
| Vereins-Nextcloud auf 35 aktualisieren | Einsatz beim Verein |

## 13. Freigegebenes Design

Der folgende Code ist die verbindliche Vorlage. Der Nutzer hat Aufbau, Reihenfolge und Animationen freigegeben. Ändere sie nicht ohne Rückfrage.

**So holst du die drei Dateien heraus** (legt `design/index.html`, `design/style.css` und `design/seite.js` an):

```sh
python3 - <<'PY'
import re, pathlib
text = pathlib.Path('PLAN.md').read_text('utf-8')
for name, code in re.findall(r'^<!-- datei: (\S+) -->\n+```\w+\n(.*?)^```$', text, re.S | re.M):
    ziel = pathlib.Path('design') / name
    ziel.parent.mkdir(exist_ok=True)
    ziel.write_text(code, 'utf-8')
    print(ziel)
PY
```

**Bilder** sind bewusst nicht enthalten. Erzeuge für jedes `bilder/*.webp` im HTML ein neutrales Platzhalterbild in passendem Format. Die Schrift Manrope (Lizenz OFL) kommt aus dem npm-Paket `@fontsource-variable/manrope` und wird mit ihrer Lizenzdatei ausgeliefert.

### Regeln

- Das Startbild beginnt ganz oben. **Keine Kopfzeile, kein Logo und kein Menü darüber.** Die Sprungmarken stehen nur im Fuß.
- Reihenfolge: Startbild, Willkommen, große Veranstaltung, alle Termine, Neues, Orchester, Schüler, Verein, Fuß.
- Die große Veranstaltung ist ein eigener Block. Sie erscheint zusätzlich im Karussell aller Termine.
- Eine einzige Akzentfarbe, sonst Weiß und Grau. Auf keinen Fall Schwarz mit Gelb, aber auch nicht rein grau.
- „Neues vom Verein“ ist der wichtigste Bereich und bleibt entsprechend groß.
- Beiträge sind Karten: Bild, darunter Logos der Netzwerke in der Akzentfarbe, Datum, Titel und ein kurzer Auszug. Am Handy steht der Auszug nur bei der großen Karte und bei Videos.
- Bei „Alle“ erscheinen acht Kacheln, die neueste groß. „Weiterlesen“ zeigt jeweils acht weitere, am Computer rechts unten, am Handy über die ganze Breite. Ein Netzwerkfilter zeigt alle geladenen Beiträge dieses Netzwerks.
- Viele Fotos, kleine Galerien, Grafiken statt langer Texte. Details stehen in Aufklappern.
- Animationen sind Zugabe: Wo der Browser sie nicht kann, steht alles sofort fertig da.
- Karten brauchen `overflow: clip`. Mit `hidden` funktionieren die Scroll-Animationen nicht mehr.

Eckige Klammern im HTML sind Platzhalter für Daten aus der App. Vereinstexte dienen nur als Beispiel für Länge und Ton und gehören später in die App, nicht in die Vorlage. Die Anzeige der Besetzung muss auch mit anderen Gruppen und Anzahlen funktionieren.

### index.html

<!-- datei: index.html -->

```html
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Akkordeon Club Vöhringen e.V.</title>
<meta name="description" content="Orchester, Unterricht und Konzerte des Akkordeon Club Vöhringen e.V.">
<link rel="stylesheet" href="style.css">
<script src="seite.js" defer></script>
</head>
<body>
<main>
  <section class="start" id="start">
    <img src="bilder/startbild.webp" alt="Das Orchester auf der Bühne, davor das Publikum" fetchpriority="high">
  </section>

  <div class="inhalt">
    <section class="karte willkommen">
      <div class="willkommen__logo"><img src="bilder/logo.webp" alt="Akkordeon Club Vöhringen e.V."></div>
      <div class="willkommen__text">
        <h1>Hier spielt Vöhringen Akkordeon.</h1>
        <p class="leise">Seit 1950 gibt es unseren Verein. Heute sind wir ein Orchester mit vier Akkordeonstimmen, Bass, Keyboards, Gitarren und Schlagzeug.</p>
      </div>
    </section>

    <!-- Nur ausgeben, wenn in der App eine große Veranstaltung hinterlegt und nicht vorbei ist -->
    <section class="karte highlight rein">
      <div class="highlight__bild"><img src="bilder/veranstaltung.webp" alt="Plakat zur Lachparade"></div>
      <div class="highlight__text">
        <p class="highlight__zeit">Sonntag, 9. Mai 2027, 14 Uhr</p>
        <h2>Die große musikalische Lachparade zum Muttertag</h2>
        <p>Mit Hansy Vogt und Frau Wäber sowie Bettina und Patricia. Jeder Gast bekommt ein Stück Kuchen und eine Tasse Kaffee kostenlos.</p>
        <p class="leise">Kulturzentrum Wolfgang-Eychmüller-Haus, Vöhringen</p>
        <a class="knopf" href="https://example.org/tickets">Tickets bei Reservix</a>
      </div>
    </section>

    <!-- Alle künftigen Termine aus dem Kalender; ohne Termine den ganzen Bereich weglassen -->
    <section class="karte termine rein" id="termine">
      <div class="termine__kopf">
        <h2>Alle Termine</h2>
        <div class="pfeile">
          <button type="button" class="pfeil" data-richtung="-1" aria-label="Vorherige Termine"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
          <button type="button" class="pfeil" data-richtung="1" aria-label="Weitere Termine"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
        </div>
      </div>
      <ul class="karussell" tabindex="0" aria-label="Kommende Termine, seitlich verschiebbar">
      <li class="termin"><div class="termin__tag">9.</div><div class="termin__monat">Mai 2027</div><h3>Die große musikalische Lachparade</h3><div class="leise">14 Uhr, Wolfgang-Eychmüller-Haus</div></li>
      <li class="termin"><div class="termin__tag">[Tag]</div><div class="termin__monat">[Monat Jahr]</div><h3>[Beispieltermin]</h3><div class="leise">[Uhrzeit, Ort]</div></li>
      <li class="termin"><div class="termin__tag">[Tag]</div><div class="termin__monat">[Monat Jahr]</div><h3>[Beispieltermin]</h3><div class="leise">[Uhrzeit, Ort]</div></li>
      <li class="termin"><div class="termin__tag">[Tag]</div><div class="termin__monat">[Monat Jahr]</div><h3>[Beispieltermin]</h3><div class="leise">[Uhrzeit, Ort]</div></li>
      <li class="termin"><div class="termin__tag">[Tag]</div><div class="termin__monat">[Monat Jahr]</div><h3>[Beispieltermin]</h3><div class="leise">[Uhrzeit, Ort]</div></li>
      <li class="termin"><div class="termin__tag">[Tag]</div><div class="termin__monat">[Monat Jahr]</div><h3>[Beispieltermin]</h3><div class="leise">[Uhrzeit, Ort]</div></li>
      </ul>
    </section>

    <section class="karte neues rein" id="neues">
      <div class="neues__kopf">
        <h2>Neues vom Verein</h2>
        <div class="filter" role="group" aria-label="Beiträge filtern">
          <button type="button" data-filter="alle" aria-pressed="true">Alle</button>
          <button type="button" data-filter="instagram" aria-pressed="false">Instagram</button>
          <button type="button" data-filter="facebook" aria-pressed="false">Facebook</button>
          <button type="button" data-filter="youtube" aria-pressed="false">YouTube</button>
        </div>
      </div>
      <div class="wand" data-filter="alle">
      <a class="beitrag beitrag--gross" href="https://example.org/beitrag-1" data-netze="instagram facebook" data-start><span class="beitrag__bild"><img src="bilder/beitrag-1.webp" alt="" loading="lazy"></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Instagram"><path d="M7.8,2H16.2C19.4,2 22,4.6 22,7.8V16.2A5.8,5.8 0 0,1 16.2,22H7.8C4.6,22 2,19.4 2,16.2V7.8A5.8,5.8 0 0,1 7.8,2M7.6,4A3.6,3.6 0 0,0 4,7.6V16.4C4,18.39 5.61,20 7.6,20H16.4A3.6,3.6 0 0,0 20,16.4V7.6C20,5.61 18.39,4 16.4,4H7.6M17.25,5.5A1.25,1.25 0 0,1 18.5,6.75A1.25,1.25 0 0,1 17.25,8A1.25,1.25 0 0,1 16,6.75A1.25,1.25 0 0,1 17.25,5.5M12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9Z"/></svg><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Facebook"><path d="M12 2.04C6.5 2.04 2 6.53 2 12.06C2 17.06 5.66 21.21 10.44 21.96V14.96H7.9V12.06H10.44V9.85C10.44 7.34 11.93 5.96 14.22 5.96C15.31 5.96 16.45 6.15 16.45 6.15V8.62H15.19C13.95 8.62 13.56 9.39 13.56 10.18V12.06H16.34L15.89 14.96H13.56V21.96A10 10 0 0 0 22 12.06C22 6.53 17.5 2.04 12 2.04Z"/></svg><time datetime="2026-12-13">13. Dezember 2026</time></span><strong class="beitrag__titel">Rückblick auf das Jahreskonzert</strong><span class="beitrag__auszug">Was für ein Abend! Danke an alle, die mit uns gefeiert haben. Die schönsten Bilder vom Konzert seht ihr hier, und im neuen Jahr geht es gleich weiter.</span></span></a>
      <a class="beitrag" href="https://example.org/beitrag-2" data-netze="instagram facebook" data-start><span class="beitrag__bild"><img src="bilder/beitrag-2.webp" alt="" loading="lazy"></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Instagram"><path d="M7.8,2H16.2C19.4,2 22,4.6 22,7.8V16.2A5.8,5.8 0 0,1 16.2,22H7.8C4.6,22 2,19.4 2,16.2V7.8A5.8,5.8 0 0,1 7.8,2M7.6,4A3.6,3.6 0 0,0 4,7.6V16.4C4,18.39 5.61,20 7.6,20H16.4A3.6,3.6 0 0,0 20,16.4V7.6C20,5.61 18.39,4 16.4,4H7.6M17.25,5.5A1.25,1.25 0 0,1 18.5,6.75A1.25,1.25 0 0,1 17.25,8A1.25,1.25 0 0,1 16,6.75A1.25,1.25 0 0,1 17.25,5.5M12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9Z"/></svg><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Facebook"><path d="M12 2.04C6.5 2.04 2 6.53 2 12.06C2 17.06 5.66 21.21 10.44 21.96V14.96H7.9V12.06H10.44V9.85C10.44 7.34 11.93 5.96 14.22 5.96C15.31 5.96 16.45 6.15 16.45 6.15V8.62H15.19C13.95 8.62 13.56 9.39 13.56 10.18V12.06H16.34L15.89 14.96H13.56V21.96A10 10 0 0 0 22 12.06C22 6.53 17.5 2.04 12 2.04Z"/></svg><time datetime="2026-12-06">6. Dezember 2026</time></span><strong class="beitrag__titel">Die Lachparade kommt am 9. Mai 2027</strong><span class="beitrag__auszug">Der Vorverkauf startet im Januar. Merkt euch den Termin schon einmal vor.</span></span></a>
      <button type="button" class="beitrag beitrag--video" data-netze="youtube" data-video="VIDEO_ID_03" data-start><span class="beitrag__bild"><img src="bilder/beitrag-3.webp" alt="" loading="lazy"><svg class="beitrag__play" viewBox="0 0 68 48" role="img" aria-label="Video abspielen. Dabei werden Daten an YouTube übertragen."><rect width="68" height="48" rx="12"/><path d="M27 14 47 24 27 34z" fill="#FFF"/></svg></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="YouTube"><path d="M10,15L15.19,12L10,9V15M21.56,7.17C21.69,7.64 21.78,8.27 21.84,9.07C21.91,9.87 21.94,10.56 21.94,11.16L22,12C22,14.19 21.84,15.8 21.56,16.83C21.31,17.73 20.73,18.31 19.83,18.56C19.36,18.69 18.5,18.78 17.18,18.84C15.88,18.91 14.69,18.94 13.59,18.94L12,19C7.81,19 5.2,18.84 4.17,18.56C3.27,18.31 2.69,17.73 2.44,16.83C2.31,16.36 2.22,15.73 2.16,14.93C2.09,14.13 2.06,13.44 2.06,12.84L2,12C2,9.81 2.16,8.2 2.44,7.17C2.69,6.27 3.27,5.69 4.17,5.44C4.64,5.31 5.5,5.22 6.82,5.16C8.12,5.09 9.31,5.06 10.41,5.06L12,5C16.19,5 18.8,5.16 19.83,5.44C20.73,5.69 21.31,6.27 21.56,7.17Z"/></svg><time datetime="2026-11-29">29. November 2026</time></span><strong class="beitrag__titel">[Titel des neuesten Videos]</strong><span class="beitrag__auszug">Ein Mitschnitt aus unserem letzten Konzert.</span></span></button>
      <a class="beitrag" href="https://example.org/beitrag-4" data-netze="instagram facebook" data-start><span class="beitrag__bild"><img src="bilder/beitrag-4.webp" alt="" loading="lazy"></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Instagram"><path d="M7.8,2H16.2C19.4,2 22,4.6 22,7.8V16.2A5.8,5.8 0 0,1 16.2,22H7.8C4.6,22 2,19.4 2,16.2V7.8A5.8,5.8 0 0,1 7.8,2M7.6,4A3.6,3.6 0 0,0 4,7.6V16.4C4,18.39 5.61,20 7.6,20H16.4A3.6,3.6 0 0,0 20,16.4V7.6C20,5.61 18.39,4 16.4,4H7.6M17.25,5.5A1.25,1.25 0 0,1 18.5,6.75A1.25,1.25 0 0,1 17.25,8A1.25,1.25 0 0,1 16,6.75A1.25,1.25 0 0,1 17.25,5.5M12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9Z"/></svg><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Facebook"><path d="M12 2.04C6.5 2.04 2 6.53 2 12.06C2 17.06 5.66 21.21 10.44 21.96V14.96H7.9V12.06H10.44V9.85C10.44 7.34 11.93 5.96 14.22 5.96C15.31 5.96 16.45 6.15 16.45 6.15V8.62H15.19C13.95 8.62 13.56 9.39 13.56 10.18V12.06H16.34L15.89 14.96H13.56V21.96A10 10 0 0 0 22 12.06C22 6.53 17.5 2.04 12 2.04Z"/></svg><time datetime="2026-11-22">22. November 2026</time></span><strong class="beitrag__titel">Schnupperkurs Akkordeon</strong><span class="beitrag__auszug">Zehn Stunden zum Ausprobieren, das Instrument leihen wir euch.</span></span></a>
      <a class="beitrag" href="https://example.org/beitrag-5" data-netze="facebook" data-start><span class="beitrag__bild"><img src="bilder/beitrag-5.webp" alt="" loading="lazy"></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Facebook"><path d="M12 2.04C6.5 2.04 2 6.53 2 12.06C2 17.06 5.66 21.21 10.44 21.96V14.96H7.9V12.06H10.44V9.85C10.44 7.34 11.93 5.96 14.22 5.96C15.31 5.96 16.45 6.15 16.45 6.15V8.62H15.19C13.95 8.62 13.56 9.39 13.56 10.18V12.06H16.34L15.89 14.96H13.56V21.96A10 10 0 0 0 22 12.06C22 6.53 17.5 2.04 12 2.04Z"/></svg><time datetime="2026-11-15">15. November 2026</time></span><strong class="beitrag__titel">Wir sind bereit und freuen uns auf euch</strong></span></a>
      <a class="beitrag" href="https://example.org/beitrag-6" data-netze="instagram" data-start><span class="beitrag__bild"><img src="bilder/beitrag-6.webp" alt="" loading="lazy"></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Instagram"><path d="M7.8,2H16.2C19.4,2 22,4.6 22,7.8V16.2A5.8,5.8 0 0,1 16.2,22H7.8C4.6,22 2,19.4 2,16.2V7.8A5.8,5.8 0 0,1 7.8,2M7.6,4A3.6,3.6 0 0,0 4,7.6V16.4C4,18.39 5.61,20 7.6,20H16.4A3.6,3.6 0 0,0 20,16.4V7.6C20,5.61 18.39,4 16.4,4H7.6M17.25,5.5A1.25,1.25 0 0,1 18.5,6.75A1.25,1.25 0 0,1 17.25,8A1.25,1.25 0 0,1 16,6.75A1.25,1.25 0 0,1 17.25,5.5M12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9Z"/></svg><time datetime="2026-11-08">8. November 2026</time></span><strong class="beitrag__titel">Unser Steckbrief</strong><span class="beitrag__auszug">Wer wir sind, was wir spielen und wann wir proben.</span></span></a>
      <a class="beitrag" href="https://example.org/beitrag-7" data-netze="instagram" data-start><span class="beitrag__bild"><img src="bilder/beitrag-7.webp" alt="" loading="lazy"></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Instagram"><path d="M7.8,2H16.2C19.4,2 22,4.6 22,7.8V16.2A5.8,5.8 0 0,1 16.2,22H7.8C4.6,22 2,19.4 2,16.2V7.8A5.8,5.8 0 0,1 7.8,2M7.6,4A3.6,3.6 0 0,0 4,7.6V16.4C4,18.39 5.61,20 7.6,20H16.4A3.6,3.6 0 0,0 20,16.4V7.6C20,5.61 18.39,4 16.4,4H7.6M17.25,5.5A1.25,1.25 0 0,1 18.5,6.75A1.25,1.25 0 0,1 17.25,8A1.25,1.25 0 0,1 16,6.75A1.25,1.25 0 0,1 17.25,5.5M12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9Z"/></svg><time datetime="2026-10-25">25. Oktober 2026</time></span><strong class="beitrag__titel">Aufgespielt wird im Biergarten</strong><span class="beitrag__auszug">Bei gutem Wetter spielen wir draußen, sonst im Saal.</span></span></a>
      <a class="beitrag" href="https://example.org/beitrag-8" data-netze="instagram" data-start><span class="beitrag__bild"><img src="bilder/beitrag-8.webp" alt="" loading="lazy"></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="Instagram"><path d="M7.8,2H16.2C19.4,2 22,4.6 22,7.8V16.2A5.8,5.8 0 0,1 16.2,22H7.8C4.6,22 2,19.4 2,16.2V7.8A5.8,5.8 0 0,1 7.8,2M7.6,4A3.6,3.6 0 0,0 4,7.6V16.4C4,18.39 5.61,20 7.6,20H16.4A3.6,3.6 0 0,0 20,16.4V7.6C20,5.61 18.39,4 16.4,4H7.6M17.25,5.5A1.25,1.25 0 0,1 18.5,6.75A1.25,1.25 0 0,1 17.25,8A1.25,1.25 0 0,1 16,6.75A1.25,1.25 0 0,1 17.25,5.5M12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9Z"/></svg><time datetime="2026-10-18">18. Oktober 2026</time></span><strong class="beitrag__titel">Haltet euch bereit</strong><span class="beitrag__auszug">Bald gibt es Neuigkeiten.</span></span></a>
      <button type="button" class="beitrag beitrag--video" data-netze="youtube" data-video="VIDEO_ID_09"><span class="beitrag__bild"><img src="bilder/beitrag-9.webp" alt="" loading="lazy"><svg class="beitrag__play" viewBox="0 0 68 48" role="img" aria-label="Video abspielen. Dabei werden Daten an YouTube übertragen."><rect width="68" height="48" rx="12"/><path d="M27 14 47 24 27 34z" fill="#FFF"/></svg></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="YouTube"><path d="M10,15L15.19,12L10,9V15M21.56,7.17C21.69,7.64 21.78,8.27 21.84,9.07C21.91,9.87 21.94,10.56 21.94,11.16L22,12C22,14.19 21.84,15.8 21.56,16.83C21.31,17.73 20.73,18.31 19.83,18.56C19.36,18.69 18.5,18.78 17.18,18.84C15.88,18.91 14.69,18.94 13.59,18.94L12,19C7.81,19 5.2,18.84 4.17,18.56C3.27,18.31 2.69,17.73 2.44,16.83C2.31,16.36 2.22,15.73 2.16,14.93C2.09,14.13 2.06,13.44 2.06,12.84L2,12C2,9.81 2.16,8.2 2.44,7.17C2.69,6.27 3.27,5.69 4.17,5.44C4.64,5.31 5.5,5.22 6.82,5.16C8.12,5.09 9.31,5.06 10.41,5.06L12,5C16.19,5 18.8,5.16 19.83,5.44C20.73,5.69 21.31,6.27 21.56,7.17Z"/></svg><time datetime="2026-10-04">4. Oktober 2026</time></span><strong class="beitrag__titel">[Videotitel]</strong></span></button>
      <button type="button" class="beitrag beitrag--video" data-netze="youtube" data-video="VIDEO_ID_10"><span class="beitrag__bild"><img src="bilder/beitrag-10.webp" alt="" loading="lazy"><svg class="beitrag__play" viewBox="0 0 68 48" role="img" aria-label="Video abspielen. Dabei werden Daten an YouTube übertragen."><rect width="68" height="48" rx="12"/><path d="M27 14 47 24 27 34z" fill="#FFF"/></svg></span><span class="beitrag__text"><span class="beitrag__kopf"><svg class="beitrag__netz" viewBox="0 0 24 24" role="img" aria-label="YouTube"><path d="M10,15L15.19,12L10,9V15M21.56,7.17C21.69,7.64 21.78,8.27 21.84,9.07C21.91,9.87 21.94,10.56 21.94,11.16L22,12C22,14.19 21.84,15.8 21.56,16.83C21.31,17.73 20.73,18.31 19.83,18.56C19.36,18.69 18.5,18.78 17.18,18.84C15.88,18.91 14.69,18.94 13.59,18.94L12,19C7.81,19 5.2,18.84 4.17,18.56C3.27,18.31 2.69,17.73 2.44,16.83C2.31,16.36 2.22,15.73 2.16,14.93C2.09,14.13 2.06,13.44 2.06,12.84L2,12C2,9.81 2.16,8.2 2.44,7.17C2.69,6.27 3.27,5.69 4.17,5.44C4.64,5.31 5.5,5.22 6.82,5.16C8.12,5.09 9.31,5.06 10.41,5.06L12,5C16.19,5 18.8,5.16 19.83,5.44C20.73,5.69 21.31,6.27 21.56,7.17Z"/></svg><time datetime="2026-09-20">20. September 2026</time></span><strong class="beitrag__titel">[Videotitel]</strong></span></button>
      </div>
      <button type="button" class="knopf neues__mehr" hidden>Weiterlesen</button>
    </section>

    <section class="karte rein" id="orchester">
      <div class="orchester">
        <div class="karte__innen stapel">
          <h2>Orchester</h2>
          <p>Viele aktive Musikerinnen und Musiker spielen bei uns zusammen, von Klassik bis Rock’n’Roll.</p>
          <div class="klappen">
            <details class="klappe"><summary>Proben</summary><div class="klappe__innen"><div class="probe"><div><strong>Montag</strong> 19 bis 21 Uhr</div><div class="probe__spur"><div class="probe__balken" style="left:50%;width:50%"></div></div></div><div class="probe__stunden" aria-hidden="true"><span>17</span><span>18</span><span>19</span><span>20</span><span>21</span></div><p class="leise">In den Proberäumen des Akkordeon Club Vöhringen</p></div></details>
            <details class="klappe"><summary>Repertoire</summary><div class="klappe__innen"><ul class="schilder"><li>Klassik</li><li>Musical, Film und Operette</li><li>Medleys mit Gesang</li><li>Boogie, Swing und Rock’n’Roll</li><li>Leichte Unterhaltung</li><li>Festliches zu Weihnachten und Trauungen</li></ul></div></details>
          </div>
        <figure class="sitz">
      <svg class="besetzung" viewBox="0 0 400 216" role="img" aria-label="Besetzung: vorne vier Akkordeonstimmen, dahinter Bass, Keyboards, Gitarren und Schlagzeug">
        <g style="--nr:0"><path class="stimme" d="M252.0 206.9L318.0 205.5A118 118 0 0 0 285.2 126.3L237.5 172.0A52 52 0 0 1 252.0 206.9Z"/><text class="stimme-nr" x="278.5" y="181.5">4.</text></g>
        <g style="--nr:1"><path class="stimme" d="M236.0 170.5L281.7 122.8A118 118 0 0 0 202.5 90.0L201.1 156.0A52 52 0 0 1 236.0 170.5Z"/><text class="stimme-nr" x="232.5" y="135.5">3.</text></g>
        <g style="--nr:2"><path class="stimme" d="M198.9 156.0L197.5 90.0A118 118 0 0 0 118.3 122.8L164.0 170.5A52 52 0 0 1 198.9 156.0Z"/><text class="stimme-nr" x="167.5" y="135.5">2.</text></g>
        <g style="--nr:3"><path class="stimme" d="M162.5 172.0L114.8 126.3A118 118 0 0 0 82.0 205.5L148.0 206.9A52 52 0 0 1 162.5 172.0Z"/><text class="stimme-nr" x="121.5" y="181.5">1.</text></g>
        <g style="--nr:4"><path class="gruppe" d="M324.0 205.4L394.0 203.9A194 194 0 0 0 340.0 73.7L289.5 122.2A124 124 0 0 1 324.0 205.4Z"/><text x="346.9" y="152.2">Schlagzeug</text></g>
        <g style="--nr:5"><path class="gruppe" d="M285.8 118.5L334.3 68.0A194 194 0 0 0 204.1 14.0L202.6 84.0A124 124 0 0 1 285.8 118.5Z"/><text x="260.8" y="66.1">Gitarren</text></g>
        <g style="--nr:6"><path class="gruppe" d="M197.4 84.0L195.9 14.0A194 194 0 0 0 65.7 68.0L114.2 118.5A124 124 0 0 1 197.4 84.0Z"/><text x="139.2" y="66.1">Keyboards</text></g>
        <g style="--nr:7"><path class="gruppe" d="M110.5 122.2L60.0 73.7A194 194 0 0 0 6.0 203.9L76.0 205.4A124 124 0 0 1 110.5 122.2Z"/><text x="53.1" y="152.2">Bass</text></g>
        <circle class="akk-schwarz" cx="200" cy="198" r="15"/>
      </svg>
          <figcaption class="besetzung__text">Vier Akkordeonstimmen, dahinter Bass, Keyboards, Gitarren und Schlagzeug</figcaption>
        </figure>
        </div>
        <div><img src="bilder/orchester.webp" alt="Musikerinnen und Musiker des Orchesters beim Spielen" loading="lazy"></div>
      </div>
      <div class="galerie">
      <img src="bilder/orchester-1.webp" alt="[Beschreibung aus der App]" loading="lazy">
      <img src="bilder/orchester-2.webp" alt="[Beschreibung aus der App]" loading="lazy">
      <img src="bilder/orchester-3.webp" alt="[Beschreibung aus der App]" loading="lazy">
      <img src="bilder/orchester-4.webp" alt="[Beschreibung aus der App]" loading="lazy">
      <img src="bilder/orchester-5.webp" alt="[Beschreibung aus der App]" loading="lazy">
      <img src="bilder/orchester-6.webp" alt="[Beschreibung aus der App]" loading="lazy">
      <img src="bilder/orchester-7.webp" alt="[Beschreibung aus der App]" loading="lazy">
      <img src="bilder/orchester-8.webp" alt="[Beschreibung aus der App]" loading="lazy">
      </div>
    </section>

    <section class="karte rein" id="schueler">
      <div class="schnupper">
        <div class="schnupper__text">
          <h2>Schnupperkurs: erst mal ausprobieren</h2>
          <p>In 10 Stunden lernt ihr das Akkordeon kennen. Noten müsst ihr noch nicht können. Ein Instrument leihen wir euch gegen eine geringe Gebühr.</p>
          <div class="schnupper__knoepfe">
            <a class="knopf knopf--hell" href="mailto:schnupperkurs@example.org">Akkordeon anfragen</a>
            <a href="mailto:gitarre@example.org">Gitarre anfragen</a>
          </div>
        </div>
        <div><img src="bilder/schnupperkurs.webp" alt="Akkordeon auf der geschmückten Bühne" loading="lazy"></div>
      </div>
      <div class="karte__innen zweispaltig zweispaltig--oben">
        <div class="stapel">
          <h2>Schüler</h2>
          <p>Wir unterrichten alle Stufen und Altersklassen, vom Grundschulkind bis zum „Frührentner“. Gelernt wird in der Gruppe, mit aktiven Spielern aus unserem Orchester.</p>
          <div class="klappen">
            <details class="klappe"><summary>Proben</summary><div class="klappe__innen"><div class="probe"><div><strong>Montag</strong> 18 bis 19 Uhr</div><div class="probe__spur"><div class="probe__balken" style="left:25%;width:25%"></div></div></div><div class="probe"><div><strong>Donnerstag</strong> 17 bis 20 Uhr</div><div class="probe__spur"><div class="probe__balken" style="left:0%;width:75%"></div></div></div><div class="probe__stunden" aria-hidden="true"><span>17</span><span>18</span><span>19</span><span>20</span><span>21</span></div><p class="leise">Nicht in den bayerischen Schulferien</p></div></details>
            <details class="klappe"><summary>Der Weg ins Orchester</summary><div class="klappe__innen"><ol class="weg">
            <li><svg viewBox="0 0 118 76" aria-hidden="true"><rect class="akk-gehaeuse" x="24.5" y="8" width="34" height="60" rx="5"/><rect class="akk-weiss" x="27.5" y="12" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="27.5" y="21" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="27.5" y="30" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="27.5" y="39" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="27.5" y="48" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="27.5" y="57" width="16" height="7.4" rx="1"/><rect class="akk-schwarz" x="27.5" y="18.4" width="9" height="4"/><rect class="akk-schwarz" x="27.5" y="27.4" width="9" height="4"/><rect class="akk-schwarz" x="27.5" y="45.4" width="9" height="4"/><rect class="akk-schwarz" x="27.5" y="54.4" width="9" height="4"/><path class="akk-balg" d="M58.5 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><rect class="akk-gehaeuse" x="67.5" y="8" width="26" height="60" rx="5"/><circle class="akk-weiss" cx="75.5" cy="18" r="2.3"/><circle class="akk-weiss" cx="75.5" cy="28" r="2.3"/><circle class="akk-weiss" cx="75.5" cy="38" r="2.3"/><circle class="akk-weiss" cx="75.5" cy="48" r="2.3"/><circle class="akk-weiss" cx="75.5" cy="58" r="2.3"/><circle class="akk-weiss" cx="84.5" cy="18" r="2.3"/><circle class="akk-weiss" cx="84.5" cy="28" r="2.3"/><circle class="akk-weiss" cx="84.5" cy="38" r="2.3"/><circle class="akk-weiss" cx="84.5" cy="48" r="2.3"/><circle class="akk-weiss" cx="84.5" cy="58" r="2.3"/></svg><div><strong><b>1.</b> Schnupperkurs</strong><br><span class="leise">10 Stunden zum Ausprobieren</span></div></li>
            <li><svg viewBox="0 0 118 76" aria-hidden="true"><rect class="akk-gehaeuse" x="20" y="8" width="34" height="60" rx="5"/><rect class="akk-weiss" x="23" y="12" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="23" y="21" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="23" y="30" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="23" y="39" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="23" y="48" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="23" y="57" width="16" height="7.4" rx="1"/><rect class="akk-schwarz" x="23" y="18.4" width="9" height="4"/><rect class="akk-schwarz" x="23" y="27.4" width="9" height="4"/><rect class="akk-schwarz" x="23" y="45.4" width="9" height="4"/><rect class="akk-schwarz" x="23" y="54.4" width="9" height="4"/><path class="akk-balg" d="M54 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M63 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><rect class="akk-gehaeuse" x="72" y="8" width="26" height="60" rx="5"/><circle class="akk-weiss" cx="80" cy="18" r="2.3"/><circle class="akk-weiss" cx="80" cy="28" r="2.3"/><circle class="akk-weiss" cx="80" cy="38" r="2.3"/><circle class="akk-weiss" cx="80" cy="48" r="2.3"/><circle class="akk-weiss" cx="80" cy="58" r="2.3"/><circle class="akk-weiss" cx="89" cy="18" r="2.3"/><circle class="akk-weiss" cx="89" cy="28" r="2.3"/><circle class="akk-weiss" cx="89" cy="38" r="2.3"/><circle class="akk-weiss" cx="89" cy="48" r="2.3"/><circle class="akk-weiss" cx="89" cy="58" r="2.3"/></svg><div><strong><b>2.</b> Gruppen&shy;unterricht</strong><br><span class="leise">Für alle Stufen und jedes Alter</span></div></li>
            <li><svg viewBox="0 0 118 76" aria-hidden="true"><rect class="akk-gehaeuse" x="11" y="8" width="34" height="60" rx="5"/><rect class="akk-weiss" x="14" y="12" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="14" y="21" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="14" y="30" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="14" y="39" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="14" y="48" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="14" y="57" width="16" height="7.4" rx="1"/><rect class="akk-schwarz" x="14" y="18.4" width="9" height="4"/><rect class="akk-schwarz" x="14" y="27.4" width="9" height="4"/><rect class="akk-schwarz" x="14" y="45.4" width="9" height="4"/><rect class="akk-schwarz" x="14" y="54.4" width="9" height="4"/><path class="akk-balg" d="M45 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M54 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M63 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M72 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><rect class="akk-gehaeuse" x="81" y="8" width="26" height="60" rx="5"/><circle class="akk-weiss" cx="89" cy="18" r="2.3"/><circle class="akk-weiss" cx="89" cy="28" r="2.3"/><circle class="akk-weiss" cx="89" cy="38" r="2.3"/><circle class="akk-weiss" cx="89" cy="48" r="2.3"/><circle class="akk-weiss" cx="89" cy="58" r="2.3"/><circle class="akk-weiss" cx="98" cy="18" r="2.3"/><circle class="akk-weiss" cx="98" cy="28" r="2.3"/><circle class="akk-weiss" cx="98" cy="38" r="2.3"/><circle class="akk-weiss" cx="98" cy="48" r="2.3"/><circle class="akk-weiss" cx="98" cy="58" r="2.3"/></svg><div><strong><b>3.</b> Schüler&shy;orchester</strong><br><span class="leise">Zum ersten Mal gemeinsam spielen</span></div></li>
            <li><svg viewBox="0 0 118 76" aria-hidden="true"><rect class="akk-gehaeuse" x="2" y="8" width="34" height="60" rx="5"/><rect class="akk-weiss" x="5" y="12" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="5" y="21" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="5" y="30" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="5" y="39" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="5" y="48" width="16" height="7.4" rx="1"/><rect class="akk-weiss" x="5" y="57" width="16" height="7.4" rx="1"/><rect class="akk-schwarz" x="5" y="18.4" width="9" height="4"/><rect class="akk-schwarz" x="5" y="27.4" width="9" height="4"/><rect class="akk-schwarz" x="5" y="45.4" width="9" height="4"/><rect class="akk-schwarz" x="5" y="54.4" width="9" height="4"/><path class="akk-balg" d="M36 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M45 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M54 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M63 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M72 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><path class="akk-balg" d="M81 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/><rect class="akk-gehaeuse" x="90" y="8" width="26" height="60" rx="5"/><circle class="akk-weiss" cx="98" cy="18" r="2.3"/><circle class="akk-weiss" cx="98" cy="28" r="2.3"/><circle class="akk-weiss" cx="98" cy="38" r="2.3"/><circle class="akk-weiss" cx="98" cy="48" r="2.3"/><circle class="akk-weiss" cx="98" cy="58" r="2.3"/><circle class="akk-weiss" cx="107" cy="18" r="2.3"/><circle class="akk-weiss" cx="107" cy="28" r="2.3"/><circle class="akk-weiss" cx="107" cy="38" r="2.3"/><circle class="akk-weiss" cx="107" cy="48" r="2.3"/><circle class="akk-weiss" cx="107" cy="58" r="2.3"/></svg><div><strong><b>4.</b> Orchester</strong><br><span class="leise">Mit auf die große Bühne</span></div></li>
            </ol></div></details>
          </div>
        </div>
        <div class="fotos">
          <img src="bilder/schueler-1.webp" alt="[Beschreibung aus der App]" loading="lazy">
          <img src="bilder/schueler-2.webp" alt="[Beschreibung aus der App]" loading="lazy">
          <img src="bilder/schueler-3.webp" alt="[Beschreibung aus der App]" loading="lazy">
          <img src="bilder/schueler-4.webp" alt="[Beschreibung aus der App]" loading="lazy">
        </div>
      </div>
    </section>

    <section class="karte karte__innen verein rein" id="verein">
      <h2>Verein</h2>
      <ol class="zeitleiste">
        <li><strong>1950</strong>Gründung mit sieben Mitgliedern. Schon zwei Jahre später gibt es das erste Orchester.</li>
        <li><strong>1993</strong>Einzug in die eigenen Vereinsräume im denkmalgeschützten Adlergebäude</li>
        <li><strong>2025</strong>75 Jahre Akkordeon Club Vöhringen, mit Orchester und mehr als 30 Schülern</li>
      </ol>
      <details class="klappe klappe--schlicht"><summary>Unsere ganze Geschichte</summary><div class="klappe__innen"><p>[Text aus der App]</p></div></details>
      <div class="dreispaltig">
        <div>
          <h3>Downloads</h3>
          <div class="downloads">
            <a href="dokumente/mitgliedsantrag.pdf">Mitglied werden <span class="leise">PDF</span></a>
            <a href="dokumente/satzung.pdf">Satzung <span class="leise">PDF</span></a>
            <a href="dokumente/steckbrief.pdf">Steckbrief <span class="leise">PDF</span></a>
          </div>
        </div>
        <div class="kontakt" id="kontakt">
          <h3>Kontakt</h3>
          <p><a href="mailto:info@example.org">info@example.org</a></p>
          <p>Kulturzentrum Wolfgang-Eychmüller-Haus<br>Hettstedter Platz 1<br>89269 Vöhringen</p>
        </div>
        <a class="partner" href="https://voehringer-vereine.de/"><img src="bilder/partner.webp" alt="Vöhringer Vereine, zur Webseite" loading="lazy"></a>
      </div>
    </section>
  </div>
</main>

<footer class="fuss">
  <div class="fuss__innen">
    <nav aria-label="Seitenbereiche"><a href="#start">Nach oben</a><a href="#termine">Termine</a><a href="#neues">Neues</a><a href="#orchester">Orchester</a><a href="#schueler">Schüler</a><a href="#verein">Verein</a><a href="#kontakt">Kontakt</a></nav>
    <div>Akkordeon Club Vöhringen e.V.</div>
    <details class="klappe klappe--schlicht" id="impressum"><summary>Impressum</summary><div class="klappe__innen"><p>[Text aus der App]</p></div></details>
    <details class="klappe klappe--schlicht" id="datenschutz"><summary>Datenschutz</summary><div class="klappe__innen"><p>[Text aus der App]</p></div></details>
  </div>
</footer>
</body>
</html>
```

### style.css

<!-- datei: style.css -->

```css
/* Schrift: Manrope (OFL), als woff2 selbst ausliefern, nie von Google laden */
@font-face{font-family:Manrope;src:url("schrift/manrope-variable.woff2") format("woff2");font-weight:400 800;font-display:swap}

:root{
  --akzent:#5B59DD;                 /* einzige Akzentfarbe, in der App einstellbar */
  --tinte:#222524;
  --grau:#5C6160;
  --linie:#D5D8D6;
  --hauch:color-mix(in srgb,var(--akzent) 7%,#FFF);
  --ton:color-mix(in srgb,var(--akzent) 12%,#FFF);
  --mittel:color-mix(in srgb,var(--akzent) 32%,#FFF);
  interpolate-size:allow-keywords;
}
*,*::before,*::after{box-sizing:border-box}
body{margin:0;font:400 18px/1.55 Manrope,system-ui,sans-serif;color:var(--tinte);background:var(--hauch)}
img,svg{display:block;max-width:100%}
p,h1,h2,h3,ol,ul,figure{margin:0;padding:0}
ol,ul{list-style:none}
h1,h2,h3{font-weight:700;letter-spacing:-.025em;line-height:1.12}
h2{font-size:32px}
a{color:var(--akzent);text-underline-offset:4px}
:focus-visible{outline:3px solid var(--akzent);outline-offset:3px}
.leise{color:var(--grau)}
.nur-vorlesen{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}

.knopf{display:inline-block;background:var(--akzent);color:#FFF;font-weight:700;padding:13px 22px;border-radius:10px;text-decoration:none}
.knopf--hell{background:#FFF;color:var(--tinte)}

/* Startbild ohne Kopfzeile und ohne Menü */
.start{overflow:clip}
.start img{width:100%;aspect-ratio:2/1;min-height:420px;max-height:760px;object-fit:cover;object-position:66% 12%}

.inhalt{max-width:1160px;margin:0 auto;padding:0 24px 64px;display:flex;flex-direction:column;gap:20px}
.karte{background:#FFF;border-radius:16px;overflow:clip;min-width:0}
.karte__innen{padding:36px 28px}

.willkommen{position:relative;margin-top:-120px;padding:34px 30px;display:flex;flex-wrap:wrap;align-items:center;gap:26px 56px}
.willkommen__logo{flex:0 1 300px;min-width:0}
.willkommen__text{flex:1 1 280px;min-width:0;display:grid;gap:14px}
.willkommen h1{font-size:44px;line-height:1.05}

/* Nächste große Veranstaltung */
.highlight{padding:28px;display:flex;flex-wrap:wrap;align-items:center;gap:28px 40px}
.highlight__bild{flex:1 1 260px;min-width:0}
.highlight__bild img{width:100%;aspect-ratio:5/4;object-fit:cover;border-radius:8px}
.highlight__text{flex:2 1 280px;min-width:0;display:flex;flex-direction:column;align-items:flex-start;gap:16px}
.highlight h2{font-size:36px}
.highlight__zeit{font-weight:600;color:var(--akzent)}

/* Termine als Karussell */
.termine{padding:28px;display:flex;flex-direction:column;gap:18px}
.termine__kopf{display:flex;align-items:center;justify-content:space-between;gap:16px}
.pfeile{display:flex;gap:8px}
.pfeil{width:46px;height:46px;border:0;border-radius:10px;background:var(--ton);color:var(--tinte);cursor:pointer;display:grid;place-items:center}
.pfeil svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round}
.karussell{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x proximity;padding-bottom:6px}
.termin{flex:0 0 236px;border:1px solid var(--linie);border-radius:14px;padding:20px;scroll-snap-align:start;display:flex;flex-direction:column;gap:4px}
.termin__tag{font-weight:700;font-size:44px;line-height:1;letter-spacing:-.03em;color:var(--akzent)}
.termin__monat{font-weight:700}
.termin h3{margin-top:10px;font-size:19px;line-height:1.3;letter-spacing:0}
.termin .leise{font-size:16px;line-height:1.4}

/* Neues vom Verein */
.neues{padding:38px 28px;display:flex;flex-direction:column;gap:22px}
.neues__kopf{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 32px}
.neues h2{font-size:50px;line-height:1.05;letter-spacing:-.03em}
.filter{display:flex;flex-wrap:wrap;gap:1px}
.filter button{font:700 14.5px/1.55 Manrope,system-ui,sans-serif;border:0;border-radius:8px;padding:9px 6px;min-height:46px;cursor:pointer;background:none;color:var(--tinte)}
.filter button[aria-pressed=true]{background:var(--akzent);color:#FFF}
.wand{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));grid-auto-flow:dense;gap:14px}
.beitrag{display:flex;flex-direction:column;width:100%;min-width:0;border:1px solid var(--linie);padding:0;border-radius:14px;overflow:hidden;background:#FFF;color:var(--tinte);cursor:pointer;font:inherit;text-align:left;text-decoration:none}
.beitrag[hidden]{display:none}
.beitrag__bild{display:block;position:relative;flex:none;aspect-ratio:1;overflow:hidden;background:var(--ton)}
.beitrag__bild img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.beitrag__text{display:flex;flex-direction:column;gap:6px;padding:10px 11px 14px;overflow-wrap:anywhere}
.beitrag__kopf{display:flex;flex-wrap:wrap;align-items:center;gap:2px 6px;font-size:14px;line-height:1.4;color:var(--grau)}
.beitrag__netz{width:22px;height:22px;fill:var(--akzent)}
.beitrag__titel,.beitrag__auszug{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:3;overflow:hidden}
.beitrag__titel{font-size:15px;line-height:1.3;letter-spacing:-.01em;hyphens:auto}
.beitrag__auszug{display:none;font-size:15px;line-height:1.45;color:var(--grau)}
.beitrag--video{grid-column:span 2}
.beitrag--video .beitrag__bild{aspect-ratio:16/9}
.beitrag--video .beitrag__titel{font-size:17px}
.wand[data-filter=alle] .beitrag--gross{grid-column:span 2;grid-row:span 2}
.wand[data-filter=alle] .beitrag--gross .beitrag__bild{flex:1 0 auto}
.wand[data-filter=alle] .beitrag--gross .beitrag__titel{font-size:22px;line-height:1.2;letter-spacing:-.02em}
.wand[data-filter=alle] .beitrag--gross .beitrag__auszug,.beitrag--video .beitrag__auszug{display:-webkit-box}
@media (min-width:640px){
  .wand{grid-template-columns:repeat(auto-fill,minmax(max(200px,22%),1fr))}
  .beitrag__text{padding:12px 14px 16px}
  .beitrag__titel{font-size:17px}
  .beitrag__auszug{display:-webkit-box}
  .wand[data-filter=alle] .beitrag--gross .beitrag__text{padding:20px 24px 26px;gap:10px}
  .wand[data-filter=alle] .beitrag--gross .beitrag__titel{font-size:30px}
  .wand[data-filter=alle] .beitrag--gross .beitrag__auszug{font-size:18px;-webkit-line-clamp:4}
}
.beitrag__play{position:absolute;left:50%;top:50%;width:74px;translate:-50% -50%}
.beitrag__play rect{fill:var(--akzent)}
.beitrag iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
.neues__mehr{border:0;font:inherit;font-weight:700;cursor:pointer}
.neues__mehr[hidden]{display:none}
@media (min-width:640px){.neues__mehr{align-self:flex-end}}

/* Orchester */
.orchester{display:flex;flex-wrap:wrap}
.orchester>*{flex:1 1 300px;min-width:0}
.orchester img{width:100%;height:100%;min-height:260px;object-fit:cover;object-position:50% 30%}
.zweispaltig{display:flex;flex-wrap:wrap;align-items:center;gap:32px 56px}
.zweispaltig--oben{align-items:flex-start;gap:28px 40px}
.zweispaltig>*{flex:1 1 280px;min-width:0}
.stapel{display:flex;flex-direction:column;gap:16px}
.klappen{display:flex;flex-direction:column;gap:10px}
.klappe{background:var(--ton);border-radius:10px}
.klappe summary{cursor:pointer;padding:15px 18px;font-weight:700}
.klappe__innen{padding:4px 18px 20px;display:flex;flex-direction:column;gap:14px}
.klappe--schlicht{background:none}
.klappe--schlicht summary{padding:9px 0;color:var(--akzent);font-weight:600}
.klappe--schlicht .klappe__innen{padding:6px 0 12px;max-width:44em}
.probe{display:grid;gap:6px}
.probe__spur{position:relative;height:18px;background:#FFF;border-radius:6px}
.probe__balken{position:absolute;inset-block:0;background:var(--akzent);border-radius:6px}
.probe__stunden{display:flex;justify-content:space-between;color:var(--grau);font-size:14px;margin-top:-8px}
.schilder{display:flex;flex-wrap:wrap;gap:8px}
.schilder li{background:#FFF;border-radius:8px;padding:7px 13px;font-size:16px;font-weight:600}
.besetzung{width:100%;height:auto}
.besetzung text{font:700 13px Manrope,sans-serif;text-anchor:middle;fill:var(--tinte)}
.besetzung .stimme{fill:var(--akzent)}
.besetzung .gruppe{fill:var(--ton)}
.besetzung text.stimme-nr{font-size:20px;fill:#FFF}
.besetzung__text{margin-top:14px;color:var(--grau);font-size:16px;text-align:center}
.galerie{padding:0 28px 28px;display:grid;grid-template-columns:repeat(auto-fit,minmax(max(130px,20%),1fr));gap:10px}
.orchester+.galerie{padding-top:28px}
.galerie img{width:100%;aspect-ratio:3/2;object-fit:cover;border-radius:10px}

/* Schnupperkurs und Schüler */
.schnupper{background:var(--akzent);color:#FFF;display:flex;flex-wrap:wrap}
.schnupper>*{flex:1 1 300px;min-width:0}
.schnupper__text{padding:36px 28px;display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:16px}
.schnupper h2{font-size:34px}
.schnupper img{width:100%;height:100%;min-height:260px;object-fit:cover;object-position:15% 50%}
.schnupper__knoepfe{display:flex;flex-wrap:wrap;align-items:center;gap:8px 24px}
.schnupper__knoepfe a:not(.knopf){color:#FFF;font-weight:600;padding:9px 0}
.fotos{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.fotos img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:10px}
.weg{display:grid;gap:8px}
.weg li{display:flex;align-items:center;gap:10px;background:#FFF;border-radius:10px;padding:10px;line-height:1.35}
.weg svg{flex:0 0 60px;width:60px}
.weg b{color:var(--akzent)}
.weg .leise{font-size:16px}
.akk-gehaeuse{fill:var(--akzent)}.akk-balg{fill:var(--mittel)}.akk-balg:nth-of-type(even){fill:var(--ton)}.akk-weiss{fill:#FFF}.akk-schwarz{fill:var(--tinte)}

/* Verein */
.verein{display:flex;flex-direction:column;gap:32px}
.zeitleiste{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:32px 0}
.zeitleiste li{position:relative;padding:21px 18px 0 0;font-size:16px;line-height:1.45}
.zeitleiste li::before{content:"";position:absolute;inset:0 0 auto;height:3px;background:var(--mittel)}
.zeitleiste li::after{content:"";position:absolute;left:0;top:-6px;width:15px;height:15px;border-radius:50%;background:var(--akzent)}
.zeitleiste strong{display:block;font-size:28px;line-height:1.1;letter-spacing:-.025em;color:var(--akzent);margin-bottom:6px}
.dreispaltig{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:28px 36px}
.dreispaltig h3{font-size:22px;margin-bottom:12px}
.downloads{border-bottom:1px solid var(--linie)}
.downloads a{display:flex;justify-content:space-between;gap:16px;padding:13px 0;border-top:1px solid var(--linie);color:var(--tinte);font-weight:600;text-decoration:none}
.kontakt p:first-of-type{border-top:1px solid var(--linie);padding-top:13px;margin-bottom:12px}
.kontakt a{font-weight:600;overflow-wrap:anywhere}
.partner{display:block;background:#D7E1F0;border-radius:12px;overflow:clip}
.partner img{width:100%;height:100%;max-height:210px;object-fit:contain}

/* Fuß */
.fuss{background:var(--tinte);color:#FFF}
.fuss__innen{max-width:1160px;margin:0 auto;padding:28px 24px;display:flex;flex-wrap:wrap;gap:8px 48px}
.fuss nav{flex:1 1 100%;display:flex;flex-wrap:wrap;gap:0 24px;padding-bottom:14px;margin-bottom:14px;border-bottom:1px solid #55595A}
.fuss nav a{color:#FFF;padding:9px 0;text-decoration:none;font-weight:600}
.fuss__innen>div,.fuss__innen>details{flex:1 1 280px;min-width:0}
.fuss__innen>div{padding:9px 0}
.fuss summary{color:#FFF!important}

/* ---------- Bewegung ---------- */
@keyframes zoom{from{transform:scale(1.12)}}
@keyframes hoch{from{opacity:0;transform:translateY(60px)}}
@keyframes rein{from{opacity:0;transform:translateY(70px) scale(.97)}}
@keyframes pop{from{opacity:0;transform:scale(.6)}}
@keyframes linie{from{transform:scaleX(0)}}
@keyframes kachel{from{opacity:0;transform:scale(.86)}}

.start img{animation:zoom 2.6s cubic-bezier(.2,.7,.2,1)}
.willkommen{animation:hoch .9s .25s cubic-bezier(.2,.8,.2,1) backwards}
.wand.wechsel .beitrag,.beitrag--neu{animation:kachel .45s calc(var(--nr,0)*50ms) cubic-bezier(.2,.8,.2,1) backwards}

/* Scroll-Animationen nur, wo der Browser sie kann; sonst steht alles fertig da.
   Vorfahren dürfen kein overflow:hidden haben (nur clip), sonst läuft view() nicht. */
@supports (animation-timeline:view()){
  .rein{animation:rein linear both;animation-timeline:view();animation-range:entry 0% entry 260px}
  .galerie img,.zeitleiste li::after{animation:pop linear both;animation-timeline:view();animation-range:entry 0% entry 200px}
  .zeitleiste li::before{animation:linie linear both;animation-timeline:view();animation-range:entry 0% cover 34%;transform-origin:0 0}
  .sitz{view-timeline:--sitz}
  .besetzung g{animation:pop linear both;animation-timeline:--sitz;transform-origin:50% 100%;animation-range:entry calc(10% + var(--nr)*9%) entry calc(45% + var(--nr)*9%)}
}
.termin,.beitrag,.knopf{transition:transform .3s,box-shadow .3s}
.beitrag img,.galerie img{transition:transform .6s cubic-bezier(.2,.7,.2,1)}
@media (hover:hover){
  .termin:hover,.beitrag:hover{transform:translateY(-5px);box-shadow:0 14px 28px rgba(34,37,36,.16)}
  .beitrag:hover img{transform:scale(1.07)}
  .galerie img:hover{transform:scale(1.05)}
}
details::details-content{block-size:0;overflow:clip;transition:block-size .4s,content-visibility .4s allow-discrete}
details[open]::details-content{block-size:auto}

@media (prefers-reduced-motion:reduce){
  *,*::before,*::after,*::details-content{animation:none!important;transition:none!important;scroll-behavior:auto!important}
}
```

### seite.js

<!-- datei: seite.js -->

```js
'use strict';
const ruhig = matchMedia('(prefers-reduced-motion: reduce)');

// Termin-Karussell: Pfeile, sonst normales Wischen
for (const bereich of document.querySelectorAll('.termine')) {
  const reihe = bereich.querySelector('.karussell');
  for (const pfeil of bereich.querySelectorAll('[data-richtung]')) {
    pfeil.addEventListener('click', () => reihe.scrollBy({
      left: Number(pfeil.dataset.richtung) * reihe.clientWidth * 0.8,
      behavior: ruhig.matches ? 'auto' : 'smooth',
    }));
  }
}

// Neues vom Verein: nach Netzwerk filtern
for (const bereich of document.querySelectorAll('.neues')) {
  const wand = bereich.querySelector('.wand');
  const beitraege = [...wand.querySelectorAll('.beitrag')];
  const knoepfe = [...bereich.querySelectorAll('.filter button')];
  const mehr = bereich.querySelector('.neues__mehr');
  const schritt = beitraege.filter((b) => b.hasAttribute('data-start')).length;
  let anzahl = schritt;

  const zeige = (filter, animiert) => {
    anzahl = schritt;
    wand.dataset.filter = filter;
    knoepfe.forEach((k) => k.setAttribute('aria-pressed', String(k.dataset.filter === filter)));
    let nr = 0;
    for (const b of beitraege) {
      const netze = b.dataset.netze.split(' ');
      b.classList.remove('beitrag--neu');
      // "Alle" zeigt erst acht und mit "Weiterlesen" jeweils acht mehr, ein Netzwerkfilter zeigt alles aus diesem Netzwerk
      b.hidden = filter === 'alle' ? !b.hasAttribute('data-start') : !netze.includes(filter);
      if (!b.hidden) b.style.setProperty('--nr', nr++);
    }
    if (mehr) mehr.hidden = filter !== 'alle';
    wand.classList.remove('wechsel');
    if (animiert) { void wand.offsetWidth; wand.classList.add('wechsel'); }
  };
  knoepfe.forEach((k) => k.addEventListener('click', () => zeige(k.dataset.filter, true)));
  mehr?.addEventListener('click', () => {
    const neue = beitraege.slice(anzahl, anzahl + schritt);
    neue.forEach((b, nr) => {
      b.hidden = false;
      b.style.setProperty('--nr', nr);
      b.classList.add('beitrag--neu');
    });
    anzahl += schritt;
    mehr.hidden = anzahl >= beitraege.length;
    neue[0].focus({ preventScroll: true });
  });
  zeige('alle', false);

  // Videos: Verbindung zu YouTube erst nach dem Klick
  wand.addEventListener('click', (e) => {
    const video = e.target.closest('button[data-video]');
    if (!video || !/^[\w-]{11}$/.test(video.dataset.video)) return;
    const rahmen = document.createElement('iframe');
    rahmen.src = `https://www.youtube-nocookie.com/embed/${video.dataset.video}?autoplay=1`;
    rahmen.title = video.querySelector('.beitrag__titel').textContent;
    rahmen.allow = 'autoplay; encrypted-media; fullscreen';
    const huelle = document.createElement('div');
    huelle.className = 'beitrag beitrag--video';
    video.querySelector('.beitrag__bild').replaceChildren(rahmen);
    huelle.append(...video.children);
    video.replaceWith(huelle);
    rahmen.focus();
  });
}
```

## 14. Startauftrag

1. Diesen Plan vollständig lesen und die drei Designdateien herausholen.
2. `CLAUDE.md` anlegen: die Grenzen aus Kapitel 1, die Regeln aus Kapitel 7, die Befehle für Tests und Build, Verweis auf diesen Plan.
3. Die beiden Fragen aus Kapitel 1 stellen und währenddessen mit Schritt 0 lokal beginnen.
4. Den Fortschritt in diesem Plan pflegen: erledigte Schritte abhaken, Entscheidungen mit Datum ergänzen.

### Fortschritt

- [x] Startauftrag: Plan gelesen, Designdateien herausgeholt, `CLAUDE.md` angelegt
- [x] Schritt 0: Repo, Commit-Schutz, CI und leere App, Release 0.1.0
- [x] Schritt 1: Generator mit Vorlagen und Beispieldaten, Release 0.2.0. Pixelgleich mit dem Design bei 390 und 1280 px
- [x] Schritt 2: Felder, Entwurf, Vorschau, Gruppe und Rechte, Release 0.3.0. Bildfelder folgen mit dem Fotoordner in Schritt 4, „Neues“ in Schritt 5
- [x] Schritt 3: Ablage, Prüfung, frühere Stände, Schutz des Zielordners, Release 0.4.0
- [x] Schritt 4: Termine, Fotoordner, Dokumente, stündlicher Lauf, Statusseite, Release 0.5.0. Störungsmail folgt in Schritt 5
- [x] Schritt 5: YouTube, Instagram, Facebook, doppelte Beiträge, Störungsmail, Release 0.6.0. Instagram und Facebook sind nur mit nachgestellten Antworten geprüft, bis der Nutzer die Meta-App angelegt hat
- [ ] Schritt 6: App läuft auf der Testinstanz. Auf Wunsch des Nutzers Einstellungen in der App, eigene Symbole, Import und Export der Inhalte, Release 0.7.0. Besucherstatistik, Release 0.8.0. Favicon, Release 0.9.0. Mehrere große Veranstaltungen und Texteditor, Release 0.10.0. Veranstaltungen als Karussell und Fotos in groß, Release 0.11.0. Link auf dem Bild und Orchester neben dem Bild, Release 0.12.0. Bilder von Facebook und Instagram laden wieder, Release 0.12.1. Beiträge von Hand sortieren und Vorschau ausblenden, Release 0.13.0. Kleinere Kacheln beim Sortieren, Release 0.13.1. Beiträge als Karten mit Logo, Datum, Titel und Auszug, Release 0.14.0. Weitere Beiträge mit „Weiterlesen“, Release 0.15.0
- [ ] Schritt 7

### Entscheidungen

- 2026-12-29: `@nextcloud/vue` 9 mit Vue 3, PHP-Matrix 8.3 bis 8.5 (laut Doku zu Nextcloud 35).
- 2026-12-29: Verschlüsselte Übertragung per FTPS mit dem `curl` von PHP, höchstens TLS 1.2: Mit TLS 1.3 bricht ProFTPD nach einigen Dateien ab, weil curl die Sitzung nicht wieder aufnimmt.
- 2026-12-29: Schonfrist für nicht mehr benötigte Dateien sieben Tage. Aufgehoben werden die letzten 50 Veröffentlichungen.
- 2026-12-29: „Wiederherstellen“ macht einen früheren Stand zum Entwurf. Online geht er erst mit „Veröffentlichen“.
- 2026-12-29: Fehlt Impressum oder Datenschutz, warnt die App vor dem Veröffentlichen, verhindert es aber nicht.
- 2026-12-29: Zugriff auf die Inhalte haben nur Mitglieder der Gruppe, auch Administratoren brauchen die Mitgliedschaft. Die Gruppe wählen nur Administratoren.
- 2026-12-29: Gleichzeitige Änderungen werden je Bereich zusammengeführt. Nur bei Änderungen im selben Bereich fragt die App nach.
- 2026-12-29: Der CSRF-Schutz ist nur für den Aufruf der App-Seite selbst abgeschaltet, sonst ließe sie sich nicht öffnen. Die Vorschau wird als Formular abgerufen und bleibt geschützt.
- 2026-12-29: Die Schrift liegt mit Lizenz in `site/schrift/` (aus `@fontsource-variable/manrope` 6.0.0).
- 2026-12-29: Beitragstitel stehen als Bildbeschreibung statt als `aria-label`, damit Vorleseprogramme auch das Netzwerk nennen. Optisch unverändert.
- 2026-12-29: Die große Veranstaltung verschwindet am Ende ihres Tages. Hat der Kalender zur selben Zeit einen Termin, erscheint nur dieser im Karussell.
- 2026-12-29: Termine werden über `OCP\Calendar\ICalendarExport` gelesen statt über `searchForPrincipal`: So sieht die App jeden Eintrag vollständig und kann Privates, Abgesagtes und Ausnahmen von Serien selbst sicher erkennen. Angezeigt werden höchstens 200 Termine der nächsten zwei Jahre.
- 2026-12-29: Kalender und Fotoordner gehören zu einem gemeinsamen Konto, das ein Administrator einträgt.
- 2026-12-29: Galerien und Downloads entstehen von selbst aus den Unterordnern „Orchester“, „Schüler“ und „Dokumente“. Höchstens 24 Fotos je Galerie, 20 PDFs mit je 10 MB. PDFs werden unverändert übernommen.
- 2026-12-29: Fotos bis 40 MB und 50 Millionen Bildpunkte in 480, 960 und 1920 Pixel Breite. HEIC wird mit Hinweis abgelehnt, weil PHP es nicht zuverlässig lesen kann.
- 2026-12-29: Fällt eine Quelle aus, bleibt ihr letzter erfolgreicher Stand online. Auch ein fehlender Ordner löscht keine Fotos von der Webseite.
- 2026-12-29: Instagram läuft über die verknüpfte Facebook-Seite (`graph.facebook.com`, v27.0) statt über einen eigenen Schlüssel mit 60 Tagen: Laut Meta können neue Apps „Instagram API with Instagram Login“ nicht mehr einrichten. Der dauerhafte Seitenschlüssel erspart das Erneuern.
- 2026-12-29: App-Geheimcode und Kurzzeitschlüssel von Meta dienen nur dem Umtausch und werden nicht gespeichert. Schlüssel stehen im Kopf oder Inhalt der Anfrage, nie in der Adresse.
- 2026-12-29: YouTube über den öffentlichen Feed, vom Entwicklungsserver aus erfolgreich getestet. Kein Schlüssel nötig, es kommen die neuesten 15 Videos.
- 2026-12-29: Je Netzwerk werden die neuesten 25 Beiträge geholt. Beiträge ohne Bild entfallen, weil das Design nur Bildkacheln kennt.
- 2026-12-29: Instagram und Facebook gelten als derselbe Beitrag, wenn der Text ohne Schlagwörter, Links und Emojis gleich ist oder einer den anderen ab 40 Zeichen Länge fortsetzt, höchstens drei Tage auseinander.
- 2026-12-29: Für die Störungsmail zählen nur automatische Läufe, nicht „Jetzt aktualisieren“.
- 2026-12-29: Alle Mitglieder der Gruppe dürfen die Einstellungen ändern, sie stehen jetzt in der App (Wunsch des Nutzers). Fremde Konten als Quelle und Server im internen Netz können weiter nur Administratoren eintragen, sonst ließen sich fremde Kalender und Ordner veröffentlichen.
- 2026-12-29: Inhalte lassen sich als JSON exportieren und importieren (Wunsch des Nutzers). Fotos stehen darin mit Ordner und Dateiname, weil ihre Kennungen nur in einer Nextcloud gelten. Der Import ersetzt nur den Entwurf.
- 2026-12-29: Besucherstatistik (Wunsch des Nutzers, Weg und Umfang von ihm gewählt): `zaehler.php` zählt auf dem Webspace, die Nextcloud holt die Zahlen beim stündlichen Lauf ab und speichert je Tag nur Summen. Keine öffentliche Route, keine Cookies, keine gespeicherten IP-Adressen. Besucher eines Tages erkennt ein Kürzel mit täglich neuem Zufallswert, am nächsten Tag wird beides gelöscht. Anfangs ausgeschaltet, weil die Datenschutzerklärung vorher ergänzt werden muss.
- 2026-12-29: Favicon (Wunsch des Nutzers): ein Bild aus dem Fotoordner, daraus entstehen ein durchsichtiges PNG für den Browser-Tab und eines mit weißem Rand für den Startbildschirm. Ohne Auswahl gibt es keines, das Logo wird nicht von selbst verwendet, weil breite Logos so klein unlesbar sind.
- 2026-12-29: Mehrere große Veranstaltungen (Wunsch des Nutzers): Jede ist ein eigener Block im freigegebenen Aussehen, nach Datum sortiert. Die bisherige einzelne Veranstaltung wird beim Laden übernommen.
- 2026-12-29: Editor mit Formatknöpfen für die großen Textfelder (Wunsch des Nutzers), dazu eine Ansicht für den HTML-Code. Er nutzt Tiptap (MIT), weil ein eigener Editor beim Einfügen aus Word unzuverlässig wäre. Gespeichert wird HTML, `lib/Generator/RichText.php` baut es bei jedem Speichern und Erzeugen aus erlaubten Elementen neu auf. Ältere Texte in Markdown werden beim Laden umgewandelt.
- 2026-12-30: Große Veranstaltungen wahlweise als Karussell, Reihenfolge von Hand (Wunsch des Nutzers, ersetzt die Sortierung nach Datum). Es blättert nicht von selbst weiter. „Abgelaufen“ ergibt sich aus dem Datum, der Schalter bleibt unverändert: Mit einem neuen Datum erscheint die Veranstaltung wieder.
- 2026-12-30: Fotos der Galerien von Orchester und Schülern öffnen sich beim Anklicken groß, mit Pfeilen, Tasten und Wischen (Wunsch des Nutzers). Skript und Stil dafür stehen in `site/ergaenzung.js` und `site/ergaenzung.css`, das freigegebene Design bleibt unverändert. Ohne JavaScript bleiben die Galerien wie bisher.
- 2026-12-30: Im Bereich Orchester steht das Bild neben Text und Besetzung statt groß darüber, wie beim Schnupperkurs (Wunsch des Nutzers). Dafür wurde das freigegebene Design in `design/` geändert. Ohne Bild stehen Text und Besetzung nebeneinander.
- 2026-12-30: Beiträge lassen sich von Hand sortieren (Wunsch des Nutzers), in derselben Ansicht wie auf der Webseite. Die Linie „Ältere Beiträge“ liegt fest nach acht Kacheln. Neue Beiträge kommen nach oben, ein später auftauchender älterer kommt hinter den nächstneueren. Angeheftet bleibt auch über neuen Beiträgen. Die Regel steht in `lib/Source/PostList.php` und `src/posts.js`, beide prüfen `tests/Fixtures/reihenfolge.json`.
- 2026-12-30: Beiträge zeigen neben dem Bild auch Logo, Datum, Titel und einen Auszug (Wunsch des Nutzers). Dafür wurde das freigegebene Design in `design/` geändert. Die Logos stammen aus `@mdi/js` und haben die Akzentfarbe, damit es bei einer Farbe bleibt.
- 2026-12-31: Unter „Alle“ zeigt ein Knopf „Weiterlesen“ jeweils acht weitere Beiträge (Wunsch des Nutzers). Dafür wurde das freigegebene Design in `design/` geändert. Ein Klick auf „Alle“ klappt wieder ein.
- 2026-12-29: Lizenz AGPL-3.0-or-later, vom Nutzer bestätigt.
- 2026-12-29: Repo unter dem GitHub-Konto `rde-master`, vom Nutzer bestätigt.

## 15. Quellen

- Änderungen für Apps in Nextcloud 35: https://docs.nextcloud.com/server/stable/developer_manual/release_notes/critical_changes.html
- Regeln für App-ID und `info.xml`: https://docs.nextcloud.com/server/stable/developer_manual/app_development/info.html
- Regeln des App Stores: https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/publishing.html
- Kalender-Schnittstelle: https://docs.nextcloud.com/server/stable/developer_manual/digging_deeper/groupware/calendar.html
- Meta, Facebook-Seiten: https://developers.facebook.com/documentation/pages-api
- Meta, Instagram: https://developers.facebook.com/documentation/instagram-platform/overview
