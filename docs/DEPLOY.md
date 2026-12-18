# Worldframe — Production deploy (MySQL)

Short checklist for a first production / staging host with MySQL.

## 1. Server basics

- PHP 8.2+ with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `gd` or `imagick`
- Composer 2, Node 20+ (build assets on CI or on the server once)
- MySQL 8.x
- Web server: Apache/Nginx → `public/` as document root
- Cron user runs Laravel scheduler every minute:

```cron
* * * * * cd /path/to/news.loc && php artisan schedule:run >> /dev/null 2>&1
```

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
php artisan db:seed --force   # only if you want demo users/categories
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ensure `storage/` and `bootstrap/cache/` are writable by the PHP user.

## 3. Scheduled jobs already registered

| Job | When |
| --- | --- |
| `news:ingest-rss` | every 3 hours |
| `news:prune-articles` | daily 03:15 (if retention days > 0) |

Manual prune:

```bash
php artisan news:prune-articles --dry-run
php artisan news:prune-articles --days=14 --origins=rss
```

Default policy: delete **RSS** articles older than **N** days; **editorial** posts are kept unless `--origins=all` or `NEWS_ARTICLE_RETENTION_ORIGINS=all`.

## 4. After go-live

- Create a real admin user (change seeded passwords if you seeded)
- Point RSS feeds at production Admin → RSS and enable them
- Confirm `public/storage` symlink targets **this** app’s `storage/app/public`
- HTTPS + correct `APP_URL`
- Backups: MySQL dump + `storage/app/public` (ads / editorial uploads)
- Optional later: Redis for cache/queue, mailer, S3 for media

## 5. SQLite → MySQL note

Local SQLite and production MySQL are fine in parallel. Do not copy the SQLite file; run migrations on MySQL and re-seed or import content deliberately.