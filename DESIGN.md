# Worldframe design system

Derived from the shipped public and admin surfaces.

## Product surfaces

- **Public (Read):** homepage, section, article, search, static pages
- **Admin (Operate):** dashboard, articles, categories, ads, subscribers
- **Auth:** starter-kit login/register/settings (reader accounts)

## Visual world (public)

- **Ground:** cool paper `#EEF1F4` (`.wf-public`)
- **Ink:** `#0B1220`
- **Accent:** brand orange `#F15A24` (Worldframe mark) for links and live/breaking cues
- **Logo:** crisp inline SVG via `WorldframeLogo` / `WorldframeMark` (W + ⌝ corner `#F15A24`); static copies in `/assets/brand/*.svg` (+ hi-DPI PNG fallbacks)
- **Type:** Source Serif 4 (display/headlines) + Source Sans 3 (UI/meta) via Bunny Fonts
- **Structure:** dense modular grid, hairline borders, lead + secondary stack — not a SaaS card farm
- **Ads:** labeled “Advertisement”, visually demoted; empty slots collapse

## Admin

- Dense operate UI with sidebar navigation
- Editors see Articles + Categories; admins also see Ads + Subscribers
- Multipart forms for article/ad media uploads

## Motion

- Prefer quiet hover/focus feedback
- Respect `prefers-reduced-motion`
