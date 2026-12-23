#!/usr/bin/env bash
#
# Makes dist/genaro-portfolio.zip (new site) and dist/genaro-update.tar.gz (update), with what a server needs: theme, plugins and starting content.
# Unzip it in the WordPress folder; every file goes inside wp-content/.
#
# Usage: npm run package

set -euo pipefail
cd "$(dirname "$0")/.."

npm run build

rm -rf dist/wp-content dist/genaro-portfolio.zip dist/genaro-update.tar.gz
content=dist/wp-content
mkdir -p "$content/themes/genaro" "$content/plugins"

cp -R theme/. "$content/themes/genaro/"
for plugin in plugins/*/; do
	name="$(basename "$plugin")"
	cp -R "$plugin" "$content/plugins/$name"
	rm -rf "$content/plugins/$name/src" # The server runs the compiled files in build/.
done
cp -R bin/content "$content/seed"
cp bin/seed.sh bin/check.sh "$content/seed/"
find dist -name '.DS_Store' -delete

(cd dist && zip -qr genaro-portfolio.zip wp-content)
COPYFILE_DISABLE=1 tar --no-xattrs -czf dist/genaro-update.tar.gz -C dist wp-content
cp bin/update-server.sh dist/
rm -rf "$content"
ls -lh dist/genaro-portfolio.zip dist/genaro-update.tar.gz
