#!/bin/sh
# Erzeugt bei jedem Start eine eigene Zertifizierungsstelle und ein Zertifikat für "ftps".
set -eu
mkdir -p /tls && cd /tls
openssl req -x509 -newkey rsa:2048 -nodes -days 30 -subj "/CN=Test-CA" -keyout ca.key -out ca.crt 2>/dev/null
openssl req -newkey rsa:2048 -nodes -subj "/CN=ftps" -keyout server.key -out server.csr 2>/dev/null
printf 'subjectAltName=DNS:ftps' > san
openssl x509 -req -in server.csr -CA ca.crt -CAkey ca.key -CAcreateserial -days 30 -extfile san -out server.crt 2>/dev/null
useradd -m -s /usr/sbin/nologin webseite
echo "webseite:$FTPS_PASSWORT" | chpasswd
mkdir -p /run/proftpd
exec proftpd --nodaemon
