<?php

namespace App\Http\Controllers;

use App\Enums\ColorBrightness;
use App\Enums\ColorFamily;
use App\Enums\ColorWarmth;
use App\Models\Color;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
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

    public function index(Request $request): View
    {
        // Coerced, not validated: a bad query string must render the clean page,
        // never a redirect and never a 500.
        $family = ColorFamily::tryFrom((string) $request->query('family', ''));
        $warmth = ColorWarmth::tryFrom((string) $request->query('warmth', ''));
        $brightness = ColorBrightness::tryFrom((int) $request->query('brightness', 0));
        $dusty = $request->boolean('dusty');
        $search = Str::limit(trim((string) $request->query('q', '')), 40, '');

        $isFiltered = $family || $warmth || $brightness || $dusty || $search !== '';

        $colors = Color::query()
            ->active()
            ->vitex()
            // Tight select: lab/categories/related_codes are never needed for a tile.
            ->select(['id', 'name', 'slug', 'hex_code', 'code', 'family', 'sort_order'])
            ->when($family, fn ($q) => $q->where('family', $family))
            ->when($warmth, fn ($q) => $q->where('warmth', $warmth))
            ->when($brightness, fn ($q) => $q->where('brightness', $brightness))
            ->when($dusty, fn ($q) => $q->where('is_dusty', true))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', $search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')))
            ->ordered()
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('pages.colors', [
            'curated' => Color::query()->active()->pato()->ordered()->get(),
            'colors' => $colors,
            'familyCounts' => Color::query()->active()->vitex()
                ->selectRaw('family, COUNT(*) as aggregate')
                ->groupBy('family')
                ->pluck('aggregate', 'family'),
            'filters' => [
                'family' => $family,
                'warmth' => $warmth,
                'brightness' => $brightness,
                'dusty' => $dusty,
                'q' => $search,
            ],
            'isFiltered' => $isFiltered,
            // Canonical carries the page number and nothing else. Facet
            // combinations are a large, low-value URL space, and unrecognised
            // params would otherwise mint an unbounded set of self-canonical
            // URLs that all render identical content.
            'canonical' => $this->canonicalUrl($colors->currentPage()),
            'robots' => $isFiltered ? 'noindex,follow' : null,
            'schemas' => [
                app(StructuredData::class)->breadcrumbs([
                    ['name' => 'Начало', 'url' => route('home')],
                    ['name' => 'Цветове', 'url' => route('colors')],
                ]),
            ],
        ]);
    }

    /** Clean catalogue URL for the given page — never carries facet params. */
    private function canonicalUrl(int $page): string
    {
        return $page > 1
            ? route('colors', ['page' => $page])
            : route('colors');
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
