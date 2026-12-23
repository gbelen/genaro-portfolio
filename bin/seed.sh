#!/usr/bin/env bash
#
# Turns an empty WordPress into this site: theme, permalinks, Home page and projects.
# From then on, the content is edited in the admin, not here.
#
# Usage:
#   bin/seed.sh           Creates what is missing. Never touches existing content.
#   bin/seed.sh --force   Also overwrites the Home page and the projects with bin/content/.
#
# WP_ENV_CONTAINER=tests-cli runs it on the second WordPress of wp-env (for tests).

set -euo pipefail
cd "$(dirname "$0")/.."

container="${WP_ENV_CONTAINER:-cli}"
force="${1:-}"

wp() { npx wp-env run "$container" wp "$@"; }

wp theme activate genaro < /dev/null
wp option update blogname "Genaro Heredia Belen" < /dev/null
wp option update blogdescription "Full-stack developer and product builder" < /dev/null
wp rewrite structure '/%postname%/' < /dev/null

id="$(wp post list --post_type=page --name=home --post_status=any --field=ID 2>/dev/null < /dev/null | tr -d '[:space:]')"

if [ -z "$id" ]; then
	id="$(wp post create - --post_type=page --post_title=Home --post_name=home --post_status=publish --porcelain 2>/dev/null < bin/content/home.html | tr -d '[:space:]')"
	echo "Home page created (ID $id)."
elif [ "$force" = "--force" ]; then
	wp post update "$id" - < bin/content/home.html
	echo "Home page overwritten (ID $id)."
else
	echo "Home page already exists (ID $id). Use --force to overwrite it."
fi

wp option update show_on_front page < /dev/null
wp option update page_on_front "$id" < /dev/null

if [ "$force" = "--force" ]; then
	wp eval-file wp-content/seed/projects.php force < /dev/null
else
	wp eval-file wp-content/seed/projects.php < /dev/null
fi
