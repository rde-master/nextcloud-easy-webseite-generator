#!/bin/sh
# Prüft gegen die lokale Nextcloud: Rechte jeder Route, CSRF, gleichzeitiges Bearbeiten, Oberfläche.
# Der Entwurf der Testinstanz wird vorher gesichert und danach zurückgespielt.
set -eu
cd "$(dirname "$0")/../dev"
. ./.env
app=easywebseitegenerator
basis="http://localhost:${NC_PORT:-8035}/index.php"
occ() { docker compose exec -T -u www-data nextcloud php occ "$@"; }
db() { docker compose exec -T -u www-data nextcloud php /var/www/html/custom_apps/$app/tests/entwurf.php "$1"; }
fehler() { echo "FEHLER $1" >&2; exit 1; }

passwort=$(openssl rand -hex 12)
aufraeumen() {
	db zurueck
	for name in test-mitglied test-kollegin test-fremd; do occ user:delete $name >/dev/null 2>&1 || true; done
}
trap aufraeumen EXIT
db sichern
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
[ "$(echo "$routen" | wc -l)" -ge 4 ] || fehler "Routenliste unvollständig"
echo "$routen" | while read -r methode pfad; do
	pruefe "$methode $pfad ohne Gruppe" "$(anfrage "$methode" "$pfad" -u "test-fremd:$passwort" -H 'OCS-APIRequest: true')" 403
	pruefe "$methode $pfad nicht angemeldet" "$(anfrage "$methode" "$pfad" -H 'OCS-APIRequest: true' -H 'Accept: application/json')" 401
	if [ "$methode" != GET ]; then
		pruefe "$methode $pfad ohne CSRF-Schlüssel" "$(anfrage "$methode" "$pfad" -u "admin:$NC_ADMIN_PASSWORT")" 412
	fi
done

occ group:adduser admin test-fremd >/dev/null
pruefe "Administrator ohne Gruppe" "$(anfrage GET "/apps/$app/" -u "test-fremd:$passwort" -H 'OCS-APIRequest: true')" 403

mitglied() { m=$1; p=$2; shift 2; anfrage "$m" "/apps/$app$p" -u "test-mitglied:$passwort" -H 'OCS-APIRequest: true' -H 'Content-Type: application/json' "$@"; }
pruefe "Mitglied öffnet die App" "$(mitglied GET /)" 200
pruefe "Mitglied ändert Einstellungen nicht" "$(mitglied PUT /einstellungen -d '{"group":"admin"}')" 403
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
rm -f "$antwort" "$antwort.kopf"

db leeren
cd .. # die Aufräumarbeiten laufen danach wieder in dev/
status=0
NC_URL="http://localhost:${NC_PORT:-8035}" TEST_PASSWORT="$passwort" npx playwright test --config tests/app/playwright.config.js || status=$?
cd dev
exit $status
