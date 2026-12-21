#!/bin/bash
# Install or update Atlas on a cPanel account, from the latest GitHub release (built with composer and npm).
#
#   bash cpanel-install.sh sarafbook.com
#
# First time: makes the central and staging databases, a database user, a cPanel API token (so Atlas can
# make client databases and subdomains), the .env, the control panel user and a demo client, and points
# the domain's website folder at ~/atlas/public. Every time: swaps in the new code, migrates, caches, cron.
set -euo pipefail
DOMAIN="${1:?Give the domain, e.g. sarafbook.com}"
APP_DIR="${APP_DIR:-atlas}"
REPO="${REPO:-fidatech/sarafbook}"
ADMIN_EMAIL="${ADMIN_EMAIL:-coderxboy@gmail.com}"
ADMIN_NAME="${ADMIN_NAME:-MASTAAN}"
app="$HOME/$APP_DIR"

PHP=''
for c in php /opt/cpanel/ea-php85/root/usr/bin/php /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php; do
  if "$c" -r 'exit(PHP_VERSION_ID >= 80300 && extension_loaded("bcmath") && extension_loaded("pdo_mysql") && extension_loaded("mbstring") ? 0 : 1);' 2>/dev/null; then PHP=$(command -v "$c" || echo "$c"); break; fi
done
[ -n "$PHP" ] || { echo "No PHP 8.3+ with bcmath, pdo_mysql and mbstring."; exit 1; }
echo "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

J() { "$PHP" -r "$1"; }
panel() {
  uapi --output=json "$@" | J '$r = json_decode(stream_get_contents(STDIN), true)["result"] ?? []; if ((int) ($r["status"] ?? 0) !== 1) { fwrite(STDERR, implode(" ", (array) ($r["errors"] ?? ["no answer"]))."\n"); exit(1); } echo is_array($r["data"] ?? null) ? ($r["data"]["token"] ?? "") : "";'
}

docroot=$(uapi --output=json DomainInfo single_domain_data domain="$DOMAIN" | J '$j = json_decode(stream_get_contents(STDIN), true); echo $j["result"]["data"]["documentroot"] ?? "";')
[ -n "$docroot" ] || { echo "$DOMAIN is not on this cPanel account."; exit 1; }

# 1. the release
url=$(curl -fsSL "https://api.github.com/repos/$REPO/releases/latest" | J '$r = json_decode(stream_get_contents(STDIN), true); foreach ($r["assets"] ?? [] as $a) { if ($a["name"] === "atlas.tgz") { echo $a["browser_download_url"]; } }')
[ -n "$url" ] || { echo "No release with atlas.tgz found in $REPO."; exit 1; }
echo "Release: $url"
curl -fsSL "$url" -o "$HOME/atlas-release.tgz"
new="$app.new"; old="$app.old"
rm -rf "$new" "$old"; mkdir -p "$new"
tar xzf "$HOME/atlas-release.tgz" -C "$new"; rm -f "$HOME/atlas-release.tgz"
if [ -d "$app" ]; then
  if [ -f "$app/.env" ] && [ -d "$app/vendor" ]; then (cd "$app" && "$PHP" artisan down --retry=30) || true; fi
  for keep in .env storage public/storage public/.well-known public/.user.ini; do
    if [ -e "$app/$keep" ] || [ -L "$app/$keep" ]; then rm -rf "${new:?}/$keep"; mv "$app/$keep" "$new/$keep"; fi
  done
  mv "$app" "$old"
fi
mv "$new" "$app"; rm -rf "$old"
echo "Code in place: $app ($(cat "$app/RELEASE" 2>/dev/null))"
cd "$app"

