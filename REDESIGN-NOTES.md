# NEXORA v2 — "Morning Brief" redesign

Light-only theme. Brand ultramarine `#3346D3`, sunrise accent `#FF8A3D`.
Fonts: **Sora** (headings) + **Figtree** (body), loaded from Google Fonts in `layouts/base.blade.php`.

## Design system
- `public/assets/css/nexora.css` — rewritten. All old class names kept, so every page picks up the new look.
- `public/assets/js/nexora.js` — rewritten modules:
  - scroll reveal with a fallback for fast scrolling
  - animated charts (line draws in, bars stagger, doughnut total in the centre, crosshair, white tooltips)
  - live refresh: the dashboard refetches `account.data` every 60 s; admin health polls `admin.health` every 30 s
  - count-up KPIs, streaming hero chart, password show/hide + strength meter
  - signup stepper, assistant typing effect, mobile sidebar

## New or reworked views
- Auth:
  - `layouts/auth`
  - `partials/auth-aside-default` (animated data-source hub)
  - `partials/auth-head`
  - `partials/social-buttons`
  - every page under `auth/`
  - `components/field` (icons, password eye, strength meter)
- Marketing:
  - `marketing/home` (hero, marquee, stats, steps, 4-tab showcase, features, security…)
  - `partials/cta-band` (added to every marketing page; a page opts out with `@section('no_cta', '1')`)
  - `components/marketing/page-header`, topbar, footer, plan grid, post card
- App:
  - `account/dashboard` (brief banner, regions chart, forecast band, live pill)
  - `admin/dashboard` (attention list, workload doughnut, live health)
  - `components/kpi`, `components/chart` (`horizontal`, `centerLabel`, `live` props)
  - light sidebar with icons, workbar

## Bugs fixed along the way
1. `routes/web.php` — the catch-all `/{page}` route was swallowing `/account` and `/admin`, which returned a 404 after login. The route now excludes the reserved prefixes.
2. Case study, testimonial and team images used `asset('storage/…')` although the paths point to `assets/…`. They now use `media_url()`.
3. `DemoSeeder` used the MySQL-only `SET FOREIGN_KEY_CHECKS`. It now uses `Schema::disableForeignKeyConstraints()`.
4. The footer crashed when `$locales` / `$currencies` were not shared. It now falls back to config.

Test suite: 47/47 passing. It was 33/47 before.

## Translations
New keys were added to `lang/en/{auth,marketing,dashboard,admin}.php`. Other locales fall back to English until they are translated.
