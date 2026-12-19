# RATO

Catalogue and social-ordering website for **RATO** — a Bulgarian building-materials store whose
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

The website, domain, brand assets and analytics properties belong to RATO. A separate Bulgarian
ЕООД may run marketing later — give that agency *user-level access* to RATO's own Google/Meta
properties rather than transferring ownership. Nothing in this codebase references or credits the
ЕООД, and the footer names RATO only.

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
APP_NAME=RATO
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

**For local development only.** The seeder refuses to run in production and never touches an existing account. Access is gated by the `is_admin` column on `users` via
`User::canAccessPanel()`, so a user row alone is not enough to reach `/admin`.

Create another admin manually:

```bash
php artisan tinker
>>> \App\Models\User::create(['name' => 'Име', 'email' => 'admin@rato.bg', 'password' => \Hash::make('...'), 'is_admin' => true]);
```

### Everyday commands

```bash
php artisan test            # full suite
php artisan migrate:fresh --seed
vendor/bin/pint             # code style
npm run dev                 # Vite dev server with HMR
```

## The colour catalogue

`/colors` shows **one palette at a time**, chosen with a switch at the top:

1. **Vitex Global Collection** — 1,320 shades, the default. Searchable by code or name and
   filterable by family, warmth, brightness and "dusty". 96 swatches per page.
2. **Vitex Colorfull Collection** — 696 shades at `?palette=vitex_colorfull`. Vitex publishes no
   family or warmth for this deck, so it filters by series instead: CL, NC, KP, Номерирани and
   "По код" (the 522 NCS-style codes with no name, e.g. `900-10 Y`).

RATO's own curated shades are **not listed** on either palette — that block was removed in
September 2026 because customers read it as the whole range. The twelve shades keep working detail
pages; nothing links to them.

Each shade has its own page (`/colors/vitex-0741-turning-leaf`) with a big swatch, the code in
monospace, a **copy button** that yields `Vitex 0741 — Turning Leaf`, the manufacturer's suggested
companion shades, and a CTA through to `/order?shade=vitex-0741-turning-leaf`.

### Importing the fan decks

Both decks live in committed fixtures — `vitex-global-collection.json` and
`vitex-colorfull-collection.json` — so production never calls out to Vitex. See
[database/data/README.md](database/data/README.md) for provenance and the re-extraction procedures.

```bash
php artisan colors:import-vitex --dry-run    # report only, writes nothing
php artisan colors:import-vitex --inactive   # import switched off, for review first
php artisan colors:import-vitex              # import live
php artisan colors:import-vitex --prune      # deactivate shades absent from the file
```

The Colorfull deck has the same four switches:

```bash
php artisan colors:import-colorfull --dry-run
php artisan colors:import-colorfull
```

**The import is idempotent and safe to re-run.** It rewrites only manufacturer-owned fields
(name, hex, family, warmth, brightness, sort order, …). Your own edits — **active toggle,
availability, description and uploaded image** — are set once on insert and never touched again.
A re-run against an unchanged file writes zero rows.

`--prune` only ever deactivates; it never deletes, because `orders.color_id` is `nullOnDelete` and
deleting would silently blank the colour on historical orders.

Both decks are seeded **inactive**. To publish one: `/admin` → **Цветове** → set the **Колекция**
filter to that collection → select all → **Активирай**.

> On shared hosting, run the first (cold) import over SSH, not from the admin panel — writing
> 1,320 rows inside a web request can hit the host's execution limit. Warm re-runs are trivial.

## Admin panel

Grouped in the sidebar as **Работа** and **Съдържание**:

- **Поръчки** — manual orders. Status tabs, badge counts, filters (status, channel, deadline
  range, created-at range), search by order number / customer name / contact, newest first.
  Dashboard widget shows total / new / in production / ready.
- **Цветове** — both collections. Opens filtered to RATO's own shades, so the everyday workflow is
  unchanged; switch the **Колекция** filter to reach the Vitex deck. Bulk actions activate, hide
  or set availability on a selection. Imported rows show their Vitex data read-only — the fields
  the importer owns are disabled, and the four it doesn't are editable.
- **Продукти / Оферти** — product lines with starting price, turnaround, image upload. Each is filed
  **За интериор**, **За екстериор** or both, and lists the palettes it can be tinted in (none for
  primers). `/offers` renders one section per category; a product in neither shows under
  "Други продукти" instead of disappearing.
- **Начини за поръчка** — the buttons that appear on `/order`.
- **Настройки** — public contact details, working hours, social URLs, default order message, SEO.

Slugs auto-fill from the name on create but stay editable. Images upload to the `public` disk.

### Order numbers

Generated on create as `RATO-{year}-{000001}`; the year is dynamic and the sequence restarts each
year. Held in `orders.order_number` (unique) so a **future v2** could add a public order-status
lookup. That route does not exist yet and nothing public links to it.

### The order message

The default template lives in settings and is editable:

