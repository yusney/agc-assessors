#!/usr/bin/env bash
# Boots a production image against an empty PostgreSQL database and checks that it
# becomes healthy and serves its main pages. Everything it creates is removed.
#
# Usage: docker/smoke-test.sh <image>
set -euo pipefail

image="${1:?Usage: docker/smoke-test.sh <image>}"
postgres_image='postgres:16-alpine@sha256:f2f98726820d0342055351c6e9d36e705f5bfffb3dd53ff556325114b08afb6d'
name="agc-smoke-$$"
database_password="$(openssl rand -hex 16)"

cleanup() {
    docker rm --force --volumes "$name-app" "$name-db" >/dev/null 2>&1 || true
    docker network rm "$name" >/dev/null 2>&1 || true
}

fail() {
    echo "Smoke test failed: $1" >&2
    docker logs --tail 60 "$name-app" >&2 || true
    docker exec "$name-app" sh -c 'tail -n 20 storage/logs/laravel.log' >&2 2>/dev/null || true
    exit 1
}

trap cleanup EXIT

docker network create "$name" >/dev/null
docker run --detach --name "$name-db" --network "$name" \
    --env POSTGRES_DB=agc --env POSTGRES_USER=agc --env "POSTGRES_PASSWORD=$database_password" \
    "$postgres_image" >/dev/null

# The first server only initializes the database and does not listen on TCP.
for _ in $(seq 30); do
    docker exec "$name-db" pg_isready --host 127.0.0.1 --username agc --quiet && break
    sleep 1
done

docker run --detach --name "$name-app" --network "$name" \
    --publish 127.0.0.1::8080 \
    --health-interval 3s \
    --env APP_ENV=production --env APP_DEBUG=false --env APP_URL=http://localhost \
    --env APP_LOCALE=ca --env APP_FALLBACK_LOCALE=ca \
    --env "APP_KEY=base64:$(openssl rand -base64 32)" \
    --env DB_CONNECTION=pgsql --env "DB_HOST=$name-db" --env DB_PORT=5432 \
    --env DB_DATABASE=agc --env DB_USERNAME=agc --env "DB_PASSWORD=$database_password" \
    --env CACHE_STORE=file --env SESSION_DRIVER=file --env QUEUE_CONNECTION=sync --env MAIL_MAILER=log \
    "$image" >/dev/null

base_url="http://$(docker port "$name-app" 8080/tcp | head -n 1)" || fail 'the container stopped'

for _ in $(seq 30); do
    curl --silent --fail --output /dev/null "$base_url/up" && break
    sleep 1
done

docker exec "$name-app" php artisan migrate --force >/dev/null || fail 'migrations did not run'

health=starting
for _ in $(seq 40); do
    health="$(docker inspect --format '{{.State.Health.Status}}' "$name-app")"
    [[ "$health" == healthy ]] && break
    sleep 1
done
[[ "$health" == healthy ]] || fail "the container is $health"

opcache="$(docker exec "$name-app" php -r 'echo ini_get("opcache.enable");')" || true
[[ "$opcache" == 1 ]] || fail 'OPcache is disabled'

# /search runs the PostgreSQL full-text query.
for path in / /serveis /oficines /actualitat /contacte /search?q=fiscal /admin/login /sitemap.xml; do
    status="$(curl --silent --output /dev/null --write-out '%{http_code}' --header 'Accept-Language: ca' "$base_url$path")" || true
    [[ "$status" == 200 ]] || fail "$path returned $status"
    echo "200 $path"
done

asset="$(curl --silent --header 'Accept-Language: ca' "$base_url/" | grep --only-matching --extended-regexp '/build/assets/[^"]+\.css' | head -n 1)"
[[ -n "$asset" ]] || fail 'the homepage does not reference its stylesheet'
curl --silent --fail --output /dev/null "$base_url$asset" || fail "$asset is not served"

echo "Smoke test passed: $image"
