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
check "cards" 18 "$(count 'class="pfp-card[ "]')"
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

# Spanish: the same page at /es/, and each language pointing to the other.
check "English page declares its language" 1 "$(count '<html lang="en-US"')"
check "English page points to the Spanish one" 1 "$(count 'href="[^"]*/es/" hreflang="es"')"
english="$page"
page="$(mktemp)"
trap 'rm -f "$english" "$page"' EXIT
check "Spanish home page responds" 200 "$(curl -sL -m 60 -o "$page" -w '%{http_code}' "$url/es/")"
check "Spanish page declares its language" 1 "$(count '<html lang="es-DO"')"
check "Spanish title" 1 "$(count '<title>Genaro Heredia Belen [^<]*Desarrollador[^<]*</title>')"
check "Spanish page has the same projects" "5 18 6" "$(count 'class="pfp-feature"') $(count 'class="pfp-card[ "]') $(count 'class="pfp-tile[ "]')"
check "Spanish menu" 1 "$(count '>Tiendas<')"
check "Spanish contact text" 1 "$(count 'Escríbeme</h2>')"
check "Spanish case study linked from its product" 1 "$(count 'href="[^"]*/es/work/mio-connect-pagos-woocommerce/"')"
check "Spanish case study opens" 200 "$(curl -sL -m 30 -o /dev/null -w '%{http_code}' "$url/es/work/mio-connect-pagos-woocommerce/")"

# Service pages: opens, has one title and a description, and points to the other language.
service_page() {
	local html
	html="$(curl -sL -m 30 -w 'status:%{http_code}' "$url$1")"
	check "$1 linked from its home page" 1 "$(count "href=\"$1\"")"
	check "$1 opens, complete, with its translation" "200 1 1 1" \
		"${html##*status:} $(grep -o '<h1' <<< "$html" | wc -l | tr -d ' ') $(grep -oE '<meta name="description" content="[^"]{50,160}"' <<< "$html" | wc -l | tr -d ' ') $(grep -oE "href=\"[^\"]*$2\" hreflang=\"$3\"" <<< "$html" | wc -l | tr -d ' ')"
}
service_page /es/tiendas-online/ /online-store-development/ en
service_page /es/optimizacion-velocidad-web/ /website-speed-optimization/ en
service_page /es/mantenimiento-wordpress/ /wordpress-maintenance/ en
page="$english"
service_page /online-store-development/ /es/tiendas-online/ es
service_page /website-speed-optimization/ /es/optimizacion-velocidad-web/ es
service_page /wordpress-maintenance/ /es/mantenimiento-wordpress/ es

# Privacy page, in both languages.
for path in /privacy/ /es/privacidad/; do
	check "$path opens, with one title" "200 1" "$(curl -sL -m 30 -w 'status:%{http_code}' "$url$path" | awk '/<h1/{n++} match($0,/status:[0-9]+/){s=substr($0,RSTART+7,3)} END{print s, n+0}')"
done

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

# Links that leave the site open in a new tab; the others do not.
tabs="$(grep -oE '<a [^>]*>' "$page" | awk -v site="${url#*://}" '
	{ out = ($0 ~ /href="https?:\/\//  && index($0, "://" site) == 0) || $0 ~ /href="[^"]*\/cv\/"/; tab = /target="_blank"/ }
	out && tab { n++ } out != tab { bad++ }
	END { print (n > 20 ? "many" : n + 0), bad + 0 }')"
check "only outside links open in a new tab" "many 0" "$tabs"

check "/cv/ leads to the PDF" "200 application/pdf" "$(curl -sL -m 30 -o /dev/null -w '%{http_code} %{content_type}' "$url/cv/")"

exit "$failed"
