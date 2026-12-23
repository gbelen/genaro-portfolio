#!/usr/bin/env bash
#
# Runs on the server: updates the theme and the plugins, and adds the service pages if they are
# missing. Texts edited in the admin stay as they are, and nothing is deleted: the previous
# files and a copy of the database go to a backup folder.
#
# Usage: sudo bash update-server.sh genaro-update.tar.gz [/var/www/genarocom]

set -euo pipefail

package="${1:?Missing the path of genaro-update.tar.gz}"
site="${2:-/var/www/genarocom}"
stop() { echo "STOP: $1 Nothing was changed." >&2; exit 1; }

[ "$(id -u)" = 0 ] || stop "Run it with sudo."
[ -f "$package" ] || stop "$package does not exist."
[ -f "$site/wp-config.php" ] || stop "There is no WordPress in $site."

owner="$(stat -c '%U' "$site/wp-config.php")"
group="$(stat -c '%G' "$site/wp-config.php")"
backup="${BACKUPS:-/root}/genaro-backup-$(date +%Y%m%d-%H%M%S)"
new="$(mktemp -d)"
tar xzf "$package" -C "$new" --no-same-owner
[ -f "$new/wp-content/themes/genaro/style.css" ] || stop "The package has no theme."
chmod -R u=rwX,go=rX "$new"

umask 077
mkdir -p "$backup/themes" "$backup/plugins"
database="$(sed -nE "s/^define\( 'DB_NAME', '([^']+)' \);.*/\1/p" "$site/wp-config.php")"
mysqldump --single-transaction --no-tablespaces "$database" > "$backup/database.sql" || stop "The database could not be copied."
umask 022

for path in "$new"/wp-content/themes/* "$new"/wp-content/plugins/*; do
	part="${path#"$new/wp-content/"}"
	chown -R "$owner:$group" "$path"
	[ ! -e "$site/wp-content/$part" ] || mv "$site/wp-content/$part" "$backup/$part"
	mv "$path" "$site/wp-content/$part"
	echo "Updated: $part"
done

su -s /bin/bash "$owner" -c "php '$new/wp-content/seed/services.php' '$site'"
echo "DONE. Previous version and database: $backup"
