#!/usr/bin/env bash
#
# Turns an empty WordPress into this site: theme, permalinks, Home page, projects, case studies
# and their Spanish versions.
# From then on, the content is edited in the admin, not here.
#
# Usage:
#   bin/seed.sh           Creates what is missing. Never touches existing content.
#   bin/seed.sh --force   Also overwrites the Home page, the search texts, the projects
#                         and the case studies with bin/content/.
#
# WP_ENV_CONTAINER=tests-cli runs it on the second WordPress of wp-env (for tests).
#
# On a server it is wp-content/seed/seed.sh, from the package made by bin/package.sh, and
# uses the WP-CLI installed there. Run it as the user that owns the WordPress files.

set -euo pipefail
here="$(cd "$(dirname "$0")" && pwd)"
force="${1:-}"

if [ -d "$here/content" ]; then
	content="$here/content"
	container="${WP_ENV_CONTAINER:-cli}"
	cd "$here/.."
	wp() { npx wp-env run "$container" wp "$@"; }
else
	content="$here"
	cd "$here/../.."
	wp() { command wp "$@"; }
fi

# Texts that search engines and social networks show. Written in the admin after this:
# Settings > General, and the excerpt and featured image of the Home page.
search_texts() {
	wp option update blogname "Genaro Heredia Belen" < /dev/null
	wp option update blogdescription "Full-stack developer and product builder" < /dev/null
	wp option update genaro_seo_city "Santo Domingo" < /dev/null
	wp option update genaro_seo_country "DO" < /dev/null
	printf '%s\n' "https://www.linkedin.com/in/genaroheredia/" "https://github.com/gbelen" | wp option update genaro_seo_profiles
	printf '%s\n' "WordPress" "WooCommerce" "Laravel" "React" "PHP" "JavaScript" "Web performance" "Technical SEO" | wp option update genaro_seo_topics
	wp post update "$1" --post_excerpt="Full-stack developer in Santo Domingo. I build WooCommerce stores, websites and my own products with WordPress, Laravel and React. Open to remote roles." < /dev/null
	if ! wp post meta get "$1" _thumbnail_id > /dev/null 2>&1 < /dev/null; then
		wp media import wp-content/seed/images/share.png --post_id="$1" --title="Sharing image" --alt="Genaro Heredia Belen, full-stack developer and product builder" --featured_image < /dev/null
	fi
}

# For 30 seconds after its activation, Polylang opens a setup assistant. That stops the next
# admin command without an error, so the assistant goes first.
wp transient delete pll_activation_redirect < /dev/null || true

wp theme activate genaro < /dev/null
if [ "$(wp option get stylesheet 2> /dev/null < /dev/null | tr -d '[:space:]')" != "genaro" ]; then
	echo "The theme could not be activated." >&2
	exit 1
fi
wp rewrite structure '/%postname%/' < /dev/null

id="$(wp post list --post_type=page --name=home --post_status=any --lang=en --field=ID 2>/dev/null < /dev/null | tr -d '[:space:]')"

if [ -z "$id" ]; then
	id="$(wp post create - --post_type=page --post_title=Home --post_name=home --post_status=publish --porcelain 2>/dev/null < "$content/home.html" | tr -d '[:space:]')"
	search_texts "$id"
	echo "Home page created (ID $id)."
elif [ "$force" = "--force" ]; then
	wp post update "$id" - < "$content/home.html"
	search_texts "$id"
	echo "Home page overwritten (ID $id)."
else
	echo "Home page already exists (ID $id). Use --force to overwrite it."
fi

wp option update show_on_front page < /dev/null
wp option update page_on_front "$id" < /dev/null

for file in projects case-studies; do
	if [ "$force" = "--force" ]; then
		wp eval-file "wp-content/seed/$file.php" force < /dev/null
	else
		wp eval-file "wp-content/seed/$file.php" < /dev/null
	fi
done

# Spanish. The first step only sets up the languages; the second one needs them running.
wp eval-file wp-content/seed/languages.php < /dev/null
if [ "$force" = "--force" ]; then
	wp eval-file wp-content/seed/translations.php force < /dev/null
else
	wp eval-file wp-content/seed/translations.php < /dev/null
fi
if [ "$force" = "--force" ]; then
	wp eval-file wp-content/seed/services.php force < /dev/null
else
	wp eval-file wp-content/seed/services.php < /dev/null
fi
if [ "$force" = "--force" ]; then
	wp eval-file wp-content/seed/privacy.php force < /dev/null
else
	wp eval-file wp-content/seed/privacy.php < /dev/null
fi

# After the translations: it completes both versions of ProntoShop.
wp eval-file wp-content/seed/apps.php < /dev/null
