#!/bin/sh
# Daily database backup for a Linux hosting server.
# 1) Fill in the 3 values below.  2) chmod +x backup.sh
# 3) Run it every night:   crontab -e   then add:   0 2 * * * /full/path/to/database/backup.sh
DB_NAME="your_database"
DB_USER="your_user"
DB_PASS="your_password"
OUT="$(dirname "$0")/../../interconnect_backups"   # keep OUTSIDE the web folder
mkdir -p "$OUT"
mysqldump -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" | gzip > "$OUT/interconnect_$(date +%F).sql.gz"
find "$OUT" -name 'interconnect_*.sql.gz' -mtime +14 -delete   # keep the last 14 days
