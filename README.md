# PATO

Catalogue and social-ordering website for **PATO** — a Bulgarian building-materials store whose
core service is **tinting paint on site**.

The public site presents the brand, shows the tintable colour range and the product lines, and
then hands the customer off to a messaging channel. The admin panel lets the owner manage that
content and record orders that arrived by Instagram, Facebook, WhatsApp, Viber, Telegram, phone
or email.

## This is not a webshop

These are product constraints, not temporary gaps. Do not add them:

- **No cart, no checkout, no payments.**
- **No public order form.** `/order` explains *how* to order and links out; it submits nothing.
- **No public user accounts or registration.** Authentication exists only for admins.
- **No public write endpoints at all.** Every public route is `GET`; a test enforces this.

Orders are created **manually in `/admin`** after the customer makes contact.

### Ownership

The website, domain, brand assets and analytics properties belong to PATO. A separate Bulgarian
ЕООД may run marketing later — give that agency *user-level access* to PATO's own Google/Meta
properties rather than transferring ownership. Nothing in this codebase references or credits the
ЕООД, and the footer names PATO only.

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 |
| Admin panel | Filament 5 (Livewire 4) |
| Templates | Blade |
| CSS | Tailwind CSS 4 (via Vite) |
| JS | Alpine.js — mobile nav toggle and clipboard copy only |
| Database | MySQL 8.4 (MariaDB-compatible schema) |
| Tests | PHPUnit 12 (SQLite in-memory) |

Brand palette: `#164A41` `#4D774E` `#9DC88D` `#F1B24A` `#FFFFFF`, registered as Tailwind theme
tokens (`brand-900`, `brand-700`, `brand-300`, `accent-500`) in [resources/css/app.css](resources/css/app.css).

## Routes

**Public** — `/`, `/colors`, `/colors/{slug}`, `/offers`, `/order`, `/contact`
**Machine-facing** — `/sitemap.xml`, `/robots.txt`, `/llms.txt`
**Admin** — `/admin`

Catalogue filtering happens entirely through the query string
(`/colors?family=green&warmth=cold&brightness=3&dusty=1&q=vanilla&page=2`), so no write route is
introduced. A colour's detail page links on to `/order?color=0741`, which prefills the order
message with that shade.

## Requirements

- PHP **8.3+** (Laravel 13 requires it) with `pdo_mysql`, `mbstring`, `intl`, `gd`, `openssl`, `curl`, `fileinfo`
- Composer 2
- MySQL 8 or MariaDB 10.6+
- Node 20.19+ or **22.12+** — build-time only, never needed at runtime

> **Node version note.** This project was built on Node 22.11.0, which is just below Vite 8's
> requirement. npm therefore silently skips the platform-specific `rolldown` binary and
> `npm run build` fails with `Cannot find module './rolldown-binding.win32-x64-msvc.node'`.
> **Upgrading Node to 22.12+ is the proper fix.** As a stopgap on 22.11 run:
> ```
> npm install @rolldown/binding-win32-x64-msvc --no-save --force
> ```

## Local setup

On Windows with Laragon, PHP/Composer/MySQL are usually not on `PATH`. Either add them, or call
them by full path — e.g. `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan ...`.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the database (the local default is named `rato`):

