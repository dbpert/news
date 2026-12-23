# Worldframe

**Worldframe** is an English-language world news publication aimed at Tier-1 editorial quality: fast, clear reporting on geopolitics, markets, climate, technology, and culture for a global audience.

## Positioning

- **Voice** — Authoritative, neutral, and concise; explain why a story matters without sensationalism.
- **Geography** — Truly international; no single country dominates the front page.
- **Formats** — Text-led analysis, breaking updates, opinion with transparent bylines, and video explainers.
- **Trust** — Visible categories, accurate timestamps, SEO metadata, and separation of news vs. opinion.

## Primary audiences

1. **General readers** — Professionals and students who want a single trusted world-news frame each day.
2. **Editors & admins** — Staff who draft, schedule, feature, and publish stories and manage house ads.
3. **Partners** — Advertisers buying named inventory slots on high-attention surfaces.

## Core product loops

- **Discover** — Homepage and nav categories surface featured, breaking, and latest published articles.
- **Read** — Article pages with dek, rich body HTML, optional hero media, related category context, and mid-page ads.
- **Subscribe** — Newsletter signup with confirmed opt-in; unsubscribes respected via `unsubscribed_at`.
- **Operate** — Role-gated admin (admin/editor) for content and ad flights (roadmap aligned with models and seed data).

## Editorial categories

World, Politics, Business, Technology, Climate, Culture, Opinion, Video — all appear in primary navigation when `is_nav` is true, ordered by `sort_order`.

## Local development

Run migrations and `php artisan db:seed` for nav categories, sample RSS feeds (disabled), demo ad creatives, newsletter subscribers, and users:

- Admin: `admin@worldframe.news` / `password`
- Editor: `editor@worldframe.news` / `password`

See `docs/ARCHITECTURE.md`, `docs/FEATURES.md`, `docs/CONTENT_MODEL.md`, `docs/ADS.md`, `docs/DEPLOY.md` (MySQL production checklist), and `docs/NGINX.md` (Nginx + Lynceus host) for technical detail.