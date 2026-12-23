# Lynceus zip-gate (Worldframe)

One article = one campaign = one folder:

```
lynceus-gate/{slug}/
```

Unpack that campaign zip into `lynceus-gate/{slug}/`, not into Laravel `public/` and not into the `lynceus-gate/` root. Admin article Edit can upload the zip and unpack it under the article slug.

Keep `storage/verdicts/` on re-upload. Shared renderer: `lynceus-gate/render_white.php`.

## Campaign settings

- Integration: Front Controller
- Target: Redirect + offer URL (allow stays 302)
- White: `/article/{slug}` or `https://worldframe.news/article/{slug}`
- White render: **include**
- On the LK, prefer the path. A full URL is stored as that path; the gate renders it on the host where it is running.

`/article/{slug}` stays public. `/articles/{slug}` enters `lynceus-gate/{slug}/`.

Nginx and host checks: `docs/NGINX.md`.

Hard/include renders the campaign white path in the same request. The address bar stays `/articles/{slug}`. The gate boots Laravel only for env/config; `render_white.php` finishes the remaining bootstrap before it renders the article. `REQUEST_URI` stays on `/articles/{slug}` so Inertia does not navigate to `/article/{slug}`.

## Assets

```bash
php artisan news:lynceus-publish-assets
```
