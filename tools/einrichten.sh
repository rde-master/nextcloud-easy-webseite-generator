#!/bin/sh
# Lädt gitleaks in fester Version mit Prüfsumme und schaltet den Commit-Schutz ein.
set -eu
cd "$(dirname "$0")/.."
VERSION=8.30.1
SHA256=551f6fc83ea457d62a0d98237cbad105af8d557003051f41f3e7ca7b3f2470eb
mkdir -p tools/bin
archiv=$(mktemp)
trap 'rm -f "$archiv"' EXIT
curl -fsSL -o "$archiv" "https://github.com/gitleaks/gitleaks/releases/download/v$VERSION/gitleaks_${VERSION}_linux_x64.tar.gz"
echo "$SHA256  $archiv" | sha256sum -c - >/dev/null
tar -xzf "$archiv" -C tools/bin gitleaks
git config core.hooksPath .githooks
echo "gitleaks $VERSION bereit, Commit-Schutz aktiv."
