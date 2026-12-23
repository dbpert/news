# Worldframe — Production deploy (MySQL)

Short checklist for a first production / staging host with MySQL.

## 1. Server basics

- PHP 8.2+ with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `gd` or `imagick`
- Composer 2, **Node.js 22 LTS** (or 26) + npm — do **not** use distro `apt install nodejs` alone; use [NodeSource](https://github.com/nodesource/distributions) `setup_22.x`
- MySQL 8.x
- Web server: Apache/Nginx → `public/` as document root
- Cron — see **§3 Cron** below (one `schedule:run` line drives RSS ingest + retention)

## 2. Environment

Copy `.env.example` → `.env`, then set at least:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
APP_KEY=   # php artisan key:generate

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=worldframe
DB_USERNAME=worldframe
DB_PASSWORD=***

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

NEWS_ARTICLE_RETENTION_DAYS=30
NEWS_ARTICLE_RETENTION_ORIGINS=rss
```

Generate key, migrate, seed (optional), link storage, optimize:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force   # demo users/categories/feeds; no faker needed (safe with --no-dev)
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ensure `storage/`, `bootstrap/cache/`, `lynceus-gate/`, and `public/assets/js/` are writable by the PHP user.

## Lynceus zip-gate (`/articles/{slug}`)

One campaign per article. Unpack that zip into `lynceus-gate/{slug}/` (sibling of `public/`, not inside it). Keep `render_white.php` in the `lynceus-gate/` root. Admin → Edit article can upload the zip and unpack it under that article slug.

Campaign: Front Controller, target **Redirect** (302 as today), white `/article/{slug}`, `/articles/{slug}/`, `/articles/{slug}/index.html` or a full article URL (stored as path), white render **include**.

```bash
php artisan news:lynceus-publish-assets
```

`public/index.php` routes `/articles/{slug}` into `lynceus-gate/{slug}/`. `/article/{slug}` stays public and is never gated.

Nginx / Apache vhost, query string, and checks: [`docs/NGINX.md`](./NGINX.md).

## 3. Cron — RSS ingest + article retention

Laravel registers both jobs in `routes/console.php`. You only need **one** system crontab entry that runs the scheduler every minute; Laravel decides *when* each command actually fires.

| Job | Artisan | When (app timezone) | Purpose |
| --- | --- | --- | --- |
| RSS ingest | `news:ingest-rss` | every **3 hours** | Fetch enabled feeds, create new wire articles |
| Retention | `news:prune-articles` | daily **03:15** | Delete old articles (default: RSS older than N days) |

Retention is skipped when `NEWS_ARTICLE_RETENTION_DAYS=0`.

Timezone follows `APP_TIMEZONE` in `.env` (default `UTC`). Set e.g. `APP_TIMEZONE=America/New_York` if 03:15 should be local wall clock.

### 3.1 Install the scheduler (required)

As the user that owns the app (or root, if that matches your panel):

```bash
crontab -e
```

Add **one** line (adjust paths to the real checkout and PHP binary):

```cron
* * * * * cd /var/www/ex_worldframe_news/data/www/worldframe.news && /opt/php85/bin/php artisan schedule:run >> /dev/null 2>&1
```

Notes:

- Replace `/opt/php85/bin/php` with `which php` / your panel PHP CLI if different (`PHP_BIN` from `deploy.sh`).
- `cd` must be the Laravel root (where `artisan` lives), not `public/`.
- Do **not** also cron `news:ingest-rss` / `news:prune-articles` separately unless you intentionally bypass the scheduler — you would double-run jobs.

Log to a file instead of `/dev/null` while debugging:

```cron
* * * * * cd /var/www/ex_worldframe_news/data/www/worldframe.news && /opt/php85/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

### 3.2 Verify

```bash
cd /var/www/ex_worldframe_news/data/www/worldframe.news

# What Laravel thinks is due
php artisan schedule:list

# Manual RSS pull (all enabled feeds)
php artisan news:ingest-rss

# One feed only
php artisan news:ingest-rss --feed=1

# Retention dry-run / real run
php artisan news:prune-articles --dry-run
php artisan news:prune-articles
php artisan news:prune-articles --days=14 --origins=rss
```

After waiting a minute with crontab installed, `schedule:list` / logs should show runs; new stories appear when feeds are **enabled** in Admin → RSS.

### 3.3 Retention policy (env)

```env
NEWS_ARTICLE_RETENTION_DAYS=30
NEWS_ARTICLE_RETENTION_ORIGINS=rss
```

| Value | Effect |
| --- | --- |
| `ORIGINS=rss` | Only wire/RSS articles pruned (default; keeps editorial) |
| `ORIGINS=editorial` | Only house articles |
| `ORIGINS=all` | Everything older than N days |
| `DAYS=0` | Scheduled prune disabled |

Age is measured from `published_at` (fallback `created_at`). Local hero/gallery files are deleted with the row; remote RSS image URLs need no disk cleanup.

### 3.4 Optional: direct crontab (without scheduler)

Only if you cannot use `schedule:run`. Then **omit** the every-minute scheduler line and use:

```cron
0 */3 * * * cd /var/www/.../worldframe.news && /opt/php85/bin/php artisan news:ingest-rss >> storage/logs/ingest-rss.log 2>&1
15 3 * * * cd /var/www/.../worldframe.news && /opt/php85/bin/php artisan news:prune-articles >> storage/logs/prune-articles.log 2>&1
```

Prefer §3.1 — one entry, overlaps guarded by `withoutOverlapping()`.

## 4. After go-live

- Create a real admin user (change seeded passwords if you seeded)
- Point RSS feeds at production Admin → RSS and **enable** them (ingest skips disabled feeds)
- Confirm crontab from §3 is installed and `php artisan schedule:list` looks right
- Confirm `public/storage` symlink targets **this** app’s `storage/app/public`
- HTTPS + correct `APP_URL`
- Backups: MySQL dump + `storage/app/public` (ads / editorial uploads)
- Optional later: Redis for cache/queue, mailer, S3 for media

## 5. SQLite → MySQL note

Local SQLite and production MySQL are fine in parallel. Do not copy the SQLite file; run migrations on MySQL and re-seed or import content deliberately.

## 6. Troubleshooting

### `No application encryption key has been specified`

`.env` has empty `APP_KEY=` (or config was cached before the key existed). On the server:

```bash
cd /var/www/ex_worldframe_news/data/www/worldframe.news
grep '^APP_KEY=' .env
php artisan key:generate --force
php artisan config:cache
```

`deploy.sh` step 6 also generates a key if missing, then caches config. Never commit `.env` or reuse a local `APP_KEY` on production unless you intentionally share encrypted data.

### `Call to undefined function Database\Factories\fake()`

Production uses `composer install --no-dev` (no faker). Use the production-safe `DatabaseSeeder` (no factories), pull latest, then:

```bash
php artisan db:seed --force
```

If a previous seed partially failed, wipe and reseed only on a fresh DB: `php artisan migrate:fresh --seed --force`.

### Ad / hero images 404 (`/storage/ads/...`)

Uploads live in `storage/app/public/`; Apache/Nginx must serve them as **static files** via `public/storage` → that folder.

If `curl -I https://worldframe.news/storage/ads/….jpg` returns **404 with `X-Powered-By: PHP`**, the request was rewritten to `index.php` — Apache did **not** follow the symlink (common on ISPmanager when the link is owned by `root` and `Options SymLinksIfOwnerMatch` is on).

```bash
cd /var/www/ex_worldframe_news/data/www/worldframe.news

# 1) Site file owner (panel user — NOT root)
ls -la public/index.php
SITE_USER=$(stat -c '%U' public/index.php)
SITE_GROUP=$(stat -c '%G' public/index.php)

# 2) Recreate link as that owner (use panel PHP if needed)
rm -f public/storage
/opt/php85/bin/php artisan storage:link
chown -h "${SITE_USER}:${SITE_GROUP}" public/storage
chown -R "${SITE_USER}:${SITE_GROUP}" storage/app/public
chmod -R ug+rwX storage/app/public

# 3) Confirm the web user can read through the link
sudo -u "${SITE_USER}" test -r public/storage/ads/gOtfVX1JK4f74EexK5EVUCijK6MzzLnW7RLqKjCx.jpg && echo READ_OK
namei -l public/storage/ads/gOtfVX1JK4f74EexK5EVUCijK6MzzLnW7RLqKjCx.jpg

# 4) Retest (expect image/jpeg, NOT x-powered-by PHP)
curl -sI "https://worldframe.news/storage/ads/gOtfVX1JK4f74EexK5EVUCijK6MzzLnW7RLqKjCx.jpg" | head -10
```

If it still 404s via PHP: in the site vhost / `Directory` for `public`, enable `Options FollowSymLinks` (or turn off `SymLinksIfOwnerMatch`), then reload Apache.

`deploy.sh` step 7 recreates `storage:link` — after deploy as root, re-run the `chown -h` lines above.