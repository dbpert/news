# Worldframe — Features

## Public site (reader)

- **Home** — Featured and breaking stories, category navigation, and ad slots (`header_banner`, `home_rail`).
- **Categories** — Nav categories (World, Politics, Business, Technology, Climate, Culture, Opinion, Video) with ordered listings.
- **Article** — Headline, dek, HTML body, hero image or video embed, view counts, Most read (2 stories) and Related rails, mid-page and rail advertising. Public URL `/article/{slug}` is never gated. Campaign URL `/articles/{slug}` goes through `lynceus-gate/{slug}/`. Include white may be `/article/{slug}`, `/articles/{slug}/`, or `/articles/{slug}/index.html`.
- **Search** — Full-text style search over title, dek, and body (model scope).
- **Video** — Category and embed-friendly heroes for visual reports.
- **Newsletter** — Email capture with source attribution and confirmation state.

## Authentication & account

- Registration, login, password reset, email verification (Laravel auth scaffolding).
- **Dashboard** — Authenticated user landing (starter); expandable for saved articles or subscriptions.
- **Settings** — Profile, password, appearance.

## Admin & editorial (target)

- **Roles** — Admin (full control) and Editor (publish and manage content); Reader is the default public account.
- **Articles** — Draft, schedule, and publish; feature and breaking flags; SEO fields; hero media; Most read pool (search by title, add stories; more than 2 rotate with equal weight). Edit can upload a Lynceus campaign zip and unpack it into `lynceus-gate/{slug}/`.
- **Categories** — Name, slug, nav visibility, sort order.
- **Ads** — Manage creatives per slot, schedules, weights, and HTML or image payloads; track impressions, clicks, and CTR per creative.
- **Newsletter** — Subscriber list, confirmation, and unsubscribe tracking.
- **Users** — Admin-only account list: create/edit role (admin/editor/reader), optional password reset, delete (guards for self and last admin).
- **Admin actions** — Row actions use compact icon buttons (`AdminIconButton`); keep new admin actions in that style.
- **RSS** — Admin-only feed manager: enable/disable, topic checkboxes, add category inline, manual Fetch; `news:ingest-rss` every 3 hours publishes wire articles with source link/attribution. Editorial posts have no third-party source line.
- **Retention** — `news:prune-articles` prunes old wire stories (configurable days/origins) so the DB does not grow without bound.

Seed users for local development: `admin@worldframe.news` and `editor@worldframe.news` (password `password`).