```sql
CREATE DATABASE rato CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

`.env` essentials:

```
APP_NAME=PATO
APP_LOCALE=bg
DB_CONNECTION=mysql
DB_DATABASE=rato
DB_USERNAME=root
DB_PASSWORD=
FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync
```

Migrate, seed and build:

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Public site: <http://localhost:8000> · Admin: <http://localhost:8000/admin>

### Admin login

The seeder creates one admin account:

| Email | Password |
| --- | --- |
| `admin@pato.bg` | `password` |

**Change this before any deployment.** Access is gated by the `is_admin` column on `users` via
`User::canAccessPanel()`, so a user row alone is not enough to reach `/admin`.

Create another admin manually:

```bash
php artisan tinker
>>> \App\Models\User::create(['name' => 'Име', 'email' => 'admin2@pato.bg', 'password' => \Hash::make('...'), 'is_admin' => true]);
```

### Everyday commands

```bash
php artisan test            # full suite
php artisan migrate:fresh --seed
vendor/bin/pint             # code style
npm run dev                 # Vite dev server with HMR
```

## The colour catalogue

`/colors` shows two things:

1. **Нашите нюанси** — PATO's own curated shades, hand-maintained in the admin.
2. **Vitex Global Collection** — the full 1,320-shade fan deck, searchable by code or name and
   filterable by family, warmth, brightness and "dusty". 96 swatches per page.

Each shade has its own page (`/colors/vitex-0741-turning-leaf`) with a big swatch, the code in
monospace, a **copy button** that yields `Vitex 0741 — Turning Leaf`, the manufacturer's suggested
companion shades, and a CTA through to `/order?color=0741`.

### Importing the fan deck

The data lives in a committed fixture, `database/data/vitex-global-collection.json` — production
never calls out to Vitex. See [database/data/README.md](database/data/README.md) for provenance and
the re-extraction procedure.

```bash
php artisan colors:import-vitex --dry-run    # report only, writes nothing
php artisan colors:import-vitex --inactive   # import switched off, for review first
php artisan colors:import-vitex              # import live
php artisan colors:import-vitex --prune      # deactivate shades absent from the file
```

**The import is idempotent and safe to re-run.** It rewrites only manufacturer-owned fields
(name, hex, family, warmth, brightness, sort order, …). Your own edits — **active toggle,
availability, description and uploaded image** — are set once on insert and never touched again.
A re-run against an unchanged file writes zero rows.

`--prune` only ever deactivates; it never deletes, because `orders.color_id` is `nullOnDelete` and
deleting would silently blank the colour on historical orders.

The deck is currently imported **inactive**. To publish it: `/admin` → **Цветове** → set the
**Колекция** filter to *Vitex Global Collection* → select all → **Активирай**.

> On shared hosting, run the first (cold) import over SSH, not from the admin panel — writing
> 1,320 rows inside a web request can hit the host's execution limit. Warm re-runs are trivial.

## Admin panel

Grouped in the sidebar as **Работа** and **Съдържание**:

- **Поръчки** — manual orders. Status tabs, badge counts, filters (status, channel, deadline
  range, created-at range), search by order number / customer name / contact, newest first.
  Dashboard widget shows total / new / in production / ready.
- **Цветове** — both collections. Opens filtered to PATO's own shades, so the everyday workflow is
  unchanged; switch the **Колекция** filter to reach the Vitex deck. Bulk actions activate, hide
  or set availability on a selection. Imported rows show their Vitex data read-only — the fields
  the importer owns are disabled, and the four it doesn't are editable.
- **Продукти / Оферти** — product lines with starting price, turnaround, image upload.
- **Канали за поръчка** — the buttons that appear on `/order`.
- **Настройки** — public contact details, working hours, social URLs, default order message, SEO.

Slugs auto-fill from the name on create but stay editable. Images upload to the `public` disk.

### Order numbers

Generated on create as `PATO-{year}-{000001}`; the year is dynamic and the sequence restarts each
year. Held in `orders.order_number` (unique) so a **future v2** could add a public order-status
lookup. That route does not exist yet and nothing public links to it.

### The order message

The default template lives in settings and is editable:

```
Здравейте PATO, искам да направя поръчка.
Цвят:
Количество:
Град за доставка:
Бележки:
```

Only **WhatsApp** (`wa.me/?text=`) and **email** (`mailto:?body=`) prefill this reliably, so only
those links carry it. Instagram, Facebook, Telegram and Viber drop or mangle message text, so the
page shows the template with a copy button instead of forcing a broken link. See
`SourcePlatform::supportsPrefilledMessage()`.

## SEO and Google Maps

### Fill this in first

Structured data is what tells Google Maps who and where PATO is — but **it is deliberately silent
until you enter real details**, because a wrong address hurts local ranking more than no address.

Go to **/admin → Настройки → Адрес** and complete:

| Field | Where to get it |
| --- | --- |
| Улица и номер, Град, Пощенски код, Област | Exactly as written on your Google Business Profile |
| Географска ширина / дължина | Google Maps → right-click your shop → click the coordinates to copy |
| Обслужван район | e.g. "Пловдив и областта" |
| Ценови диапазон | Short, e.g. "10–120 лв." Shown only to search engines |

Then check **Работно време** and **Често задавани въпроси** in the same page. Once the address and
phone are set, a `HardwareStore` entry appears in every page's source.

> **The name, address and phone on the site must match your Google Business Profile character for
> character.** Inconsistent details across the web ("NAP inconsistency") is one of the most common
> reasons a local business ranks poorly on Maps.

### What the site does automatically

- **`LocalBusiness` (`HardwareStore`) JSON-LD** — address, coordinates, per-day opening hours,
  phone, email, social profiles, service area, and the on-site tinting service.
- **`/sitemap.xml`** — the five public pages; submit it in Search Console.
- **`/robots.txt`** — permissive, points at the sitemap, keeps crawlers out of `/admin`.
- **`/llms.txt`** — a plain-text brief for AI assistants (ChatGPT, Perplexity, Google AI Overviews)
  stating what PATO does, where it is, and crucially **that the site takes no online orders**.
- **`FAQPage` schema** from the questions in Настройки, rendered on `/order` and `/contact`.
- **Breadcrumbs, `WebSite` + site search, Open Graph and a 1200×630 social card.**

Opening hours have one source: the structured week in Настройки drives the footer, the contact page,
the schema and `/llms.txt` together, so they cannot disagree.

### Colour pages are not indexed

The 1,320 Vitex shade pages are `noindex, follow` by default. They republish a manufacturer's
catalogue, and 1,320 near-duplicate pages on a new site dilute the five pages that actually win
local customers. They stay fully usable and still preview correctly when shared on Viber.

To change your mind: **Настройки → SEO → "Индексирай отделните страници на цветовете"**. The sitemap
follows the same switch. Worth revisiting only if Search Console shows real demand for colour codes.

### Before launch

1. Set `APP_URL` to the real domain — canonicals, the sitemap and all structured data derive from it.
2. Create or claim the **Google Business Profile**, choose the right primary category, and verify
   the address.
3. Make the name, address and phone identical on the profile and in Настройки.
4. Add real photos to the profile and link it both ways (the Maps URL in Настройки feeds `hasMap`
   and `sameAs`).
5. Submit `/sitemap.xml` in Google Search Console.
6. Validate the home page and `/contact` at <https://validator.schema.org/> and Google's Rich
   Results Test.

Proximity and reviews dominate Maps ranking, and neither comes from the code — the site's job is to
be consistent, fast and unambiguous, which it now is.

## Analytics

No tracking IDs are hardcoded anywhere. Add GA4 / GTM / Meta / TikTok snippets to:

- [resources/views/partials/analytics-head.blade.php](resources/views/partials/analytics-head.blade.php)
- [resources/views/partials/analytics-body.blade.php](resources/views/partials/analytics-body.blade.php)

Prefer a single GTM container owned by PATO, so the agency never needs code access.

## Tests

```bash
php artisan test
```

Covers: all public pages return 200; inactive colours/products/channels stay hidden while active
ones show; sort order is respected; `/order` contains no `<form>` and no POST target; WhatsApp
prefill works while Instagram falls back to copy; order numbers generate, increment and stay
unique with a dynamic year; guests are redirected from every admin route; non-admin users get 403;
every admin screen renders; the settings page saves; and no public write route exists.

The catalogue adds several regressions worth knowing about, because each guards a failure that is
otherwise **silent**:

- `VitexCatalogTest::the_catalogue_page_stays_small_and_paginates` — asserts `/colors` stays under
  150 KB with exactly one page of swatches. Drop the `->vitex()` scope or `->paginate()` and the
  page ships ~1.6 MB with no error anywhere.
- `HomePageColorsTest::home_strip_never_shows_vitex_colors` — the home strip must stay Bulgarian.
- `OrderColorPrefillTest` — asserts the **WhatsApp and mailto hrefs** carry the code, not just the
  copy block. Those two channels build their URL from the model, so a view-only fix passes a naive
  test and silently sends the generic message.
- `VitexColorImportTest::admin_edits_survive_a_reimport` and `..._duplicate_slug_aborts...` — the
  latter matters because MySQL's `upsert` matches on *any* unique key (including `slug`) while
  SQLite raises a violation, so the same bad fixture fails differently in tests and production.
- `VitexFixtureIntegrityTest` — 1,320 records, distinct codes and slugs, exact family counts and a
  checksum. Catches a corrupted or partial re-extraction.
- `AlpineSurfaceTest` — asserts `x-data` appears in exactly two components.

Tests run against SQLite in-memory, so they never touch the `rato` database and never import the
full deck.

## Deploying to SuperHosting (shared hosting)

Not done yet — notes for when you get there.

1. **Check PHP first.** Laravel 13 needs **PHP 8.3+**. Confirm the plan offers it and select it in
   cPanel before uploading.
2. **Build assets locally**, then upload `public/build/`. Node is never needed on the server.
3. **Document root** must point at `public/`. On SuperHosting, either set the domain's document
   root to `.../rato/public`, or put the app outside `public_html` and point the root there.
   Do not move `index.php` out of `public/`.
4. **Database**: create a MySQL database and user in cPanel; put the credentials in `.env`.
5. **After upload**:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan filament:assets                  # only needed if you skipped composer
   php artisan migrate --force
   php artisan colors:import-vitex --inactive   # cold run over SSH, not the web
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   Filament's admin CSS/JS live in `public/css/filament` and `public/js/filament` and are **not in
   git** — they are regenerated by `composer install` (via `filament:upgrade`). If you deploy by
   uploading files rather than running composer, run `php artisan filament:assets` or the admin
   panel will render unstyled.
   Re-run the three `:cache` commands after every deploy or `.env` change.
6. **Production `.env`**: `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL`, fresh `APP_KEY`.
7. **No queue worker needed** — `QUEUE_CONNECTION=sync` keeps everything inline.
8. **Permissions**: `storage/` and `bootstrap/cache/` must be writable.
9. If `storage:link` is blocked by the host, create the symlink manually in cPanel's File Manager
   or point `FILESYSTEM_DISK` at a directory inside `public/`.

## Project layout

```
app/Enums/                  OrderStatus, SourcePlatform, AvailabilityStatus,
                            ColorCollection, ColorFamily, ColorWarmth, ColorBrightness
app/Models/                 Color, Product, SocialLink, Order, Setting, User
app/Http/Controllers/       PublicPageController, ColorCatalogController
app/Console/Commands/       ImportVitexColors
app/Policies/               ColorPolicy
app/Support/helpers.php     setting() helper
app/Filament/Resources/     Colors, Products, SocialLinks, Orders
app/Filament/Pages/         ManageSettings
app/Filament/Widgets/       OrderStatsOverview
resources/views/components/ layouts/public, public/*, ui/*
resources/views/pages/      home, colors, color, offers, order, contact
database/data/              the Vitex fixture + provenance
database/seeders/           demo data in Bulgarian
```

## Placeholder content

Everything seeded is **placeholder** — phone numbers, social URLs, address and product prices are
made up. Replace them in **Настройки** and the content resources before launch.

The **Vitex colour data is real**, extracted from Vitex's own public colour tool. PATO reproduces
it as a Vitex tinting partner; confirm attribution wording with the distributor before launch.
See [database/data/README.md](database/data/README.md).
