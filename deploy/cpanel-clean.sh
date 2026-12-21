#!/bin/bash
# Clean a cPanel account before installing Atlas: back up, then remove the old website.
#
#   bash cpanel-clean.sh sarafbook.com
#
# Backs up to ~/backup-before-atlas-<date>: every database (mysqldump), the files that are removed and the
# crontab. Then removes the website files and folders, all databases and database users, subdomains and
# cron jobs. Mail, certificates, SSH keys, logs and earlier backups stay.
# Refuses unless the domain given is the account's main domain.
set -euo pipefail
DOMAIN="${1:?Give the main domain of the account, e.g. sarafbook.com}"
PHP="${PHP:-php}"
J() { "$PHP" -r "$1"; }
panel() { uapi --output=json "$@" | J '$r = json_decode(stream_get_contents(STDIN), true)["result"] ?? []; if ((int) ($r["status"] ?? 0) !== 1) { fwrite(STDERR, implode(" ", (array) ($r["errors"] ?? ["no answer"]))."\n"); exit(1); }'; }

main=$(uapi --output=json DomainInfo list_domains | J '$d = json_decode(stream_get_contents(STDIN), true)["result"]["data"] ?? []; echo $d["main_domain"] ?? "";')
[ "$main" = "$DOMAIN" ] || { echo "Refused: the main domain of this account is '$main', not '$DOMAIN'."; exit 1; }

stamp=$(date +%Y%m%d-%H%M%S)
bk="$HOME/backup-before-atlas-$stamp"
mkdir -p "$bk" && chmod 700 "$bk"
keep='^(\..*|etc|mail|logs|ssl|tmp|public_ftp|public_html|access-logs|www|perl5|backup-before-atlas-.*|atlas-ops)$'
echo "Backup folder: $bk"

# 1. databases: dumped with a temporary database user, then removed
dbs=$(uapi --output=json Mysql list_databases | J '$d = json_decode(stream_get_contents(STDIN), true)["result"]["data"] ?? []; foreach ($d as $x) echo $x["database"], "\n";')
if [ -n "$dbs" ]; then
  me=$(whoami); bku="${me}_bk$(date +%s | tail -c 5)"; pw="Bk$(head -c 18 /dev/urandom | od -An -tx1 | tr -d ' \n')9"
  panel Mysql create_user name="$bku" password="$pw"
  for db in $dbs; do
    panel Mysql set_privileges_on_database user="$bku" database="$db" privileges='ALL PRIVILEGES'
    MYSQL_PWD="$pw" mysqldump -u "$bku" --single-transaction --routines --triggers --no-tablespaces "$db" | gzip > "$bk/$db.sql.gz"
    echo "Backed up database $db ($(du -h "$bk/$db.sql.gz" | cut -f1))"
  done
  panel Mysql delete_user name="$bku"
fi

# 2. files and crontab
crontab -l > "$bk/crontab.txt" 2>/dev/null || true
items=$(cd "$HOME" && ls -A | grep -Ev "$keep" || true)
( cd "$HOME" && tar czf "$bk/files.tgz" public_html $items ) 2>/dev/null || true
echo "Backed up files ($(du -h "$bk/files.tgz" | cut -f1)) and crontab"

# nothing is removed unless every backup is there
for db in $dbs; do [ -s "$bk/$db.sql.gz" ] || { echo "Backup of $db is missing; nothing was removed."; exit 1; }; done
[ -s "$bk/files.tgz" ] || { echo "Backup of the files is missing; nothing was removed."; exit 1; }

# 3. remove
crontab -r 2>/dev/null || true; echo "Removed cron jobs"
CPAPI2=$(command -v cpapi2 || ls /usr/local/cpanel/bin/cpapi2 2>/dev/null || true)
for sub in $(uapi --output=json DomainInfo list_domains | J '$d = json_decode(stream_get_contents(STDIN), true)["result"]["data"] ?? []; $s = $d["sub_domains"] ?? []; usort($s, fn ($a, $b) => strlen($b) <=> strlen($a)); foreach ($s as $x) echo $x, "\n";'); do
  if [ -n "$CPAPI2" ] && "$CPAPI2" --output=json SubDomain delsubdomain domain="$sub" | grep -q '"result":1'; then echo "Removed subdomain $sub"; else echo "Subdomain $sub not removed here: remove it in cPanel > Domains"; fi
done
for db in $dbs; do panel Mysql delete_database name="$db"; echo "Removed database $db"; done
for u in $(uapi --output=json Mysql list_users | J '$d = json_decode(stream_get_contents(STDIN), true)["result"]["data"] ?? []; foreach ($d as $x) echo $x["user"], "\n";'); do
  panel Mysql delete_user name="$u" && echo "Removed database user $u"
done
find "$HOME/public_html" -mindepth 1 -maxdepth 1 ! -name .well-known ! -name cgi-bin -exec rm -rf {} +
echo "Emptied public_html"
for it in $items; do rm -rf "${HOME:?}/$it"; echo "Removed $it"; done
echo "Clean. Backup: $bk ($(du -sh "$bk" | cut -f1))"
