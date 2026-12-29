#!/bin/sh
# Startet die lokale Nextcloud 35 und aktiviert die App.
set -eu
cd "$(dirname "$0")"
if [ ! -f .env ]; then
	(umask 077; echo "NC_ADMIN_PASSWORT=$(openssl rand -hex 12)" > .env)
fi
docker compose up -d --build
occ() { docker compose exec -T -u www-data nextcloud php occ "$@"; }
i=0
until occ status 2>/dev/null | grep -q 'installed: true'; do
	i=$((i + 1))
	[ "$i" -lt 60 ] || { echo "Nextcloud startet nicht." >&2; docker compose logs --tail 30; exit 1; }
	sleep 2
done
occ upgrade --no-interaction # nötig nach einer neuen App-Version
occ app:enable easywebseitegenerator
occ app:disable firstrunwizard >/dev/null # Einführungsfenster stört beim Testen
occ group:add Webseite >/dev/null 2>&1 || true # gibt es nach dem ersten Start schon
occ group:adduser Webseite admin
if [ -z "$(occ config:app:get easywebseitegenerator target_type || true)" ]; then
	occ config:app:set easywebseitegenerator target_type --value local >/dev/null
	occ config:app:set easywebseitegenerator target_path --value /var/www/webspace/seite >/dev/null
fi
echo "Webspace: Ordner /var/www/webspace/seite, zu sehen auf http://localhost:${WEB_PORT:-8036}"
echo "Bereit: http://localhost:${NC_PORT:-8035}, Benutzer admin, Passwort in dev/.env"