```
Здравейте RATO, искам да направя поръчка.
Цвят:
Количество:
Град за доставка:
Бележки:
```

Only **WhatsApp** (`wa.me/?text=`) and **email** (`mailto:?body=`) prefill this reliably, so only
those links carry it — see `SourcePlatform::supportsPrefilledMessage()`. Instagram, Facebook,
Telegram and Viber drop or mangle message text, so they simply open empty.

`/order` used to print the template with a copy button for those channels. That was removed in
September 2026 — customers did not copy it — and the page now just tells them what to include. The
template itself is still live: it is what the two prefilled links carry, and a `?shade=` link from
a colour page fills its "Цвят:" line.

## SEO and Google Maps

### Fill this in first

Structured data is what tells Google Maps who and where RATO is — but **it is deliberately silent
until you enter real details**, because a wrong address hurts local ranking more than no address.

Go to **/admin → Настройки → Адрес** and complete:

| Field | Where to get it |
| --- | --- |
| Улица и номер, Град, Пощенски код, Област | Exactly as written on your Google Business Profile |
| Географска ширина / дължина | Google Maps → right-click your shop → click the coordinates to copy |
| Обслужван район | e.g. "София и областта" |
| Ценови диапазон | Short, e.g. "10–120 €". Shown only to search engines |

Then, in the same page:

| Field | Why it matters |
| --- | --- |
| Други изписвания на името | Seeded `РАТО, RATO`. The sign is Cyrillic, so this is what customers search for; it reaches Google as `alternateName` |
| Фирма / ЕИК / ДДС номер | Trader identity in the footer and the schema. Empty fields print nothing |
| Google / Bing код за потвърждение | Paste the token or the whole `<meta>` tag. Bing's index is what ChatGPT search and Copilot read |
| Instagram / Facebook / TikTok | **Seeded empty on purpose.** Only real RATO accounts belong here — a wrong profile in `sameAs` tells Google the wrong business is you |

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
  stating what RATO does, where it is, and crucially **that the site takes no online orders**.
- **`FAQPage` schema** from the questions in Настройки. The questions show on both `/order` and
  `/contact`, but only `/order` marks them up — duplicate FAQ markup is what Google asks sites
  not to publish.
- **A typed entity for every page** — `CollectionPage` for `/colors` and `/offers`, `ContactPage`
  for `/contact`, `ItemPage` for a shade — each `isPartOf` the site and `about` the business, so
  an answer engine can place a single page without crawling the rest.
- **Breadcrumbs on every inner page, `WebSite` + site search, Open Graph and a 1200×630 social card.**
- **Titles and descriptions that name the city**, composed from Настройки: `/contact` carries the
  full street address. Fill in the address and every title updates with it.
- **`index,follow,max-image-preview:large`** by default, so results can show the large card;
  filtered catalogue URLs and shade pages override it with `noindex,follow`.
- **A Bulgarian 404** that links back into the site instead of Laravel's English default, plus a
  standalone 5xx page that renders even when the database is the thing that broke.

Opening hours have one source: the structured week in Настройки drives the footer, the contact page,
the schema and `/llms.txt` together, so they cannot disagree.

### Colour pages are not indexed

The 2,016 Vitex shade pages — 1,320 Global plus 696 Colorfull — are `noindex, follow` by default.
They republish a manufacturer's catalogue, and that many near-duplicate pages on a new site dilute
the five pages that actually win local customers. They stay fully usable and still preview correctly when shared on Viber.

To change your mind: **Настройки → SEO → "Индексирай отделните страници на цветовете"**. The sitemap
follows the same switch. Worth revisiting only if Search Console shows real demand for colour codes.

### Before launch

1. Set `APP_URL` to the real domain — canonicals, the sitemap and all structured data derive from it.
2. Create or claim the **Google Business Profile**, choose the right primary category, and verify
   the address.
3. Make the name, address and phone identical on the profile and in Настройки.
4. Add real photos to the profile and link it both ways (the Maps URL in Настройки feeds `hasMap`
   and `sameAs`).
5. Submit `/sitemap.xml` in **Google Search Console** and in **Bing Webmaster Tools** — Bing is the
   index behind ChatGPT search and Copilot, so skipping it costs answer-engine visibility. Paste
   both verification codes into Настройки → SEO first.
6. Validate the home page and `/contact` at <https://validator.schema.org/> and Google's Rich
   Results Test.
7. Enter the real email and social profiles in Настройки. They ship empty, so until then the site
   publishes no `sameAs` identity at all — which is correct, but it also wins nothing.
8. Check that the host or CDN is not blocking AI crawlers. `robots.txt` welcomes them, but
   Cloudflare's "Block AI bots" switch and some hosting firewalls override it and answer engines
   then never see the site.

Proximity and reviews dominate Maps ranking, and neither comes from the code — the site's job is to
be consistent, fast and unambiguous, which it now is.

## Analytics

No tracking IDs are hardcoded anywhere. Add GA4 / GTM / Meta / TikTok snippets to:

