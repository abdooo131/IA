#!/bin/bash
# Update the live People of Shiply server in one command. Run it on the CEO's Mac:
#   bash ~/shiply-ia/people-of-shiply/tools/update_server.sh
# It gets the latest version, makes a backup on the server, copies the files, and runs the setup script again
# (which never touches config.php, the database password or the data folder).
set -euo pipefail
HOST="${POS_HOST:-ubuntu@13.53.233.36}"
KEY="${POS_KEY:-$HOME/.ssh/people-of-shiply_rsa}"
DOMAIN="${POS_DOMAIN:-people.shiply-eg.com}"
BRANCH="${POS_BRANCH:-claude/youthful-brahmagupta-nr53u2}"
DIR="$(cd "$(dirname "$0")/.." && pwd)"
SSH="ssh -i $KEY -o ConnectTimeout=15"

echo "== 1/4 Getting the latest version"
git -C "$DIR" pull --ff-only origin "$BRANCH"

echo "== 2/4 Backup on the server before updating"
$SSH "$HOST" "sudo -u www-data php /var/www/people/tools/backup.php --quiet && ls -1t /var/www/people/data/backups | head -1" || echo "   (no backup made: first install, or the backup failed; carrying on)"

echo "== 3/4 Copying the files"
rsync -az --delete --exclude .git --exclude config.php --include 'data/.htaccess' --exclude 'data/*' -e "$SSH" "$DIR"/ "$HOST":/tmp/people/

echo "== 4/4 Installing"
$SSH "$HOST" "sudo bash /tmp/people/tools/server_setup.sh $DOMAIN" | grep -E '^==|Done|error|Error|failed|already' || true
code=$(curl -s -o /dev/null -w '%{http_code}' "https://$DOMAIN/api/?a=load")
if [ "$code" = 200 ]; then echo "Updated. https://$DOMAIN answers normally."; else echo "Warning: https://$DOMAIN answered $code. Send this to Claude."; fi
