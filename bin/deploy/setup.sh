#!/usr/bin/env bash
#
# Connects GitHub Actions to the server. Run it once, on your computer:
#
#   bin/deploy/setup.sh [ssh alias of the server, "ovh" by default]
#
# It creates a new key, gives the server the public half and GitHub the private one, as a secret
# of the "production" environment, and deletes both from this computer. Run it again to change the
# key or after editing bin/deploy/deploy-genaro.

set -euo pipefail
cd "$(dirname "$0")"

server="${1:-ovh}"
repo=gbelen/genaro-portfolio
work="$(mktemp -d)"
trap 'rm -rf "${work:?}"' EXIT

gh auth status > /dev/null 2>&1 || { echo "Run first: gh auth login" >&2; exit 1; }
config="$(ssh -G "$server" 2> /dev/null)"
host="$(awk '/^hostname /{print $2}' <<< "$config")"
port="$(awk '/^port /{print $2}' <<< "$config")"
name="$host"
[ "$port" = 22 ] || name="[$host]:$port"
ssh-keygen -F "$name" 2> /dev/null | grep -v '^#' > "$work/known_hosts" || { echo "Connect once with: ssh $server" >&2; exit 1; }

echo "1/3 New key"
ssh-keygen -q -t ed25519 -N '' -C github-actions -f "$work/key"

echo "2/3 Server (it asks for your sudo password)"
folder="$(ssh -T "$server" 'mktemp -d' 2> /dev/null < /dev/null | tr -d '\r')"
[[ "$folder" == /tmp/* ]] || { echo "The server did not answer." >&2; exit 1; }
scp -q "$work/key.pub" server.sh deploy-genaro "$server:$folder/"
ssh -t "$server" "sudo bash $folder/server.sh $folder/key.pub $folder/deploy-genaro; result=\$?; rm -r $folder; exit \$result"

echo "3/3 GitHub"
gh api --silent -X PUT "repos/$repo/environments/production" --input - <<< '{"deployment_branch_policy":{"protected_branches":false,"custom_branch_policies":true}}'
gh api "repos/$repo/environments/production/deployment-branch-policies" --jq '.branch_policies[].name' | grep -qx main ||
	gh api --silent -X POST "repos/$repo/environments/production/deployment-branch-policies" -f name=main
gh secret set DEPLOY_KEY --repo "$repo" --env production < "$work/key"
gh secret set DEPLOY_KNOWN_HOSTS --repo "$repo" --env production < "$work/known_hosts"
printf '%s' "$host" | gh secret set DEPLOY_HOST --repo "$repo" --env production
printf '%s' "$port" | gh secret set DEPLOY_PORT --repo "$repo" --env production

echo "READY. The next push to main publishes the site by itself."
