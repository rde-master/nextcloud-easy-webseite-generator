#!/bin/sh
# Prüft gegen die lokale Nextcloud: Rechte jeder Route, CSRF, gleichzeitiges Bearbeiten, Veröffentlichen, Oberfläche.
# Inhalte und Einstellungen der Testinstanz werden vorher gesichert und danach zurückgespielt.
set -eu
cd "$(dirname "$0")/../dev"
. ./.env
app=easywebseitegenerator
basis="http://localhost:${NC_PORT:-8035}/index.php"
occ() { docker compose exec -T -u www-data nextcloud php occ "$@"; }
db() { docker compose exec -T -u www-data nextcloud php /var/www/html/custom_apps/$app/tests/zustand.php "$1"; }
fehler() { echo "FEHLER $1" >&2; exit 1; }

passwort=$(openssl rand -hex 12)
aufraeumen() {
	db zurueck
	occ security:certificates:remove test-ca.crt >/dev/null 2>&1 || true
	docker compose exec -T nextcloud rm -f /tmp/test-ca.crt
	for name in test-mitglied test-kollegin test-fremd; do occ user:delete $name >/dev/null 2>&1 || true; done
}
trap aufraeumen EXIT
db sichern
db leeren
webspace=/var/www/webspace/test
docker compose exec -T nextcloud find $webspace -mindepth 1 -delete
for name in test-mitglied test-kollegin test-fremd; do
	occ user:delete $name >/dev/null 2>&1 || true
	docker compose exec -T -u www-data -e OC_PASS="$passwort" nextcloud php occ user:add --password-from-env $name >/dev/null
done
occ group:adduser Webseite test-mitglied >/dev/null
occ group:adduser Webseite test-kollegin >/dev/null

# anfrage METHODE PFAD [curl-Argumente]: gibt den Statuscode aus, Antwort liegt in $antwort
antwort=$(mktemp)
anfrage() {
	methode=$1; pfad=$2; shift 2
	curl -s -o "$antwort" -w '%{http_code}' -X "$methode" "$@" "$basis$pfad"
}
pruefe() { [ "$2" = "$3" ] || fehler "$1: $2 statt $3"; echo "ok $1: $2"; }

# Die Liste kommt aus Nextcloud, damit keine Route vergessen wird
routen=$(occ router:list $app --output=json | python3 -c 'import json,sys;[print(r["request"].split("|")[0], r["path"]) for r in json.load(sys.stdin)]')
[ "$(echo "$routen" | wc -l)" -ge 18 ] || fehler "Routenliste unvollständig"
echo "$routen" | while read -r methode pfad; do
	pfad=$(echo "$pfad" | sed 's/{id}/1/')
	pruefe "$methode $pfad ohne Gruppe" "$(anfrage "$methode" "$pfad" -u "test-fremd:$passwort" -H 'OCS-APIRequest: true')" 403
	pruefe "$methode $pfad nicht angemeldet" "$(anfrage "$methode" "$pfad" -H 'OCS-APIRequest: true' -H 'Accept: application/json')" 401
	if [ "$pfad" != "/apps/$app/" ]; then # nur die Seite selbst öffnet der Browser ohne Schlüssel
		pruefe "$methode $pfad ohne CSRF-Schlüssel" "$(anfrage "$methode" "$pfad" -u "admin:$NC_ADMIN_PASSWORT")" 412
	fi
done

occ group:adduser admin test-fremd >/dev/null
pruefe "Administrator ohne Gruppe" "$(anfrage GET "/apps/$app/" -u "test-fremd:$passwort" -H 'OCS-APIRequest: true')" 403

mitglied() { m=$1; p=$2; shift 2; anfrage "$m" "/apps/$app$p" -u "test-mitglied:$passwort" -H 'OCS-APIRequest: true' -H 'Content-Type: application/json' "$@"; }
pruefe "Mitglied öffnet die App" "$(mitglied GET /)" 200
pruefe "Mitglied ändert die Gruppe nicht" "$(mitglied PUT /einstellungen -d '{"group":"admin"}')" 403
pruefe "Administrator wählt fehlende Gruppe" "$(anfrage PUT "/apps/$app/einstellungen" -u "admin:$NC_ADMIN_PASSWORT" -H 'OCS-APIRequest: true' -d 'group=gibt-es-nicht')" 422

