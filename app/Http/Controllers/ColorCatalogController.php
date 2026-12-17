<?php

namespace App\Http\Controllers;

use App\Enums\ColorBrightness;
use App\Enums\ColorCollection;
use App\Enums\ColorFamily;
use App\Enums\ColorWarmth;
use App\Models\Color;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The public colour catalogue.
 *
 * Read-only, GET-only. Faceting is query-string based, which registers no
 * routes and so keeps the "no public write endpoints" rule intact.
 */
class ColorCatalogController extends Controller
{
    /** Swatches per page. Sized so the page stays well under 150 KB of HTML. */
    private const PER_PAGE = 96;

    /**
     * Series of the Colorfull deck, in switch order, with the labels shown to
     * a visitor. Deliberately plain: Vitex publishes the prefixes without
     * explaining them, so naming them anything else would be invention.
     */
    public const SERIES = [
        'CL' => 'CL',
        'NC' => 'NC',
        'KP' => 'KP',
        'NUM' => 'Номерирани',
        'CODE' => 'По код',
    ];

    public function index(Request $request): View
    {
        $palette = $this->palette($request);
        $isGlobal = $palette === ColorCollection::VitexGlobal;

        // Coerced, not validated: a bad query string must render the clean page,
        // never a redirect and never a 500. Facets that belong to the other
        // palette are dropped rather than applied to a column it never fills.
        $family = $isGlobal ? ColorFamily::tryFrom((string) $request->query('family', '')) : null;
        $warmth = $isGlobal ? ColorWarmth::tryFrom((string) $request->query('warmth', '')) : null;
        $brightness = $isGlobal ? ColorBrightness::tryFrom((int) $request->query('brightness', 0)) : null;
        $dusty = $isGlobal && $request->boolean('dusty');
        $series = $isGlobal ? null : $this->series($request);
        $search = Str::limit(trim((string) $request->query('q', '')), 40, '');

        $isFiltered = $family || $warmth || $brightness || $dusty || $series || $search !== '';

        $colors = Color::query()
            ->active()
            ->inCollection($palette)
            // Tight select: lab/categories/related_codes are never needed for a tile.
            ->select(['id', 'name', 'slug', 'hex_code', 'code', 'family', 'sort_order'])
            ->when($family, fn ($q) => $q->where('family', $family))
            ->when($warmth, fn ($q) => $q->where('warmth', $warmth))
            ->when($brightness, fn ($q) => $q->where('brightness', $brightness))
            ->when($dusty, fn ($q) => $q->where('is_dusty', true))
            ->when($series, fn ($q) => $q->where('series', $series))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', $search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')))
            ->ordered()
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('pages.colors', [
            'palette' => $palette,
            'colors' => $colors,
            'familyCounts' => $isGlobal ? $this->counts($palette, 'family') : collect(),
            'seriesCounts' => $isGlobal ? collect() : $this->counts($palette, 'series'),
            'filters' => [
                'family' => $family,
                'warmth' => $warmth,
                'brightness' => $brightness,
                'dusty' => $dusty,
                'series' => $series,
                'q' => $search,
            ],
            'isFiltered' => $isFiltered,
            // Canonical carries the palette and the page number, nothing else.
            // Facet combinations are a large, low-value URL space, and
            // unrecognised params would otherwise mint an unbounded set of
            // self-canonical URLs that all render identical content.
            'canonical' => $this->canonicalUrl($palette, $colors->currentPage()),
            'robots' => $isFiltered ? 'noindex,follow' : null,
            'schemas' => [
                app(StructuredData::class)->breadcrumbs(array_filter([
                    ['name' => 'Начало', 'url' => route('home')],
                    ['name' => 'Цветове', 'url' => route('colors')],
                    $isGlobal ? null : ['name' => $palette->shortLabel(), 'url' => $this->canonicalUrl($palette, 1)],
                ])),
            ],
        ]);
    }

    /** The palette being browsed; anything unknown falls back to the Global deck. */
    private function palette(Request $request): ColorCollection
    {
        $requested = ColorCollection::tryFrom((string) $request->query('palette', ''));

        return $requested !== null && $requested->isImported()
            ? $requested
            : ColorCollection::VitexGlobal;
    }

    private function series(Request $request): ?string
    {
        $requested = strtoupper(trim((string) $request->query('series', '')));

        return array_key_exists($requested, self::SERIES) ? $requested : null;
    }

    /**
     * Tile counts for a facet column within one palette.
     *
     * @return Collection<string, int>
     */
    private function counts(ColorCollection $palette, string $column): Collection
    {
        return Color::query()
            ->active()
            ->inCollection($palette)
            ->selectRaw($column.', COUNT(*) as aggregate')
            ->groupBy($column)
            ->pluck('aggregate', $column);
    }

    /** Clean catalogue URL for a palette and page — never carries facet params. */
    private function canonicalUrl(ColorCollection $palette, int $page): string
    {
        return route('colors', array_filter([
            'palette' => $palette === ColorCollection::VitexGlobal ? null : $palette->value,
            'page' => $page > 1 ? $page : null,
        ]));
    }

    public function show(Color $color): View
    {
        abort_unless($color->is_active, 404);

        $structuredData = app(StructuredData::class);

        return view('pages.color', [
            'color' => $color,
            'related' => $color->relatedColors(),
            /*
             | Individual shades are noindex by default. They republish a
             | manufacturer's catalogue, so 1,300 near-duplicates would bury the
             | five pages that actually matter for a local shop. "follow" keeps
             | internal link equity flowing, and og: tags are unaffected, so
             | Viber and WhatsApp previews still work.
             |
             | Flip "Индексирай отделните страници на цветовете" in Настройки to
             | opt in; the sitemap follows the same switch.
             */
            'robots' => business()->indexesColorPages() ? null : 'noindex,follow',
            'schemas' => [
                $structuredData->color($color),
                $structuredData->breadcrumbs(array_filter([
                    ['name' => 'Начало', 'url' => route('home')],
                    ['name' => 'Цветове', 'url' => route('colors')],
                    $color->family
                        ? ['name' => $color->family->label(), 'url' => route('colors', ['family' => $color->family->value])]
                        : null,
                    ['name' => $color->name, 'url' => null],
                ])),
            ],
        ]);
    }
}
