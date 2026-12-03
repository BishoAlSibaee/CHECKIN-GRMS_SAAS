#!/usr/bin/env bash
# One command to put the new code on the server (no git on the server: the code is packed here, sent and unpacked there).
#
#   tools/deploy/deploy.sh backend        # Laravel: files, composer (only when composer.lock changed), migrate, caches, restart of the workers
#   tools/deploy/deploy.sh reception      # builds GRMS Front and replaces the static site (its assets/config.json stays)
#   tools/deploy/deploy.sh guest          # the same for GRMS Guest Front
#   tools/deploy/deploy.sh admin          # the same for GRMS Admin
#   tools/deploy/deploy.sh all
#
# What is never touched on the server: .env, storage/ (logs, keys, uploads), vendor/ (changed only by composer), the config.json of the sites.
# The settings of the machine are in tools/deploy/deploy.env (copy deploy.env.example; it is not kept in git).
set -euo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CONF="${DEPLOY_ENV:-$HERE/deploy.env}"
[ -f "$CONF" ] && . "$CONF"

: "${DEPLOY_HOST:?set DEPLOY_HOST in $CONF}"
: "${DEPLOY_USER:=ubuntu}"
: "${DEPLOY_KEY:?set DEPLOY_KEY (the ssh key) in $CONF}"
: "${REMOTE_ROOT:=/var/www/grms}"
: "${BACKEND_DIR:=$(cd "$HERE/../.." && pwd)}"
: "${RECEPTION_DIR:?set RECEPTION_DIR (GRMS Front) in $CONF}"
: "${GUEST_DIR:?set GUEST_DIR (GRMS Guest Front) in $CONF}"
: "${ADMIN_DIR:?set ADMIN_DIR (GRMS Admin) in $CONF}"
TMP="${TMPDIR:-/tmp}/grms-deploy-$$"
mkdir -p "$TMP"
trap 'rm -rf "$TMP"' EXIT

SSH=(ssh -i "$DEPLOY_KEY" -o BatchMode=yes "$DEPLOY_USER@$DEPLOY_HOST")
SCP=(scp -i "$DEPLOY_KEY" -o BatchMode=yes)

say() { printf '\n== %s\n' "$*"; }

deploy_backend() {
  say "backend: packing $BACKEND_DIR"
  tar --force-local -czf "$TMP/server.tgz" -C "$BACKEND_DIR" \
    --exclude='./.env' --exclude='./vendor' --exclude='./node_modules' --exclude='./storage' --exclude='./bootstrap/cache' \
    --exclude='./tools/staging/www' --exclude='./tools/staging/apk' --exclude='./tools/staging/logs' --exclude='./tools/staging/e2e/node_modules' \
    --exclude='./tools/staging/e2e/shots' --exclude='./tools/staging/secrets.txt' --exclude='./tools/staging/guest_login.txt' \
    --exclude='*.log' --exclude='.phpunit.result.cache' --exclude='./.git' .
  local lock; lock="$(sha256sum "$BACKEND_DIR/composer.lock" | cut -d' ' -f1)"
  "${SCP[@]}" "$TMP/server.tgz" "$DEPLOY_USER@$DEPLOY_HOST:/tmp/grms-server.tgz"
  "${SSH[@]}" "set -e
    cd $REMOTE_ROOT/server
    tar xzf /tmp/grms-server.tgz && rm /tmp/grms-server.tgz
    if [ \"\$(cat storage/.composer-lock 2>/dev/null)\" != '$lock' ]; then
      echo 'composer.lock changed: composer install'
      composer install --no-dev --optimize-autoloader --no-interaction
      echo '$lock' > storage/.composer-lock
    fi
    php artisan migrate --force
    php artisan config:cache && php artisan route:cache && php artisan event:cache
    sudo systemctl reload php8.3-fpm
    sudo -u www-data php artisan queue:restart
    sudo supervisorctl status | tail -3"
}

# a static site: build it, send it, replace it and put back the config.json of the server
deploy_site() {
  local name="$1" dir="$2" out="$3" cfg="$4" remote="$5"
  say "$name: building $dir"
  (cd "$dir" && npx ng build --configuration production)
  tar --force-local -czf "$TMP/$name.tgz" -C "$dir/dist/$out" .
  "${SCP[@]}" "$TMP/$name.tgz" "$DEPLOY_USER@$DEPLOY_HOST:/tmp/grms-$name.tgz"
  "${SSH[@]}" "set -e
    cp $REMOTE_ROOT/$remote/$cfg /tmp/grms-$name.cfg
    find $REMOTE_ROOT/$remote -mindepth 1 -delete
    tar xzf /tmp/grms-$name.tgz -C $REMOTE_ROOT/$remote
    mkdir -p \$(dirname $REMOTE_ROOT/$remote/$cfg)
    cp /tmp/grms-$name.cfg $REMOTE_ROOT/$remote/$cfg
    rm /tmp/grms-$name.tgz /tmp/grms-$name.cfg
    echo '$name published:' \$(ls $REMOTE_ROOT/$remote | grep -c '^main')"
}

what="${1:-}"
case "$what" in
  backend)   deploy_backend ;;
  reception) deploy_site reception "$RECEPTION_DIR" checkin-samples assets/config.json reception ;;
  guest)     deploy_site guest "$GUEST_DIR" checkin-guest/browser assets/config.json guest ;;
  admin)     deploy_site admin "$ADMIN_DIR" grms-admin/browser config.json admin ;;
  all)       deploy_backend; deploy_site reception "$RECEPTION_DIR" checkin-samples assets/config.json reception
             deploy_site guest "$GUEST_DIR" checkin-guest/browser assets/config.json guest
             deploy_site admin "$ADMIN_DIR" grms-admin/browser config.json admin ;;
  *) echo "usage: $0 backend|reception|guest|admin|all"; exit 2 ;;
esac
say "done: $what"