db leeren
pruefe "erster Entwurf" "$(mitglied PUT /entwurf -d '{"revision":0,"content":{"welcome":{"title":"Integration <b>"}}}')" 200
pruefe "veralteter Stand" "$(mitglied PUT /entwurf -d '{"revision":0,"content":{"welcome":{"title":"Zweiter"}}}')" 409
grep -q 'Integration' "$antwort" || fehler "Konflikt nennt den aktuellen Stand nicht"
pruefe "nächster Stand" "$(mitglied PUT /entwurf -d '{"revision":1,"content":{"welcome":{"title":"Integration <b>"}}}')" 200
pruefe "ungültige Eingabe" "$(mitglied PUT /entwurf -d '{"revision":2,"content":{"general":{"accentColor":"#FFFF00"}}}')" 422
pruefe "Vorschau" "$(mitglied POST /vorschau -D "$antwort.kopf")" 200
grep -q '<h1>Integration &lt;b&gt;</h1>' "$antwort" || fehler "Vorschau zeigt den Entwurf nicht"
grep -i '^content-security-policy:' "$antwort.kopf" | grep -q "default-src 'none'.*sandbox allow-scripts" || fehler "Vorschau ohne eigene CSP"
echo "ok Vorschau ist abgeschottet"

# Veröffentlichen in einen Ordner auf demselben Server
wert() { python3 -c 'import json,sys;print(json.load(open(sys.argv[1]))[sys.argv[2]])' "$antwort" "$1"; }
ablage() { anfrage PUT "/apps/$app/einstellungen/ablage" -u "admin:$NC_ADMIN_PASSWORT" -H 'OCS-APIRequest: true' -H 'Content-Type: application/json' -d "$1"; }
im_webspace() { docker compose exec -T nextcloud "$@"; }
veroeffentliche() { # Text, erwarteter Code des letzten Schritts
	mitglied PUT /entwurf -d "{\"revision\":$revision,\"content\":{\"general\":{\"name\":\"Musterverein\"},\"welcome\":{\"title\":\"$1\"}}}" >/dev/null
	revision=$(wert revision)
	[ "$(mitglied POST /veroeffentlichen -d "{\"revision\":$revision}")" = 200 ] || fehler "Veröffentlichen beginnt nicht"
	stand=$(wert id)
	while :; do
		code=$(mitglied POST "/veroeffentlichen/$stand")
		[ "$code" = 200 ] && [ "$(wert left)" != 0 ] || break
	done
	[ "$code" = "$2" ] || cat "$antwort" >&2
	pruefe "Veröffentlichen von $1" "$code" "$2"
}
db leeren
revision=0
web="http://localhost:${WEB_TEST_PORT:-8037}"
pruefe "Veröffentlichen ohne Vereinsnamen" "$(mitglied POST /veroeffentlichen -d '{"revision":0}')" 409
veroeffentliche "Ohne Ziel" 409
pruefe "Ablage in der Nextcloud" "$(ablage '{"type":"local","path":"/var/www/html"}')" 200
[ "$(wert ok)" = False ] || fehler "Ordner der Nextcloud wurde angenommen"

im_webspace sh -c "echo wichtig > $webspace/fremd.txt"
ablage "{\"type\":\"local\",\"path\":\"$webspace\"}" >/dev/null
[ "$(wert ok)" = False ] || fehler "Ordner mit fremden Dateien wurde angenommen"
veroeffentliche "Fremder Ordner" 409
[ "$(im_webspace ls -A $webspace)" = fremd.txt ] || fehler "Fremder Ordner wurde verändert"
im_webspace rm $webspace/fremd.txt

ablage "{\"type\":\"local\",\"path\":\"$webspace\"}" >/dev/null
[ "$(wert ok)" = True ] || fehler "Leerer Ordner wurde abgelehnt"
veroeffentliche "Erste Seite" 200
curl -fsS -D "$antwort.kopf" "$web/" | grep -q '<h1>Erste Seite</h1>' || fehler "Webseite ist nicht online"
grep -qi "^content-security-policy: default-src 'none'" "$antwort.kopf" || fehler ".htaccess wirkt nicht"
pruefe "Dateiliste ist nicht öffentlich" "$(curl -s -o /dev/null -w '%{http_code}' "$web/.easywebseite.json")" 403
im_webspace sh -c "echo '<?php' > $webspace/x.php"
pruefe "PHP ist gesperrt" "$(curl -s -o /dev/null -w '%{http_code}' "$web/x.php")" 403
im_webspace rm $webspace/x.php
pruefe "abgeschlossener Stand" "$(mitglied POST "/veroeffentlichen/$stand")" 409

# Dasselbe über FTPS. Ohne bekannte Zertifizierungsstelle darf nichts übertragen werden.
ftps='"type":"ftps","host":"ftps","user":"webseite"'
ablage "{$ftps,\"password\":\"$NC_ADMIN_PASSWORT\"}" >/dev/null
wert message | grep -q 'Zertifikat' || fehler "Unbekanntes Zertifikat wurde angenommen: $(wert message)"
grep -q "$NC_ADMIN_PASSWORT" "$antwort" && fehler "Passwort steht in der Antwort"
docker compose exec -T ftps cat /tls/ca.crt | docker compose exec -T nextcloud sh -c 'cat > /tmp/test-ca.crt'
occ security:certificates:import /tmp/test-ca.crt >/dev/null
ablage "{$ftps,\"password\":\"falsch-falsch\"}" >/dev/null
wert message | grep -q 'Passwort' || fehler "Falsches Passwort nicht gemeldet: $(wert message)"
im_ftps() { docker compose exec -T ftps "$@"; }
im_ftps sh -c 'find /home/webseite -mindepth 1 -delete; echo fremd > /home/webseite/.versteckt'
ablage "{$ftps,\"password\":\"$NC_ADMIN_PASSWORT\"}" >/dev/null
wert message | grep -q 'nicht leer' || fehler "Versteckte fremde Datei nicht erkannt: $(wert message)"
im_ftps rm /home/webseite/.versteckt
ablage "{$ftps}" >/dev/null
[ "$(wert ok)" = True ] || fehler "FTPS geht nicht: $(wert message)"
veroeffentliche "FTPS-Seite" 200
im_ftps grep -q '<h1>FTPS-Seite</h1>' /home/webseite/index.html || fehler "Seite liegt nicht auf dem FTPS-Server"
veroeffentliche "FTPS-Seite zwei" 200
im_ftps grep -q '<h1>FTPS-Seite zwei</h1>' /home/webseite/index.html || fehler "Seite wurde nicht ersetzt"
gestern=$(TZ=Europe/Berlin date -d yesterday +%Y-%m-%d)
im_ftps sh -c "mkdir /home/webseite/zaehlung && printf '<?php exit; ?>\\n{\"views\":1,\"visitors\":1}' > /home/webseite/zaehlung/$gestern.php && chown -R --reference=/home/webseite/index.html /home/webseite/zaehlung"
pruefe "Aktualisieren über FTPS" "$(mitglied POST /quellen/aktualisieren)" 200
mitglied GET /statistik >/dev/null
grep -q "\"day\":\"$gestern\",\"views\":1" "$antwort" || fehler "Besucherzahlen kommen nicht über FTPS: $(cat "$antwort")"
[ -z "$(im_ftps ls /home/webseite/zaehlung)" ] || fehler "Abgeholter Tag liegt noch auf dem FTPS-Server"
occ config:list --output=json $app | grep -q "$NC_ADMIN_PASSWORT" && fehler "Passwort steht offen in der Konfiguration"
im_webspace grep -q "$NC_ADMIN_PASSWORT" /var/www/html/data/nextcloud.log && fehler "Passwort steht im Protokoll"
echo "ok FTPS: Zertifikat, Passwort, fremder Ordner und Übertragung"

# Termine und Fotos kommen ohne Handarbeit online, Texte aus dem Entwurf nicht
im_webspace find $webspace -mindepth 1 -delete
ablage "{\"type\":\"local\",\"path\":\"$webspace\"}" >/dev/null
veroeffentliche "Quellen" 200
mitglied PUT /entwurf -d "{\"revision\":$revision,\"content\":{\"general\":{\"name\":\"Musterverein\"},\"welcome\":{\"title\":\"Nur im Entwurf\"}}}" >/dev/null
dav() { curl -s -o /dev/null -w '%{http_code}' -u "test-mitglied:$passwort" -X "$@"; }
davbasis="${basis%/index.php}/remote.php/dav"
kalender="$davbasis/calendars/test-mitglied/verein"
[ "$(dav MKCALENDAR "$kalender")" = 201 ] || fehler "Testkalender nicht angelegt"
termin() { # Kennung, Titel, weitere Zeile
	printf 'BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Test//DE\r\nBEGIN:VEVENT\r\nUID:%s\r\nDTSTAMP:20260101T000000Z\r\nDTSTART:%s\r\nDTEND:%s\r\nSUMMARY:%s\r\nDESCRIPTION:Interne Notiz\r\n%s\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n' \
		"$1" "$(date -u -d '+30 days' +%Y%m%dT170000Z)" "$(date -u -d '+30 days' +%Y%m%dT190000Z)" "$2" "$3" \
		| dav PUT "$kalender/$1.ics" -H 'Content-Type: text/calendar; charset=utf-8' --data-binary @- | grep -q '^20' || fehler "Termin nicht angelegt"
}
quellen() { anfrage PUT "/apps/$app/einstellungen/quellen" -u "admin:$NC_ADMIN_PASSWORT" -H 'OCS-APIRequest: true' -H 'Content-Type: application/json' -d "$1"; }
job=$(occ background-job:list --output=json --class 'OCA\EasyWebseiteGenerator\BackgroundJob\UpdateJob' | python3 -c 'import json,sys;print(json.load(sys.stdin)[0]["id"])')
stundenlauf() { occ background-job:execute --force-execute "$job" >/dev/null; }
verbindung() { anfrage PUT "/apps/$app/einstellungen/$1" -u "admin:$NC_ADMIN_PASSWORT" -H 'OCS-APIRequest: true' -H 'Content-Type: application/json' -d "$2"; }
pruefe "Mitglied ändert die Störungsmail" "$(mitglied PUT /einstellungen/stoerung -d '{"email":""}')" 200
pruefe "Mitglied wählt keinen internen Server" "$(mitglied PUT /einstellungen/ablage -d '{"type":"ftps","host":"localhost","user":"x"}')" 422
pruefe "Verbindung ohne Angaben" "$(verbindung meta '{"appId":"","secret":"","token":""}')" 422
pruefe "ungültige Störungsadresse" "$(verbindung stoerung '{"email":"falsch"}')" 422
pruefe "Mitglied wählt kein fremdes Konto" "$(mitglied PUT /einstellungen/quellen -d '{"user":"admin"}')" 403
pruefe "fremder Pfad als Ordner" "$(quellen '{"user":"test-mitglied","folder":"../admin"}')" 422
pruefe "Mitglied wählt eigene Quellen" "$(mitglied PUT /einstellungen/quellen -d '{"user":"test-mitglied","folder":"Webseite","calendar":"verein"}')" 200
kollegin() { anfrage PUT "/apps/$app/einstellungen/quellen" -u "test-kollegin:$passwort" -H 'OCS-APIRequest: true' -H 'Content-Type: application/json' -d "$1"; }
pruefe "Kollegin ändert Ordner im fremden Konto nicht" "$(kollegin '{"user":"test-mitglied","folder":"Privat","calendar":"personal"}')" 403
termin eins 'Probe & Fest' 'LOCATION:Musterhalle'
termin zwei 'Geheime Sitzung' 'CLASS:PRIVATE'
foto=$(mktemp)
docker compose exec -T nextcloud php /var/www/html/custom_apps/$app/tests/foto.php > "$foto"
grep -q GEHEIMER-ORT "$foto" || fehler "Testfoto ohne Metadaten"
hochladen() { [ "$(dav PUT "$davbasis/files/test-mitglied/Webseite/$1" --data-binary "@$2")" = 201 ] || fehler "$1 nicht hochgeladen"; }
hochladen Orchester/probe.jpg "$foto"
printf '%%PDF-1.4\n%%Satzung\n' > "$antwort"
hochladen Dokumente/Satzung.pdf "$antwort"
hochladen Orchester/kein-foto.jpg "$antwort.kopf"
hochladen privat.txt "$antwort.kopf"
stundenlauf
seite=$(curl -fsS "$web/")
echo "$seite" | grep -q 'Probe &amp; Fest' || fehler "Termin fehlt auf der Webseite"
echo "$seite" | grep -q 'Musterhalle' || fehler "Ort fehlt auf der Webseite"
echo "$seite" | grep -qE 'Geheime Sitzung|Interne Notiz|Nur im Entwurf' && fehler "Vertrauliches steht auf der Webseite"
echo "$seite" | grep -q 'dokumente/satzung-' || fehler "Dokument fehlt auf der Webseite"
bilder=$(im_webspace sh -c "ls $webspace/bilder/*.webp | wc -l")
[ "$bilder" -ge 1 ] || fehler "Foto fehlt auf der Webseite"
im_webspace grep -rqE 'GEHEIMER-ORT|Exif|EXIF' $webspace/bilder && fehler "Foto enthält Metadaten"
mitglied GET /quellen >/dev/null
grep -q 'kein-foto.jpg' "$antwort" || fehler "Unlesbares Foto wird nicht gemeldet"
echo "ok Termin, Foto ohne Metadaten und Dokument sind online"
stempel() { im_webspace sh -c "find $webspace -type f -printf '%p %T@\n' | sort | md5sum"; }
vorher=$(stempel)
stundenlauf
[ "$(stempel)" = "$vorher" ] || fehler "Ohne Änderung wurde etwas hochgeladen"
termin drei 'Neuer Termin' 'LOCATION:Musterhalle'
stundenlauf
curl -fsS "$web/" | grep -q 'Neuer Termin' || fehler "Neuer Termin erscheint nicht von selbst"
# Eine fehlende Quelle lässt den letzten guten Stand stehen
dav MOVE "$davbasis/files/test-mitglied/Webseite" -H "Destination: $davbasis/files/test-mitglied/Weg" >/dev/null
stundenlauf
curl -fsS "$web/" | grep -q 'bilder/' || fehler "Fotos verschwinden, wenn der Ordner fehlt"
mitglied GET /quellen >/dev/null
grep -q 'gibt es nicht mehr' "$antwort" || fehler "Fehlender Ordner wird nicht gemeldet"
dav MOVE "$davbasis/files/test-mitglied/Weg" -H "Destination: $davbasis/files/test-mitglied/Webseite" >/dev/null
echo "ok Aktualisierung nur bei Änderungen, Fehler behalten den letzten Stand"

# Besucher zählen: Summen in die Datenbank, Kürzel nur für einen Tag
besuch() { curl -s -o /dev/null -w '%{http_code}' -A "$1" -X "${2:-POST}" "$web/zaehler.php" -d "von=${3:-}" -H "Sec-Fetch-Site: ${4:-same-origin}"; }
pruefe "Zähler fehlt, solange er aus ist" "$(besuch Mozilla)" 404
revision=$((revision + 1)) # „Nur im Entwurf“ wurde oben gespeichert
mitglied PUT /entwurf -d "{\"revision\":$revision,\"content\":{\"general\":{\"name\":\"Musterverein\"},\"statistics\":{\"enabled\":true}}}" >/dev/null
revision=$(wert revision)
[ "$(mitglied POST /veroeffentlichen -d "{\"revision\":$revision}")" = 200 ] || fehler "Veröffentlichen beginnt nicht"
pruefe "Veröffentlichen mit Zähler" "$(mitglied POST "/veroeffentlichen/$(wert id)")" 200
pruefe "Besuch am Computer" "$(besuch 'Mozilla/5.0 (X11; Linux)' POST www.example.org)" 204
pruefe "derselbe Besucher noch einmal" "$(besuch 'Mozilla/5.0 (X11; Linux)' POST '<b>x')" 204
pruefe "Besuch am Handy" "$(besuch 'Mozilla/5.0 (iPhone) Mobile')" 204
pruefe "Suchmaschine" "$(besuch 'Googlebot/2.1')" 204
pruefe "Zähler lässt sich nicht aufrufen" "$(besuch Mozilla GET)" 405
pruefe "Zähler nimmt nichts von fremden Seiten" "$(besuch Mozilla POST '' cross-site)" 405
heute=$(TZ=Europe/Berlin date +%Y-%m-%d)
gestern=$(TZ=Europe/Berlin date -d yesterday +%Y-%m-%d)
pruefe "Zähldatei ist nicht öffentlich" "$(curl -s -o /dev/null -w '%{http_code}' "$web/zaehlung/$heute.php")" 403
im_webspace grep -qE '([0-9]{1,3}\.){3}[0-9]{1,3}|Mozilla|iPhone' "$webspace/zaehlung/$heute.php" && fehler "Zähldatei enthält IP-Adresse oder Browser"
# Am nächsten Tag bleiben nur Summen
docker compose exec -T -u www-data nextcloud sh -c "mv $webspace/zaehlung/$heute.php $webspace/zaehlung/$gestern.php"
besuch 'Mozilla/5.0 (X11; Linux)' >/dev/null
im_webspace grep -q '"views":3,"visitors":2,' "$webspace/zaehlung/$gestern.php" || fehler "Kürzel vom Vortag sind nicht gelöscht"
im_webspace grep -q salt "$webspace/zaehlung/$gestern.php" && fehler "Zufallswert vom Vortag ist nicht gelöscht"
stundenlauf
mitglied GET /statistik >/dev/null
python3 - "$antwort" "$gestern" "$heute" <<'ENDE' || fehler "Besucherzahlen stimmen nicht: $(cat "$antwort")"
import json, sys
antwort, gestern, heute = sys.argv[1:]
tage = json.load(open(antwort))["days"]
assert tage == [
    {"day": gestern, "views": 3, "visitors": 2, "mobile": 1, "referrers": {"example.org": 1}},
    {"day": heute, "views": 1, "visitors": 1, "mobile": 0, "referrers": tage[1]["referrers"]},
] and not tage[1]["referrers"]
ENDE
pruefe "nur der heutige Tag liegt noch auf dem Webspace" "$(im_webspace ls $webspace/zaehlung)" "$heute.php"
echo "ok Besucherzahlen stehen in der Datenbank"
db leeren
# Über occ, weil der Webserver die gelöschten Werte noch kurz zwischenspeichert
occ config:app:set $app source_user --value test-mitglied >/dev/null
occ config:app:set $app source_calendar --value verein >/dev/null
rm -f "$foto" "$antwort" "$antwort.kopf"
im_webspace find $webspace -mindepth 1 -delete
occ config:app:set $app target_type --value local >/dev/null
occ config:app:set $app target_path --value $webspace >/dev/null
cd .. # die Aufräumarbeiten laufen danach wieder in dev/
status=0
WEB_URL="$web" NC_URL="http://localhost:${NC_PORT:-8035}" TEST_PASSWORT="$passwort" npx playwright test --config tests/app/playwright.config.js bearbeiten einstellungen fotos veranstaltungen veroeffentlichen uebertragen || status=$?
# Braucht eine veröffentlichte Seite und noch keine Netzwerke, sonst würde „Jetzt aktualisieren“ sie abfragen
WEB_URL="$web" NC_URL="http://localhost:${NC_PORT:-8035}" TEST_PASSWORT="$passwort" npx playwright test --config tests/app/playwright.config.js statistik || status=$?
docker compose -f dev/compose.yml exec -T -u www-data nextcloud php /var/www/html/custom_apps/$app/tests/beitraege.php
sleep 4 # Nextcloud speichert Einstellungen im Webserver 3 Sekunden zwischen
WEB_URL="$web" NC_URL="http://localhost:${NC_PORT:-8035}" TEST_PASSWORT="$passwort" ADMIN_PASSWORT="$NC_ADMIN_PASSWORT" npx playwright test --config tests/app/playwright.config.js neues || status=$?
cd dev
exit $status
