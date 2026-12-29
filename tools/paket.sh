#!/bin/sh
# Baut build/easywebseitegenerator-<Version>.tar.gz mit SHA-256-Prüfsumme.
set -eu
cd "$(dirname "$0")/.."
app=easywebseitegenerator
version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' appinfo/info.xml)
npm run build
rm -rf "build/$app"
mkdir -p "build/$app"
cp -R appinfo lib site templates img js css LICENSE "build/$app/"
rm -f "build/$app"/js/*.map
cd build
tar --owner=0 --group=0 -czf "$app-$version.tar.gz" "$app"
sha256sum "$app-$version.tar.gz" > "$app-$version.tar.gz.sha256"
cat "$app-$version.tar.gz.sha256"
