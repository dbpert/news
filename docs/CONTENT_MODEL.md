# Worldframe — Content model

## Category

| Field | Type | Notes |
| --- | --- | --- |
| `name` | string | Display label (e.g. World, Politics) |
| `slug` | string | Unique URL segment (`Str::slug`) |
| `description` | text | Optional section blurb |
| `sort_order` | integer | Nav and listing order |
| `is_nav` | boolean | Show in primary navigation |

**Relations:** `hasMany` Article.

## Article

| Field | Type | Notes |
| --- | --- | --- |
| `category_id` | FK | Required category |
| `author_id` | FK | User (typically editor) |
| `title` | string | Headline |
| `slug` | string | Unique per site |
| `dek` | string | Standfirst / subhead (max 500) |
| `body` | longText | HTML fragments (e.g. `<p>` paragraphs) |
| `status` | `ArticleStatus` | `draft`, `scheduled`, `published` |
| `published_at` | datetime | Public `published()` scope: `published` and (`published_at` null or `<= now()`). Admin stores the editor’s local `datetime-local` using `published_timezone`. Empty date + Published → `now()`. |
| `is_featured` | boolean | Homepage / hero promotion |
| `is_breaking` | boolean | Breaking ribbon / urgency |
| `hero_image_path` | string | Storage path on `public` disk |
| `hero_video_path` | string | Optional self-hosted video |
| `hero_video_embed_url` | string | Optional third-party embed |
| `seo_title` | string | Override for `<title>` |
| `seo_description` | string | Meta description |
| `views_count` | integer | Aggregated reads |
| `origin` | `editorial` \| `rss` | Editorial = Worldframe rights; rss = wire/feed |
| `source_url` | string | Canonical original URL (unique, wire only) |
| `source_name` | string | Feed / outlet label |
| `external_id` | string | Feed item guid |
| `rss_feed_id` | FK | Source feed (nullable) |
| `hero_image_url` | string | Remote image URL (RSS; not downloaded) |
| `title_dedupe_key` | string | Normalized title for same-day soft dedupe |

**Relations:** `belongsTo` Category, User (author), RssFeed; `hasMany` ArticleMedia; `belongsToMany` Article as `mostReadArticles` via `article_most_reads` (`article_id`, `most_read_article_id`).

**Most read rail:** article pages show 2 stories above Related. Editors pick the pool on Edit article. If the pool has more than 2 published stories, two are chosen with equal weight. An empty or short pool is filled from site-wide `views_count`.

**Visibility:** `scopePublished()` and `isPubliclyVisible()` require status published, and `published_at` null or `published_at <= now()`.

**Wire vs editorial:** RSS ingest sets `origin=rss` and attribution fields; admin create/update always forces `origin=editorial` and clears source fields.

## RssFeed

| Field | Type | Notes |
| --- | --- | --- |
| `name` | string | Outlet label |
| `url` | string | RSS/Atom URL |
| `is_enabled` | boolean | Included in scheduled ingest |
| `default_category_id` | FK | Fallback when item has no matching topic |
| `last_fetched_at` / `last_error` | | Last run status |

**Relations:** `belongsToMany` Category via `rss_feed_category` (allowed topics); `hasMany` Article, RssIngestLog.

**Dedupe:** normalized `source_url` (primary), `(rss_feed_id, external_id)`, then same `title_dedupe_key` + calendar day (first-wins).

## ArticleMedia

Supplemental gallery or inline assets for an article (sort order on relation).

## AdCreative

| Field | Type | Notes |
| --- | --- | --- |
| `name` | string | Internal label |
| `slot_key` | string | See `docs/ADS.md` |
| `image_path` | string | Optional image/GIF/video file (`AdMedia` extensions) |
| `media_kind` | string (accessor) | `image` or `video` from file extension |
| `html_payload` | text | Optional HTML snippet |
| `click_url` | string | Destination URL |
| `is_active` | boolean | Master switch |
| `starts_at` / `ends_at` | datetime | Optional flight dates |
| `weight` | integer | Relative rotation weight |
| `impressions_count` | integer | Public slot renders |
| `clicks_count` | integer | Tracked click-throughs |
| `ctr` | float (accessor) | `clicks / impressions × 100` |

**Query:** `scopeActiveForSlot($slot_key)` applies active flag and date window.

## NewsletterSubscriber

| Field | Type | Notes |
| --- | --- | --- |
| `email` | string | Unique |
| `source` | string | Capture point (e.g. `site`, `footer`) |
| `confirmed_at` | datetime | Double opt-in completion |
| `unsubscribed_at` | datetime | Null when active |

## User

| Field | Type | Notes |
| --- | --- | --- |
| `name` | string | Display name |
| `email` | string | Login |
| `password` | string | Hashed |
| `role` | `UserRole` | `admin`, `editor`, `reader` |

**Relations:** `hasMany` Article as author.