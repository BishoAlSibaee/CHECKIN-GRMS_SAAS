# Putting the application on a VPS

One small VPS (2 GB of memory is enough to start) runs the application, MySQL, Redis and the queue workers.

## What the server needs

* Ubuntu LTS, nginx, PHP 8.x with PHP-FPM
* PHP extensions: `redis` (package `php-redis`), `mysql`, `curl`, `mbstring`, `xml`, `bcmath`, `zip`, `intl`
* MySQL, Redis, Supervisor, Composer, Git
* HTTPS (certbot / Let's Encrypt), a firewall (ufw: only 22, 80, 443), SSH keys only
* A place **close to the hotels** (Saudi Arabia / Syria): `php artisan firebase:latency` on the server tells what the
  calls to Firebase cost from there

## `.env` of the server

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com

TENANCY_DEFAULT_HOTEL=            # empty: a request that names no hotel is refused

QUEUE_CONNECTION=redis
CACHE_DRIVER=redis                # the Google access keys, the hotels and the room tokens are kept in the cache
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=<a long password>  # and set the same in redis.conf (requirepass), bind 127.0.0.1

FIREBASE_DATABASE_URL=...
FIREBASE_CREDENTIALS_FILE=json/<file>.json
SMS_TOKEN=...  TUYA_CLIENT_ID=...  TUYA_CLIENT_SECRET=...  AUTHENTICA_API_KEY=...   # see docs/multi-hotel.md
```

Redis must keep its queue when it restarts: in `redis.conf` set `appendonly yes`.

## Every deployment: one command from the developer machine (added 2026-12-03)

The server has no git: the code is packed on the developer machine, sent and unpacked there by `tools/deploy/deploy.sh`.

```
cp tools/deploy/deploy.env.example tools/deploy/deploy.env     # once: the host, the ssh key and the folders of the front ends
tools/deploy/deploy.sh backend      # files, composer (only when composer.lock changed), migrate, caches, php-fpm reload, queue:restart
tools/deploy/deploy.sh reception    # builds GRMS Front and replaces the static site, its assets/config.json stays
tools/deploy/deploy.sh guest        # the same for GRMS Guest Front
tools/deploy/deploy.sh admin        # the same for GRMS Admin
tools/deploy/deploy.sh all
```

Never touched on the server: `.env`, `storage/` (logs, the Firebase key, uploads), `vendor/` (only composer changes it), the `config.json` of the sites.
`queue:restart` matters: a worker keeps the code and the `.env` it started with, so after a change of the code or of the `.env` it must restart (a worker that kept
`GRMS_ENABLED=false` in memory sent nothing to the PMS until it was restarted).

The manual steps below are what the script does for the backend.

## Every deployment (by hand)

```
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan event:cache
php artisan queue:restart          # the workers finish their job, then Supervisor starts them again with the new code
```

(`php artisan tokens:prune` runs by itself every day through the scheduler.)

## The queue workers and the scheduler

* Workers: `deploy/supervisor/grms-worker.conf` (two workers, started again if they die).
* Scheduler: `deploy/cron/grms-scheduler` (one cron line).

## What goes through the queue

| Job | What it does |
|---|---|
| `SendGuestSms` | the SMS with the password, with the SMS account of the hotel (stored encrypted in the queue) |
| `SendGuestOtp` | the same password as a one time code on WhatsApp (stored encrypted) |
| `RoomMessage`, `RoomCheckin` | the pushes to the tablet of the room when a guest is reserved / checks in |
| `NotifyServiceUsers` → `SendPush` | the pushes to the staff about the orders of a room, one job for each phone |

The request that makes a reservation does not wait for them: the guest of the reception gets the answer after the
database and one call to Firebase. A job that fails because an outside service is down or busy is tried again
after 10 s, 1 min and 5 min. A job that still fails (or that can never work) is kept in the table `failed_jobs`.
A job is only made when the database transaction of the request is committed, a reservation that is rolled back
sends nothing. The answer of the API shows `{"queued": true}` where the result of the SMS or the code used to be.

Not in the queue on purpose: the commands to the devices of a room (`poweron`, `poweroff`, `bycard`...), the app
waits to know whether the order reached the device.

## Looking after it

```
sudo supervisorctl status                     # are the workers running
php artisan queue:failed                      # the jobs that gave up, with the error
php artisan queue:retry all                   # try them again (after the outside service is back)
php artisan queue:flush                       # forget them
redis-cli -a <password> llen queues:default   # how many jobs wait (it should be near 0)
tail -f storage/logs/worker.log storage/logs/laravel.log
```

Look at `failed_jobs` every day at the beginning: a job that fails for good means a guest did not get a password or
a tablet did not get a message. If the number of waiting jobs grows, raise `numprocs` in the Supervisor file.
After the server is installed: `php artisan firebase:check` (the database is closed, the server can use it).

## Later

Laravel Horizon (a page that shows the queue, the jobs per minute and the failures) can be added on the server
with `composer require laravel/horizon`; it needs the PHP extensions `pcntl` and `posix`, which exist on Linux.
