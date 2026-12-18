# Worldframe — Advertising slots

Ad placements are keyed by constants on `App\Support\AdSlots`. Creatives (`AdCreative`) set `slot_key` to one of these values.

| Constant | Key (`slot_key`) | Label | Typical placement |
| --- | --- | --- | --- |
| `AdSlots::HEADER_BANNER` | `header_banner` | Header banner | Leaderboard below global nav |
| `AdSlots::HOME_RAIL` | `home_rail` | Home rail | Right column on homepage |
| `AdSlots::ARTICLE_RAIL` | `article_rail` | Article rail | Sidebar on article pages |
| `AdSlots::ARTICLE_MID` | `article_mid` | Article mid-page | In-body unit between paragraphs |
| `AdSlots::FOOTER_BANNER` | `footer_banner` | Footer banner | Above site footer |
| `AdSlots::MOBILE_STICKY` | `mobile_sticky` | Mobile sticky | Fixed bottom on small viewports |

## Selection

Each page load shows **one** creative per slot via `AdCreative::pickForSlot($slot_key)`:

- All active creatives in the flight window for that `slot_key` compete
- Choice is **weighted random** by `weight` (50/50 with equal weights; 80 vs 20 ≈ 4∶1)
- Refresh the page to see rotation — both ads do not render side-by-side in the same slot

## Metrics

House ads track simple delivery counters on `ad_creatives`:

| Field | Meaning |
| --- | --- |
| `impressions_count` | Slot rendered on a public page (`POST /ads/{ad}/impression`, once per mount) |
| `clicks_count` | Image creative click-through (`GET /ads/{ad}/click` → redirect to `click_url`) |
| `ctr` | Accessor: `clicks / impressions × 100` (shown in Admin → Ads) |

HTML-only creatives still record impressions when the slot mounts; click tracking applies to image creatives that use the tracked click URL.

**Useful later (not built yet):** daily breakdowns, unique viewers, revenue / eCPM, and bot filtering.

## Payload

- **Media** — File on the public disk (`image_path`); `image_url` + `media_kind` (`image`|`video`) are exposed to the frontend.
- **HTML** — Set `html_payload` for labeled placeholder or third-party tag snippets; optional `click_url` for wrapping.
- When both media and HTML are present, the public `AdSlot` prefers the media file.

### Allowed uploads (`App\Support\AdMedia`)

| Kind | Extensions | Notes |
| --- | --- | --- |
| Still / animated image | `jpg`, `jpeg`, `png`, `webp`, `avif`, `gif` | Animated **GIF** or animated **WebP** play in `<img>` |
| Video | `mp4`, `webm` | Autoplay muted loop in `<video>` (browser autoplay rules) |

Max file size: **20 MB**.

### Header banner creative

Displayed at the **intrinsic media width** (capped by `max-w-full`), centered in the bar — not stretched to full page width. Practical canvas: around **1200×200** or whatever pixel size you want the unit to appear as.

**Animation options**

1. Upload animated **GIF** or animated **WebP** as media
2. Upload short **MP4 / WebM** (muted loop — no audio in the player)
3. Or paste a third-party tag into **HTML payload** (network / rich unit)

## Image framing (CSS)

Creatives are displayed with `object-cover` inside a fixed slot frame — no server-side crop required. Subject stays centered; edges may be clipped.

| Slot | Frame | Practical upload size |
| --- | --- | --- |
| `home_rail` / `article_rail` | 1∶1 square (rail ≈ 280px wide) | ≥ 560×560 |
| `header_banner` / `article_mid` | Intrinsic width, centered; height follows media | Any; mid often ~1200px wide |
| `footer_banner` / `mobile_sticky` | 6∶1 leaderboard | ≥ 1200×200 |

Seeded demo creatives use simple dashed-border placeholder `div`s for `header_banner`, `home_rail`, `article_rail`, and `article_mid`.