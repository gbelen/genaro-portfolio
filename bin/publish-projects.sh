#!/usr/bin/env bash
#
# Adds the projects that are new in bin/content/projects.json to the published site. Run it on
# your computer, before pushing them:
#
#   bin/publish-projects.sh [ssh alias of the server, "ovh" by default]
#
# On the server it only writes in the site: its database and its uploads folder, as the user that
# owns it. The files travel in a temporary folder that is deleted at the end.

set -euo pipefail
cd "$(dirname "$0")/.."

server="${1:-ovh}"
site=/var/www/genarocom

echo "1/3 Sending the content"
folder="$(ssh -T "$server" 'mktemp -d' 2> /dev/null < /dev/null | tr -d '\r')"
[[ "$folder" =~ ^/tmp/[A-Za-z0-9._-]+$ ]] || { echo "The server did not answer." >&2; exit 1; }
COPYFILE_DISABLE=1 tar --no-xattrs -cz -C bin/content . | ssh -T "$server" "tar xz -C $folder && chmod -R u=rwX,go=rX $folder"

echo "2/3 Adding the projects (it asks for your sudo password)"
ssh -t "$server" "sudo -u \$(stat -c %U $site/wp-config.php) php $folder/add-projects.php $site; result=\$?; rm -r $folder; exit \$result"

echo "3/3 Checking the site"
bin/check.sh https://genaro.com.do
