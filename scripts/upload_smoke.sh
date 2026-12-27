#!/usr/bin/env bash
# Run only from a fresh local checkout with Composer dependencies installed.
set -euo pipefail
cd "$(dirname "$0")/../backend"
[[ ! -f bootstrap/cache/config.php ]]
temp=$(mktemp -d)
trap 'if [[ -n "${server:-}" ]];then kill "$server" 2>/dev/null || true;fi;rm -rf "$temp"' EXIT
export APP_ENV=local APP_DEBUG=false APP_URL=http://127.0.0.1:8194
export APP_KEY="base64:$(openssl rand -base64 32)" DB_CONNECTION=sqlite DB_DATABASE="$temp/db" DB_URL=
export FILESYSTEM_DISK=local SESSION_DRIVER=database CACHE_STORE=database QUEUE_CONNECTION=database
export PUBLIC_PUBLISHING=false PLAY_ENABLED=false META_EMBEDS=false ADS_ENABLED=false
export LARAVEL_STORAGE_PATH="$temp/storage"
mkdir -p "$temp/storage/"{logs,app/private,framework/{views,sessions,cache/data}}
touch "$temp/db"
php artisan migrate >/dev/null
export DRILL_PASSWORD="$(openssl rand -hex 20)"
php -r 'require "vendor/autoload.php";$a=require "bootstrap/app.php";$a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();if(storage_path()!==getenv("LARAVEL_STORAGE_PATH"))exit(2); $u=new App\Models\User(["name"=>"Synthetic","email"=>"local@example.invalid","password"=>getenv("DRILL_PASSWORD")]);$u->role="owner";$u->save();'
php -d upload_max_filesize=200M -d post_max_size=210M -S 127.0.0.1:8194 -t public public/index.php >"$temp/log" 2>&1 &
server=$!
sleep 1
kill -0 "$server"
request(){ curl --noproxy '*' -fsS -c "$temp/cookies" -b "$temp/cookies" "$APP_URL$1" "${@:2}"; }
csrf(){ request "$1" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | sed -n '1p'; }
request /login -d "_token=$(csrf /)&email=local@example.invalid&password=$DRILL_PASSWORD" >/dev/null
token=$(csrf /studio)
test -n "$token"
request /studio/creator -d "_token=$token&name=Fixture&credit=Test" >/dev/null
ffmpeg -v error -f lavfi -i color=size=64x64:duration=0.3 -c:v libx264 "$temp/clip.mp4"
# Pad with a valid MP4 free box for transport testing without long encoding.
python - "$temp/clip.mp4" <<'PY'
import sys,os
with open(sys.argv[1],'ab') as f:
    n=32*1024*1024-f.tell()
    f.write(n.to_bytes(4,'big')+b'free')
    f.truncate(32*1024*1024)
PY
request /studio/media -F "_token=$token" -F file=@"$temp/clip.mp4" -F creator_id=1 -F scope=internal -F consent=1 -F evidence=fixture -F alt=Test >/dev/null
php artisan queue:work --queue=media --once --tries=1
python - "$temp" <<'PY'
import sqlite3,sys,pathlib
root=pathlib.Path(sys.argv[1])
rows=sqlite3.connect(root/'db').execute('select status,path,poster from media').fetchall()
assert len(rows)==1 and rows[0][0]=='ready',rows
assert all((root/'storage/app/private'/p).stat().st_size for p in rows[0][1:])
assert not list((root/'storage/app/private/quarantine').glob('*'))
print('32 MiB multipart, media worker, MP4, poster and quarantine cleanup passed')
PY
