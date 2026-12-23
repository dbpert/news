# Worldframe — Architecture

Worldframe is a Tier-1 English world-news product built on Laravel 12 with a React front end delivered through Inertia.js.

Brand assets live in `public/assets/brand/` (masthead PNGs + `worldframe-mark.svg`). Public/admin chrome uses `WorldframeLogo`; accent orange is `#F15A24`.

## Stack

| Layer | Technology |
| --- | --- |
| Runtime | PHP 8.2+, Laravel 12 |
| UI | React, TypeScript, Inertia.js v2, Tailwind CSS |
| Routing | Laravel routes → Inertia page components (`resources/js/pages`) |
| Auth | Laravel Breeze-style session auth with role-based access (`UserRole`) |
| Assets | Vite; public disk for article hero media |

## Application modules

- **Editorial** — `Category`, `Article`, `ArticleMedia`; publication workflow via `ArticleStatus` (draft, scheduled, published); scopes such as `published()` and `search()`. Article pages pick 2 Most read stories via `App\Support\MostReadSelector` from the editor pool on `article_most_reads`, with equal-weight rotation when the pool is larger than 2.
- **Accounts** — `User` with roles `admin`, `editor`, and `reader`; editors and admins can access the admin surface when implemented.
- **Monetization** — `AdCreative` tied to slot keys in `App\Support\AdSlots`; active creatives selected by slot, schedule, and weight.
- **Audience** — `NewsletterSubscriber` with confirmation and unsubscribe timestamps.
- **Wire / RSS** — `RssFeed` + category pivot; `App\Services\RssFeedIngestor` and `news:ingest-rss` (scheduled every 3 hours in `routes/console.php`).
- **Retention** — `news:prune-articles` (daily) removes old articles per `config/news.php` / `NEWS_ARTICLE_RETENTION_*` (default: RSS older than 30 days). Local hero/gallery files are deleted with the row.

## Data flow (public read path)

1. HTTP request hits a Laravel controller (or closure).
2. Controller loads published articles, categories, and ad creatives for the relevant slots.
3. Inertia shares props with a React page; the client hydrates without a separate JSON API for core pages.
4. Article hero paths resolve to URLs via the `public` storage disk.

## Extension points

- Add controllers and Inertia pages for home, category, article, and admin CRUD without changing core models.
- Register middleware for `canAccessAdmin()` on admin route groups.
- Lynceus: `/articles/{slug}` → middleware `lynceus` + zip in `lynceus-gate/{slug}/`. Hard/include renders campaign white `/article/{slug}`, `/articles/{slug}/`, or `/articles/{slug}/index.html`. `/article/{slug}` stays public. Allow uses campaign redirect.
- Seed realistic content via `Database\Seeders\DatabaseSeeder` and factories under `database/factories`.