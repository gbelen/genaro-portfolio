#!/usr/bin/env bash
#
# Smoke test: opens the home page and checks that nothing is missing.
#
# Usage: bin/check.sh [URL]   (default: http://localhost:8888)

set -euo pipefail

url="${1:-http://localhost:8888}"
url="${url%/}"
page="$(mktemp)"
trap 'rm -f "$page"' EXIT
failed=0

check() { # check "what" expected actual
	if [ "$2" = "$3" ]; then
		echo "ok    $1"
	else
		echo "FAIL  $1: expected $2, got $3"
		failed=1
	fi
}

count() { { grep -oE "$1" "$page" || true; } | wc -l | tr -d '[:space:]'; }

check "home page responds" 200 "$(curl -sL -m 60 -o "$page" -w '%{http_code}' "$url/")"
check "no PHP errors on the page" 0 "$(count '(Fatal error|Warning|Notice|Deprecated)</b>:')"
check "large projects" 5 "$(count 'class="pfp-feature"')"
check "cards" 13 "$(count 'class="pfp-card[ "]')"
check "products" 6 "$(count 'class="pfp-tile[ "]')"
check "career bars" 4 "$(count 'class="pfp-bar"')"

check "case study linked from its product" 1 "$(count 'href="[^"]*/work/mio-connect/"')"
check "case study opens" 200 "$(curl -sL -m 30 -o /dev/null -w '%{http_code}' "$url/work/mio-connect/")"

# What search engines and social networks read.
check "one title, with my name" 1 "$(count '<title>Genaro Heredia Belen [^<]+</title>')"
check "one description" 1 "$(count '<meta name="description" content="[^"]{50,160}"')"
check "one canonical address" 1 "$(count '<link rel="canonical"')"
check "not hidden from search engines" 0 "$(count 'noindex')"
check "structured data" 1 "$(count '"@type":"Person"')"
image="$(grep -oE 'property="og:image" content="[^"]+' "$page" | sed 's/.*content="//' || true)"
check "sharing image opens" "200 image/png" "$(curl -sL -m 30 -o /dev/null -w '%{http_code} %{content_type}' "${image:-$url/no-image}")"

# Nobody should find the name used to log in.
users="$(curl -sL -m 30 "$url/wp-sitemap.xml" | grep -c 'sitemap-users' || true)"
check "sitemap without users" 0 "$users"
check "author pages closed" 404 "$(curl -sL -m 30 -o /dev/null -w '%{http_code}' "$url/?author=1")"
check "users closed in the REST API" 404 "$(curl -sL -m 30 -o /dev/null -w '%{http_code}' "$url/wp-json/wp/v2/users")"

# Every link to a section must have a section to go to.
broken=""
for anchor in $(grep -oE "href=\"($url/)?#[^\"]+\"" "$page" | sed -E 's/.*#([^"]+)"/\1/' | sort -u); do
	grep -q "id=\"$anchor\"" "$page" || broken="$broken $anchor"
done
check "no broken section links" "" "$broken"

check "/cv/ leads to the PDF" "200 application/pdf" "$(curl -sL -m 30 -o /dev/null -w '%{http_code} %{content_type}' "$url/cv/")"

exit "$failed"