- [resources/views/partials/analytics-head.blade.php](resources/views/partials/analytics-head.blade.php)
- [resources/views/partials/analytics-body.blade.php](resources/views/partials/analytics-body.blade.php)

Prefer a single GTM container owned by RATO, so the agency never needs code access.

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
- `VitexCatalogTest::the_catalogue_lists_the_imported_deck_only` — house shades are no longer
  listed publicly, and an unscoped query would put them back.
- `OrderColorPrefillTest` — asserts the **WhatsApp and mailto hrefs** carry the code. Those two
  channels build their URL from the model, so a view-only fix passes a naive test and silently
  sends the generic message.
- `VitexColorImportTest::admin_edits_survive_a_reimport` and `..._duplicate_slug_aborts...` — the
  latter matters because MySQL's `upsert` matches on *any* unique key (including `slug`) while
  SQLite raises a violation, so the same bad fixture fails differently in tests and production.
- `VitexFixtureIntegrityTest` — 1,320 records, distinct codes and slugs, exact family counts and a
  checksum. Catches a corrupted or partial re-extraction.
- `AlpineSurfaceTest` — asserts `x-data` appears in exactly two components.

Tests run against SQLite in-memory, so they never touch the `rato` database and never import the
full deck.

## Deploying to SuperHosting (shared hosting)

**Live since 2026-12-19 at <https://rato.bg>** (cPanel account `zlat8kpc`, shared plan СуперСтарт,
no SSH). How it is actually laid out, because shared hosting fixes the main domain's web root to
`public_html`:

- `/home/zlat8kpc/rato/` holds the app (with `vendor/` and `.env`), outside the web root.
- `/home/zlat8kpc/public_html/` holds the *contents* of `public/`. Its `index.php` loads
  `../rato/` and calls `usePublicPath(__DIR__)`, and sets `PUBLIC_DISK_ROOT` so admin uploads land
  in `public_html/storage` without a symlink.
- **Line 1 of `public_html/.htaccess` selects PHP 8.3** (`AddHandler ... php83`, written by
  SuperHosting's PHP Manager). Without it the account runs PHP 8.2 and every page is a 500.
  Keep it whenever that file is replaced.
- The same file forces `https://rato.bg` (no `www`). Certificates are AutoSSL, renewed by the host.
- `/home/zlat8kpc/old-zlatnotopile/` is the previous WordPress site, kept as a backup. Ignore the
  WordPress Manager's "documentroot" error about it, and never use its "Изтриване" button.
- zlatnotopile.bg (Vercel) no longer uses this account's DNS: it moved to SuperHosting's free DNS
  hosting before the main domain changed, so the switch could not take it offline.

To ship a change: upload the changed files over FTP/File Manager into `rato/` (and `build/` into
`public_html/` after `npm run build`), then clear `rato/bootstrap/cache/*.php` if routes or config
changed. A full rebuild of the upload package is described below.

The general notes that follow still apply.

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
   php artisan db:seed --class=SettingsSeeder --force
   php artisan db:seed --class=ProductSeeder --force
   php artisan colors:import-vitex              # both over SSH, not the web
   php artisan colors:import-colorfull
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   **Never run a plain `db:seed` or `migrate --seed` in production.** It also runs `AdminUserSeeder`
   (skipped in production), `OrderSeeder` (eight fake orders) and
   `SocialLinkSeeder` (placeholder order buttons). Create the real admin with the `tinker` command
   under "Admin login", and enter the real channels in **Начини за поръчка**. If you import a dump of
   the local database instead, delete the sample orders and change that password first.

   Filament's admin CSS/JS live in `public/css/filament` and `public/js/filament` and are **not in
   git** — they are regenerated by `composer install` (via `filament:upgrade`). If you deploy by
   uploading files rather than running composer, run `php artisan filament:assets` or the admin
   panel will render unstyled.
   Re-run the three `:cache` commands after every deploy or `.env` change.
6. **Production `.env`**: `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL`, fresh `APP_KEY`.
   Then force **HTTPS and one hostname** (with or without `www`) in cPanel: canonicals and the
   sitemap follow the host the visitor typed, so an unredirected second host is a duplicate site.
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

Some seeded data is **real** and some is **placeholder**.

- **Real:** the phone, the address, the opening hours, the free-delivery threshold, and the product
  range — the eleven Vitex paints and primers, filed as the shop sells them. Product descriptions
  and tinting follow Vitex's Bulgarian product pages, which is why only the six paints are
  tintable. Reseeding switches the old sample products off; it never deletes them.
- **Placeholder:** the email, the social profile URLs and the Google Maps link. Replace them in
  **Настройки** before launch. Products have no prices yet.

The **Vitex colour data is real**, extracted from Vitex's own public colour tool. RATO reproduces
it as a Vitex tinting partner; confirm attribution wording with the distributor before launch.
See [database/data/README.md](database/data/README.md).
