#!/usr/bin/env bash
#
# Weekly database backup, run by the host's cron (see DEPLOY.md):
#   bin/backup-db.sh            dump to app/backups/pef-calculator-YYYY-MM-DD.sql.gz, keep the newest 8
#
# Credentials are read from DATABASE_URL (.env / .env.local), so nothing secret is stored here.
# The password is passed in a temporary option file, never on the command line.

set -euo pipefail

APP="$(cd "$(dirname "$0")/.." && pwd)"
BACKUPS="${BACKUP_DIR:-$APP/backups}"
KEEP="${BACKUP_KEEP:-8}"
PHP="${PHP_BIN:-php}"

mkdir -p "$BACKUPS"
chmod 700 "$BACKUPS"

# Turn DATABASE_URL into a MySQL option file (umask keeps it private).
umask 077
CNF="$(mktemp)"
trap 'rm -f "$CNF"' EXIT
DB_NAME="$(cd "$APP" && "$PHP" -r '
    require "vendor/autoload.php";
    (new Symfony\Component\Dotenv\Dotenv())->bootEnv(".env");
    $u = parse_url($_SERVER["DATABASE_URL"] ?? $_ENV["DATABASE_URL"]);
    $cnf = sprintf("[client]\nuser=\"%s\"\npassword=\"%s\"\nhost=\"%s\"\nport=%d\n",
        addcslashes(urldecode($u["user"] ?? ""), "\"\\"), addcslashes(urldecode($u["pass"] ?? ""), "\"\\"),
        $u["host"] ?? "localhost", $u["port"] ?? 3306);
    file_put_contents($argv[1], $cnf);
    echo ltrim($u["path"] ?? "", "/");
' "$CNF")"

[[ -n "$DB_NAME" ]] || { echo "DATABASE_URL has no database name" >&2; exit 1; }

DUMP="$(command -v mariadb-dump || command -v mysqldump)"
FILE="$BACKUPS/pef-calculator-$(date +%F).sql.gz"
"$DUMP" --defaults-extra-file="$CNF" --single-transaction --quick --routines --no-tablespaces "$DB_NAME" | gzip -9 > "$FILE.tmp"
mv "$FILE.tmp" "$FILE"

# Keep the newest $KEEP backups.
ls -1t "$BACKUPS"/pef-calculator-*.sql.gz 2>/dev/null | tail -n +"$((KEEP + 1))" | xargs -r rm -f

echo "Backup written: $FILE ($(du -h "$FILE" | cut -f1))"
