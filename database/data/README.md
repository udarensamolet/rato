# Vitex Global Collection — data provenance

`vitex-global-collection.json` holds the 1,320 shades of the **Vitex Global Collection**, the fan
deck RATO tints from. It is imported by `php artisan colors:import-vitex`.

The file is committed deliberately: production must never depend on an outbound HTTP call at deploy
time, and the payload must stay greppable in code review.

## Source

| | |
| --- | --- |
| Site | <https://global-collection.vitex.gr/> (static Next.js export) |
| `robots.txt` | `User-agent: * / Allow: /` |
| Bundle | `/_next/static/chunks/pages/index-7ab9dfded320d2b2.js` |
| Build ID | `PvNI3nq2r-TJq9sYqwIty` |
| Extracted | 2026-08-04 |
| SHA-256 | see `vitex-global-collection.sha256` |

The dataset is not served as JSON. It is embedded in the JS bundle as a **single-quoted JavaScript
string literal** passed to `JSON.parse(...)`, keyed `"Global Collection"`.

## Re-extraction procedure

The bundle filename contains a content hash and changes whenever Vitex redeploys, so read the
current one from the HTML first.

1. `GET https://global-collection.vitex.gr/` and find the `<script src>` matching
   `/_next/static/chunks/pages/index-*.js`.
2. Fetch that chunk and locate the marker `JSON.parse('{"Global Collection"`.
3. Read forward from the opening `'` to the closing unescaped `'`, treating `\<char>` as a
   two-character unit so escaped quotes do not terminate the scan early.
4. Unescape **JavaScript string-literal** semantics into plain text — this is the step that makes
   the result valid JSON:
   - `\xNN` → the corresponding character (4 occurrences; **not** valid JSON escapes)
   - `\'` → `'` (46 occurrences)
5. Write as UTF-8 **without BOM**, LF endings.
6. Run `php artisan colors:import-vitex --dry-run` and the test suite. Both
   `VitexFixtureIntegrityTest` and the importer's pre-flight assertions will reject a malformed or
   truncated extraction before anything touches the database.
7. Update `vitex-global-collection.sha256` and the bundle hash / date above.

## Verified shape

1,320 records; 1,320 distinct zero-padded codes; 1,320 distinct derived slugs.

```json
{"code":"1","hex":"#EEE8DC","name":"Hint of Vanilla","rgb":"238,232,220",
 "lab":"92.08,0.25,7.0","family":"White","C":6.57,"h":87.81,"brightness":3,
 "warm":true,"normal":false,"cold":false,"dusty":true,"exterior":false,
 "category":["Υπόλευκο"],"neutral":["0160","0370"],"mono":["0209","0211"],
 "suppl":["0596","0625"]}
```

- `code` is unpadded in its own record (`"1"`) but zero-padded 4-wide when referenced by
  `neutral` / `mono` / `suppl`. The importer pads on the way in so both sides agree.
- Family counts: Green 190, Purple 175, Red 168, Yellow 168, Orange 165, Blue 151, Gray 120,
  White 85, Brown 52, Beige 46.
- `brightness` is **1 = dark, 3 = light** — measured, not assumed. Mean CIE L\* per level is
  44.1 / 68.9 / 87.7 with non-overlapping ranges (26–55, 55–80, 80–96).
- Exactly one of `warm` / `normal` / `cold` is true in every record.
- Every `hex` matches `/^#[0-9A-Fa-f]{6}$/`.
- `category` values are Greek and are stored but not surfaced publicly.

## Known upstream data defects

Two of the 1,320 names contain mojibake **in Vitex's own data** — both copies of the dataset inside
the bundle agree, so this is not an extraction artefact:

| code | family | hex | name as published |
| --- | --- | --- | --- |
| 0139 | Beige | `#CCBBB2` | `Soufflι¬°139` |
| 1219 | Purple | `#C4AEB9` | `Desireι¬±219` |

They are the only two records whose name contains a non-ASCII character, and both look like
`Soufflé Νο139` / `Desire Νο219` ("No.") mis-encoded upstream. They are imported **verbatim**
rather than guessed at, because the name must match whatever Vitex prints on the physical fan deck.
The importer prints a warning listing any name containing suspect characters. If Vitex fixes them,
a re-extraction plus a normal import will correct the rows automatically.

# Vitex Colorfull Collection — data provenance

`vitex-colorfull-collection.json` holds the 696 shades of the **Colorfull Collection**, the second
deck RATO tints from. It is imported by `php artisan colors:import-colorfull`.

## Source

| | |
| --- | --- |
| Site | <https://www.vitex.gr/en/thecolorfullcollection/> (the `/bg/` version carries identical swatches) |
| `robots.txt` | empty — nothing disallowed |
| Extracted | 2026-09-18 |
| SHA-256 | see `vitex-colorfull-collection.sha256` |

Unlike the Global Collection, this palette needs no bundle archaeology: it is plain server-rendered
HTML. Every swatch is a `div.palette_color_item` carrying its hex in the `style` attribute and its
code plus optional name in `span.Title`.

## Re-extraction procedure

1. GET the page and match
   `<div class="palette_color_item" style="background: #RRGGBB" data-slug="…"><span class="Title">CODE NAME</span>…`
2. Split each title into code and name with
   `/^(CL \d+|NC \d+|KP \d+|\d{3}-\d{2} [A-Z]{1,2}|\d{3,4})\s*(.*)$/u`. A title that does not match
   must abort the extraction rather than be guessed at.
3. Record `cool` / `hd` from the "Cool Paint" and "High Durability" markers inside the item.
4. Write as UTF-8 **without BOM**, LF endings.
5. Run `php artisan colors:import-colorfull --dry-run` and the test suite. `ColorfullColorImportTest`
   runs against this committed file, so a truncated extraction fails there.
6. Update `vitex-colorfull-collection.sha256` and the date above.

## Verified shape

696 records; 696 distinct codes; 696 distinct derived slugs. Five series:

| series | records | named |
| --- | --- | --- |
| `CL` | 48 | yes |
| `NC` | 60 | yes |
| `KP` | 30 | yes |
| `NUM` | 36 | yes |
| `CODE` | 522 | no |

- **522 shades have no name**, only a code such as `900-10 Y`. The importer stores the code as the
  name so nothing renders blank; `Color::hasOwnName()` tells the two apart, and the catalogue, the
  page title and the order message all use it.
- Names are Greek, exactly as the deck prints them. Same rule as the Global names: never
  hand-translate — put Bulgarian copy in `description`, which the importer never touches.
- `CODE` is our label for the NCS-style range. Vitex publishes the codes without naming the system,
  so the site calls them "По код" rather than claiming a standard.
- **Thirteen four-digit codes also exist in the Global deck** (1020, 1060, 1110 …). The rows coexist
  because `colors` is unique on (collection, code); slugs are prefixed `colorfull-` so they cannot
  collide either.
- `cool` / `hd` mark shades Vitex also lists for its Cool Paint and High Durability ranges. They are
  stored in `categories` and not surfaced publicly yet.
- No family, warmth, brightness or companion shades are published for this deck. That is why
  `/colors` filters it by series while the Global deck keeps its facets — deriving a family from the
  hex would invent a taxonomy the manufacturer never published.

## Licensing

The colour names, codes and values in **both** fixtures are Vitex's. RATO reproduces them as a Vitex
tinting partner. This is not a redistribution licence — confirm attribution wording with the
distributor. Withdrawal is `php artisan colors:import-vitex --prune` and
`php artisan colors:import-colorfull --prune` (each deactivates, never deletes) plus deleting the
fixture files.
