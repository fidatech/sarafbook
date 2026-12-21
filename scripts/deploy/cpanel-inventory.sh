#!/usr/bin/env bash
# Read-only: what is installed in this cPanel account and how much data each Sarafi holds.
# Prints numbers only: no names, no addresses, no passwords.
set -Euo pipefail
export PATH="$PATH:/usr/local/cpanel/bin:/usr/local/bin:/usr/bin"
APP="$HOME/sarafbook"
PHP=""
for c in /opt/cpanel/ea-php84/root/usr/bin/php /opt/alt/php84/usr/bin/php /opt/cpanel/ea-php85/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php; do [ -x "$c" ] && PHP="$c" && break; done
echo "PHP used: $($PHP -v | head -1)"
echo "PHP installed: $(ls -d /opt/cpanel/ea-php*/ /opt/alt/php*/ 2>/dev/null | xargs -n1 basename | tr '\n' ' ')"
echo "Tools: mysqldump=$(command -v mysqldump >/dev/null && echo yes || echo no) git=$(command -v git >/dev/null && echo yes || echo no) uapi=$(command -v uapi >/dev/null && echo yes || echo no)"
echo "Disk: $(df -h "$HOME" | awk 'NR==2{print $4" free of "$2}')  home used: $(du -sh "$HOME" 2>/dev/null | cut -f1)"
echo "App folder: $([ -d "$APP" ] && du -sh "$APP" | cut -f1 || echo missing)  storage: $(du -sh "$APP/storage" 2>/dev/null | cut -f1)"
echo "Home folders: $(ls -1 "$HOME" | wc -l)  docroot index: $(ls "$HOME/public_html" 2>/dev/null | head -12 | tr '\n' ' ')"
echo "Domains in cPanel: $(uapi DomainInfo list_domains 2>/dev/null | grep -cE '^\s+- ' || echo '?')  main is the app domain: $(uapi DomainInfo list_domains 2>/dev/null | grep -c 'main_domain: sarafbook' || true)"
echo "Databases in cPanel: $(uapi Mysql list_databases 2>/dev/null | grep -c 'database:' || echo '?')"
echo "Cron lines: $(crontab -l 2>/dev/null | grep -vc '^#' || echo 0)"
cd "$APP" || exit 0
echo "Code: $(git log --format='%h %ad' --date=short -1 2>/dev/null)"
"$PHP" artisan tinker --execute='
$ts = App\Models\Central\Tenant::query()->orderBy("id")->get();
echo "Sarafis: ".$ts->count()."  by status: ".json_encode($ts->countBy("status"))."\n";
foreach ($ts as $i => $t) {
    try {
        $r = app(App\Tenancy\TenantManager::class)->run($t, function () {
            $c = fn ($tb) => Illuminate\Support\Facades\Schema::hasTable($tb) ? Illuminate\Support\Facades\DB::table($tb)->count() : -1;
            return ["accounts" => $c("accounts"), "transactions" => $c("transactions"), "remittances" => $c("remittances"), "exchanges" => $c("exchanges"), "expenses" => $c("expenses"), "users" => $c("users"), "currencies" => $c("currencies"),
                "first" => substr((string) Illuminate\Support\Facades\DB::table("transactions")->min("created_at"), 0, 10), "last" => substr((string) Illuminate\Support\Facades\DB::table("transactions")->max("created_at"), 0, 10)];
        });
        echo "  #".($i + 1)." status=".$t->status." demo=".(str_contains(strtolower($t->slug), "demo") ? "yes" : "no")." created=".substr((string) $t->created_at, 0, 10)." ".json_encode($r)."\n";
    } catch (Throwable $e) { echo "  #".($i + 1)." could not be read: ".substr(get_class($e), 0, 60)."\n"; }
}
' 2>&1 | tail -60
