#!/usr/bin/env bash
#
# Prepares the server once: a user for GitHub that can only run deploy-genaro.
# bin/deploy/setup.sh copies it to the server and runs it.
#
# Usage: sudo bash server.sh key.pub deploy-genaro

set -euo pipefail

key="$(cat "${1:?}")"
script="${2:?}"
user=deploy-genaro
target=/usr/local/sbin/deploy-genaro

[ "$(id -u)" = 0 ] || { echo "Run it with sudo." >&2; exit 1; }
[[ "$key" =~ ^ssh-ed25519\ [A-Za-z0-9+/=]+\ [A-Za-z0-9._-]+$ ]] || { echo "That is not an ed25519 public key." >&2; exit 1; }
command -v flock curl php tar > /dev/null

install -o root -g root -m 755 "$script" "$target"

id "$user" > /dev/null 2>&1 || useradd --system --create-home --home-dir "/home/$user" --shell /bin/sh "$user"
usermod -p '*' "$user" # No password: only the key gets in.

# "restrict" closes terminal, tunnels and forwarding; "command" ignores whatever is asked for.
# root owns the file, so that user cannot change its own limits.
install -d -o root -g "$user" -m 750 "/home/$user/.ssh"
printf 'restrict,command="sudo -n %s" %s\n' "$target" "$key" > "/home/$user/.ssh/authorized_keys"
chown "root:$user" "/home/$user/.ssh/authorized_keys"
chmod 640 "/home/$user/.ssh/authorized_keys"

rule="$(mktemp)"
printf '%s ALL=(root) NOPASSWD: %s ""\n' "$user" "$target" > "$rule"
visudo -cqf "$rule"
install -o root -g root -m 440 "$rule" /etc/sudoers.d/deploy-genaro
rm -f "$rule"

allowed="$(sshd -T 2> /dev/null | grep -iE '^allow(users|groups) ' || true)"
[ -z "$allowed" ] || echo "NOTICE: SSH only lets in: $allowed. Add $user there."
echo "SERVER READY: $user can only run $target."
