#!/usr/bin/env bash
# Deploy Mizan (ASG Planning Desk) to a Lightsail server, from your Mac.
#
#   asg-planning-desk/deploy/lightsail/deploy.sh 16.16.224.173
#
# Mizan is one static page, so a deploy is: copy the last commit's page to a new release
# folder on the server, point "current" at it, restart the small web service on port 8080,
# check it answers, and roll back by itself if it does not. It runs beside Tally and never
# touches Tally's files or web server.
#
# Settings (optional, as environment variables):
#   MIZAN_SSH_KEY   SSH key file             (default ~/.ssh/eve-planner_rsa)
#   MIZAN_SSH_USER  login user on the server (default: tries ubuntu, bitnami, ec2-user, admin)
#   MIZAN_PORT      port Mizan listens on    (default 8080)
set -euo pipefail

HOST="${1:-}"
if [ -z "$HOST" ]; then echo "Usage: $0 <server ip>   e.g. $0 16.16.224.173" >&2; exit 2; fi
KEY="${MIZAN_SSH_KEY:-$HOME/.ssh/eve-planner_rsa}"
PORT="${MIZAN_PORT:-8080}"
APP=asg-planning-desk
HERE="$(cd "$(dirname "$0")" && pwd)"
REPO="$(git -C "$HERE" rev-parse --show-toplevel)"

die(){ echo "ERROR: $*" >&2; exit 1; }
step(){ printf '\n==> %s\n' "$*"; }

[ -f "$KEY" ] || die "SSH key not found: $KEY (set MIZAN_SSH_KEY to the right file)"
SSH_OPTS=(-i "$KEY" -o StrictHostKeyChecking=accept-new -o ConnectTimeout=10)

step "Connecting to $HOST"
LOGIN="${MIZAN_SSH_USER:-}"
if [ -z "$LOGIN" ]; then
  for u in ubuntu bitnami ec2-user admin; do
    if ssh "${SSH_OPTS[@]}" -o BatchMode=yes "$u@$HOST" true 2>/dev/null; then LOGIN="$u"; break; fi
  done
fi
[ -n "$LOGIN" ] || die "Could not log in to $HOST with $KEY. Set MIZAN_SSH_USER to the user you use for Tally."
echo "Logged in as $LOGIN"

step "Packing the last commit"
if ! git -C "$REPO" diff --quiet HEAD -- "$APP/index.html" "$APP/sample-data"; then
  echo "Note: you have uncommitted changes to the page. Only the last commit is deployed."
fi
SHA="$(git -C "$REPO" rev-parse --short HEAD)"
REL="$(date +%Y%m%d-%H%M%S)-$SHA"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
git -C "$REPO" archive --format=tar HEAD "$APP/index.html" "$APP/sample-data" | tar -x -C "$TMP"
tar -C "$TMP/$APP" -czf "$TMP/mizan-$REL.tgz" index.html sample-data
cp "$HERE/remote.sh" "$TMP/mizan-remote-$REL.sh"
echo "Release $REL"

step "Copying to the server"
scp "${SSH_OPTS[@]}" -q "$TMP/mizan-$REL.tgz" "$TMP/mizan-remote-$REL.sh" "$LOGIN@$HOST:/tmp/"

ssh "${SSH_OPTS[@]}" "$LOGIN@$HOST" "bash /tmp/mizan-remote-$REL.sh '$REL' /tmp/mizan-$REL.tgz '$PORT'; rc=\$?; rm -f /tmp/mizan-remote-$REL.sh; exit \$rc"

step "Checking from your Mac"
PAGE="$(curl -fsS -m 15 "http://$HOST:$PORT/" 2>/dev/null || true)"
if [[ "$PAGE" == *'ASG Planning Desk'* ]]; then
  echo "Mizan is live: http://$HOST:$PORT"
else
  echo "Mizan runs on the server, but this Mac can't reach http://$HOST:$PORT yet."
  echo "Open the port once: Lightsail console > your instance > Networking > IPv4 Firewall > Add rule:"
  echo "  Application Custom, Protocol TCP, Port $PORT. Then open http://$HOST:$PORT"
fi
