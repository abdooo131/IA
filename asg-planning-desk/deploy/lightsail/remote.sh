#!/usr/bin/env bash
# Server side of deploy.sh. Do not run by hand: deploy.sh uploads and runs it.
#   remote.sh <release name> <tarball> <port>
# Releases live in ~/mizan/releases, ~/mizan/current points at the live one, and a systemd
# service "mizan" serves it on the port. Tally's folders, services and nginx are never touched.
set -euo pipefail

REL="$1"; TGZ="$2"; PORT="$3"
BASE="${MIZAN_BASE:-$HOME/mizan}"
UNIT="${MIZAN_UNIT:-/etc/systemd/system/mizan.service}"
SVC=mizan
KEEP=3

die(){ echo "ERROR: $*" >&2; exit 1; }
step(){ printf '\n==> %s\n' "$*"; }
PY="$(command -v python3 || true)"
[ -n "$PY" ] || die "python3 is not installed on the server (sudo apt-get install -y python3)"

answers(){ "$PY" - "$PORT" <<'EOF'
import sys, urllib.request
try:
    body = urllib.request.urlopen(f"http://127.0.0.1:{sys.argv[1]}/", timeout=3).read().decode("utf-8", "ignore")
    sys.exit(0 if "ASG Planning Desk" in body else 1)
except Exception:
    sys.exit(1)
EOF
}

step "1/5 Unpacking release $REL"
NEW="$BASE/releases/$REL"
mkdir -p "$NEW"
tar -xzf "$TGZ" -C "$NEW"
rm -f "$TGZ"
grep -q 'ASG Planning Desk' "$NEW/index.html" || die "The release has no Mizan page"

step "2/5 Web service on port $PORT"
WANT="[Unit]
Description=Mizan demand planning, static page on port $PORT
After=network.target

[Service]
User=$(id -un)
ExecStart=$PY -m http.server $PORT --bind 0.0.0.0 --directory $BASE/current
Restart=always
RestartSec=2

[Install]
WantedBy=multi-user.target"
if [ "$(cat "$UNIT" 2>/dev/null || true)" != "$WANT" ]; then
  if ! systemctl is-active --quiet "$SVC" && "$PY" -c "import socket,sys; s=socket.socket(); s.settimeout(1); sys.exit(0 if s.connect_ex(('127.0.0.1', $PORT)) == 0 else 1)"; then
    die "Port $PORT is already used by another program on this server. Run again with MIZAN_PORT=8081 (and open that port instead)."
  fi
  echo "$WANT" | sudo tee "$UNIT" >/dev/null
  sudo systemctl daemon-reload
  sudo systemctl enable "$SVC" >/dev/null 2>&1
  echo "Service installed"
else
  echo "Service already set up"
fi

step "3/5 Switching over"
PREV="$(readlink "$BASE/current" 2>/dev/null || true)"
ln -sfn "$NEW" "$BASE/current.new" && mv -Tf "$BASE/current.new" "$BASE/current"
sudo systemctl restart "$SVC"

step "4/5 Checking the site answers"
ok=0
for _ in $(seq 1 15); do if answers; then ok=1; break; fi; sleep 1; done
if [ "$ok" != 1 ]; then
  if [ -n "$PREV" ] && [ -d "$PREV" ]; then
    echo "The new version did not answer. Switching back to $(basename "$PREV")"
    ln -sfn "$PREV" "$BASE/current.new" && mv -Tf "$BASE/current.new" "$BASE/current"
    sudo systemctl restart "$SVC"
  fi
  die "Deploy failed: http://127.0.0.1:$PORT did not answer. See: sudo journalctl -u $SVC -n 50"
fi
echo "OK, $REL answers on port $PORT"

step "5/5 Cleaning up, keeping the last $KEEP releases"
LIVE="$(readlink "$BASE/current")"
ls -1dt "$BASE"/releases/*/ 2>/dev/null | sed 's#/$##' | tail -n +$((KEEP + 1)) | while read -r d; do
  [ "$d" = "$LIVE" ] || rm -rf "$d"
done
ls -1t "$BASE/releases"
