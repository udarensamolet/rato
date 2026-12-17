# Brand assets

Put the RATO logo files here, with these exact names:

| File | Which logo | Used for |
| --- | --- | --- |
| `logo.svg` | **with** the RATO wordmark | site header, footer |
| `logo-mark.svg` | **without** text (symbol only) | favicon, narrow screens, social preview |

These are served straight from `public/`, so they are version-controlled and cached for a year by
the rule in `public/.htaccess`. No `storage:link` involved.

`vitex-global-collection-vetrilo-{700,1100,1580}.webp` is the home page photo: the shop's own picture
of its fan deck, in three widths so phones download the small one.

## Before committing an SVG

Logos exported from Illustrator/Figma often carry a lot of dead weight. Worth checking:

- **Strip any `<script>`.** An SVG is executable; a logo never needs script.
- Remove the editor's metadata (`<metadata>`, `sodipodi:`, `inkscape:` attributes) and any
  `<!-- Generator: ... -->` comment.
- Keep a `viewBox` and **drop hard-coded `width`/`height`** — the Blade component sizes it.
- Prefer `fill="currentColor"` on the mark if you want it to inherit the surrounding text colour.