# 2. first time: databases, user, API token, .env
if [ ! -f .env ]; then
  me=$(whoami); user="${me}_atlas"; pw=$(J 'echo "At".bin2hex(random_bytes(14))."x7";')
  panel Mysql create_user name="$user" password="$pw" 2>/dev/null || panel Mysql set_password user="$user" password="$pw"
  for db in "${me}_atlas" "${me}_staging"; do
    panel Mysql create_database name="$db" 2>/tmp/atlas-p.err || grep -qi exist /tmp/atlas-p.err || { cat /tmp/atlas-p.err; exit 1; }
    panel Mysql set_privileges_on_database user="$user" database="$db" privileges='ALL PRIVILEGES'
  done
  rm -f /tmp/atlas-p.err
  panel Tokens revoke name=atlas >/dev/null 2>&1 || true
  token=$(panel Tokens create_full_access name=atlas)
  [ -n "$token" ] || { echo "cPanel gave no API token."; exit 1; }
  umask 077
  sed -e "s|^DB_DATABASE=.*|DB_DATABASE=${me}_atlas|" -e "s|^DB_USERNAME=.*|DB_USERNAME=$user|" -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$pw|" \
      -e "s|^TENANT_DB_PREFIX=.*|TENANT_DB_PREFIX=${me}_c_|" -e "s|^LEGACY_STAGING_DB=.*|LEGACY_STAGING_DB=${me}_staging|" \
      -e "s|^CPANEL_USER=.*|CPANEL_USER=$me|" -e "s|^CPANEL_TOKEN=.*|CPANEL_TOKEN=$token|" -e "s|^CPANEL_DOCROOT=.*|CPANEL_DOCROOT=$APP_DIR/public|" \
      -e "s|sarafbook.com|$DOMAIN|g" .env.production.example > .env
  umask 022
  echo "Made databases ${me}_atlas and ${me}_staging, user $user, API token and .env"
fi
[ -f public/.user.ini ] || printf 'upload_max_filesize = 256M\npost_max_size = 260M\nmax_execution_time = 600\nmax_input_time = 600\nmemory_limit = 1024M\n' > public/.user.ini

# 3. the website folder of the domain shows Atlas's public folder
if [ "$(readlink -f "$docroot")" != "$(readlink -f "$app/public")" ]; then
  if [ -d "$docroot" ] && [ ! -L "$docroot" ] && [ -n "$(ls -A "$docroot" | grep -vxE '\.well-known|cgi-bin|\.htaccess|\.user\.ini|php\.ini')" ]; then
    echo "$docroot still holds a website. Clean it first."; exit 1
  fi
  case "$docroot" in "$HOME"/?*) ;; *) echo "Unexpected folder $docroot"; exit 1 ;; esac
  if [ -d "$docroot/.well-known" ] && [ ! -e "$app/public/.well-known" ]; then cp -a "$docroot/.well-known" "$app/public/"; fi
  rm -rf "$docroot"; ln -s "$app/public" "$docroot"
  echo "$docroot now shows $app/public"
fi
case "$PHP" in /opt/cpanel/ea-php*)
  v=$(echo "$PHP" | sed 's|/opt/cpanel/\(ea-php[0-9]*\)/.*|\1|')
  panel LangPHP php_set_vhost_versions version="$v" vhost="$DOMAIN" >/dev/null 2>&1 || echo "Set PHP $v for $DOMAIN in MultiPHP Manager."
;; esac

# 4. migrate, first users, caches, cron
mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R u+rwX storage bootstrap/cache
"$PHP" artisan config:clear
if grep -q '^APP_KEY=$' .env; then "$PHP" artisan key:generate --force; fi
"$PHP" artisan migrate --force
"$PHP" artisan tenants:migrate
login="$HOME/atlas-admin-login.txt"
if [ ! -f "$login" ]; then
  pw=$(J 'echo substr(str_replace(["+","/","="], "", base64_encode(random_bytes(18))), 0, 16);')
  "$PHP" artisan atlas:admin "$ADMIN_EMAIL" --name="$ADMIN_NAME" --password="$pw"
  "$PHP" artisan atlas:client demo "Demo Sarafi" --domain="demo.$DOMAIN" --owner-name="$ADMIN_NAME" --owner-email="$ADMIN_EMAIL" --owner-password="$pw" --trial=3650
  umask 077
  printf 'Atlas (SarafBook)\nControl panel: https://%s/admin\nDemo client:   https://demo.%s\nEmail:    %s\nPassword: %s\n' "$DOMAIN" "$DOMAIN" "$ADMIN_EMAIL" "$pw" > "$login"
  umask 022
  echo "Control panel user and demo client made; the login is in ~/atlas-admin-login.txt"
fi
[ -e public/storage ] || "$PHP" artisan storage:link || true
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan view:cache
line="* * * * * cd $app && $PHP artisan schedule:run >> /dev/null 2>&1"
{ crontab -l 2>/dev/null | grep -vF "cd $app && " || true; echo "$line"; } | crontab -
echo "Cron: scheduler every minute (reminders and the import worker)"
uapi --output=json SSL start_autossl_check >/dev/null 2>&1 || true
"$PHP" artisan up
echo "Done: $("$PHP" artisan --version), release $(cat RELEASE 2>/dev/null)"
for u in "https://$DOMAIN/admin/login" "https://demo.$DOMAIN/login"; do
  echo "$u → $(curl -s -o /dev/null -w '%{http_code}' -L --max-time 25 "$u")"
done
