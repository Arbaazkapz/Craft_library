#!/usr/bin/env bash
# The title column that 0.3.1 adds to the progress list is ignored when versions are compared.
# Run on an isolated loopback PostgreSQL cluster only. Needs CREATEDB.
set -euo pipefail
: "${OLD_BACKEND:?Set OLD_BACKEND to the prepared previous backend directory}"
cd "$(dirname "$0")/../backend"
export PGHOST=127.0.0.1 DB_HOST=127.0.0.1 DB_CONNECTION=pgsql
export DB_DATABASE="craft_drill_${RANDOM}_$$"
export APP_ENV=local APP_DEBUG=false PUBLIC_PUBLISHING=false PLAY_ENABLED=false META_EMBEDS=false ADS_ENABLED=false
export APP_KEY="base64:$(openssl rand -base64 32)"
export DB_USERNAME="${PGUSER:-$(whoami)}" DB_PORT="${PGPORT:-5432}"
export DB_PASSWORD="${PGPASSWORD:-}"
unset DB_URL
createdb "$DB_DATABASE"
(cd "$OLD_BACKEND" && php artisan migrate --seed >/dev/null)
psql -X -v ON_ERROR_STOP=1 "$DB_DATABASE" <<'SQL'
INSERT INTO users (name,email,password) VALUES ('Fixture','dummy@example.invalid','disabled');
INSERT INTO library (user_id,version_id,saved,downloaded,cursor,done,counters,serial) VALUES (1,1,true,false,0,'[0]','{}',7);
INSERT INTO guides(version_id,path,sku,digest) VALUES(1,'synthetic','fixture','test');
INSERT INTO purchases(user_id,guide_id,state,digest,token) VALUES (1,1,'pending','synthetic','not-a-receipt');
SQL
snapshot() {
 php -r 'require "vendor/autoload.php";$a=require "bootstrap/app.php";$a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $rows=App\LibrarySync::all(1);$p=Illuminate\Support\Facades\DB::table("purchases")->get(); if($rows->count()!=1||$p->count()!=1)exit(2); $rows=$rows->map(fn($r)=>array_diff_key((array)$r,["title"=>1])); echo hash("sha256",json_encode([$rows,$p]));'
}
before=$(cd "$OLD_BACKEND";snapshot)
php artisan migrate
test "$(snapshot)" = "$before"
psql -X -v ON_ERROR_STOP=1 "$DB_DATABASE" -c 'update library set serial=8;' -c "update purchases set state='revoked';"
after=$(snapshot)
test "$before" != "$after"
# Simulated failed smoke gate. Switch code only, keep the expanded schema.
test "$(cd "$OLD_BACKEND";snapshot)" = "$after"
echo "Both versions read matching purchase and progress rows before and after writes: $after"
dump=$(mktemp)
trap 'rm -f "$dump"' EXIT
pg_dump -Fc "$DB_DATABASE" >"$dump"
export DB_DATABASE="${DB_DATABASE}_restored"
createdb "$DB_DATABASE"
pg_restore --exit-on-error -d "$DB_DATABASE" "$dump"
test "$(snapshot)" = "$after"
echo "Restored rows match. Disposable databases retained on test cluster."
