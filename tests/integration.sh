#!/bin/sh
# Prüft gegen die lokale Nextcloud: App aktiv, Zugriff nur für Berechtigte.
set -eu
cd "$(dirname "$0")/../dev"
. ./.env
basis="http://localhost:${NC_PORT:-8035}"
occ() { docker compose exec -T -u www-data nextcloud php occ "$@"; }

occ app:list --enabled --output=json | grep -q '"easywebseitegenerator"' || { echo "App ist nicht aktiv." >&2; exit 1; }

passwort=$(openssl rand -hex 12)
occ user:delete ohnegruppe >/dev/null 2>&1 || true
docker compose exec -T -u www-data -e OC_PASS="$passwort" nextcloud php occ user:add --password-from-env ohnegruppe >/dev/null
trap 'occ user:delete ohnegruppe >/dev/null' EXIT

pruefe() { # Beschreibung, erwarteter Code, curl-Argumente
	text=$1; soll=$2; shift 2
	ist=$(curl -s -o /dev/null -w '%{http_code}' "$@" "$basis/index.php/apps/easywebseitegenerator/")
	[ "$ist" = "$soll" ] || { echo "FEHLER $text: $ist statt $soll" >&2; exit 1; }
	echo "ok $text: $ist"
}
pruefe "Administrator" 200 -u "admin:$NC_ADMIN_PASSWORT"
pruefe "Konto ohne Rechte" 403 -u "ohnegruppe:$passwort"
pruefe "nicht angemeldet" 401 -H 'Accept: application/json'
for datei in js/easywebseitegenerator-main.mjs css/easywebseitegenerator-main.css; do
	curl -fsS -o /dev/null "$basis/custom_apps/easywebseitegenerator/$datei" || { echo "FEHLER $datei fehlt" >&2; exit 1; }
	echo "ok $datei"
done
