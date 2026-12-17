<?php

namespace App\Http\Controllers;

use App\Enums\ProductCategory;
use App\Models\Color;
use App\Models\Product;
use App\Models\SocialLink;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The entire public website.
 *
 * Every action is read-only: the public site never writes to the database.
 * Orders are recorded by an admin in Filament after the customer makes
 * contact through one of the channels listed on /order.
 */
class PublicPageController extends Controller
{
    public function home(): View
    {
        return view('pages.home', [
            'products' => Product::query()->active()->ordered()->limit(3)->get(),
            'socialLinks' => SocialLink::query()->active()->ordered()->limit(4)->get(),
        ]);
    }

    public function offers(): View
    {
        $products = Product::query()->active()->ordered()->get();

        return view('pages.offers', [
            'products' => $products,
            // One query, grouped in PHP. A product filed under both categories
            // is listed in both sections; one filed under neither goes to
            // "Други продукти" rather than dropping off the page.
            'sections' => collect(ProductCategory::cases())
                ->map(fn (ProductCategory $category) => [
                    'category' => $category,
                    'products' => $products->filter(fn (Product $product) => $product->isIn($category))->values(),
                ])
                ->filter(fn (array $section) => $section['products']->isNotEmpty())
                ->values(),
            'uncategorised' => $products->reject(fn (Product $product) => $product->hasCategory())->values(),
            'hasTintable' => $products->contains(fn (Product $product) => $product->isTintable()),
            // One count per palette. A single "global" count used to be shown
            // against both cards, which told visitors the Colorfull deck held
            // 1,320 shades instead of 696.
            'paletteCounts' => Color::query()->active()
                ->selectRaw('collection, COUNT(*) as aggregate')
                ->groupBy('collection')
                ->pluck('aggregate', 'collection'),
            // An ItemList of names, never Product/Offer with a price: the
            // figures shown are indicative "from" prices for an in-store
            // conversation, not purchasable offers.
            'schemas' => [
                app(StructuredData::class)->productList($products),
                $this->breadcrumbsTo('Продукти', 'offers'),
            ],
        ]);
    }

    /**
     * The social ordering gateway.
     *
     * An optional ?color= code (from a colour detail page) is folded into the
     * message so the customer does not have to retype it. An unknown or
     * malformed code degrades to the plain message — never a 404 or a 500.
     */
    public function order(Request $request): View
    {
        $message = trim((string) setting('default_order_message', ''));
        $color = $this->requestedColor($request);

        if ($color) {
            $message = $this->withColour($message, $color->displayLabel());
        }

        return view('pages.order', [
            'socialLinks' => SocialLink::query()->active()->ordered()->get(),
            'orderMessage' => $message,
            'selectedColor' => $color,
            'faq' => business()->faq(),
            // The one page that marks the FAQ up. /contact shows the same
            // questions, but duplicate FAQPage markup is exactly what Google
            // asks sites not to publish.
            'schemas' => [
                app(StructuredData::class)->faq(),
                $this->breadcrumbsTo('Поръчай', 'order'),
            ],
        ]);
    }

    /**
     * The shade a colour page sent the visitor here with, or null.
     *
     * ?shade= carries the slug and works for every palette. ?color= is the
     * older four-digit Global code, still honoured because those links are
     * already sitting in people's chats. Anything unknown degrades to the
     * plain message — never a 404, never a 500.
     */
    private function requestedColor(Request $request): ?Color
    {
        $slug = (string) $request->query('shade', '');

        if (preg_match('/^[a-z0-9-]{1,120}$/', $slug)) {
            return Color::query()->active()->where('slug', $slug)->first();
        }

        $code = (string) $request->query('color', '');

        return preg_match('/^\d{1,4}$/', $code)
            ? Color::query()->active()->vitex()->where('code', str_pad($code, 4, '0', STR_PAD_LEFT))->first()
            : null;
    }

    /**
     * Fills the template's empty "Цвят:" line rather than appending a second
     * one. Falls back to appending if the admin has reworded the template.
     */
    private function withColour(string $message, string $colour): string
    {
        $filled = preg_replace(
            '/^(\h*Цвят:)\h*$/mu',
            '$1 '.$colour,
            $message,
            1,
            $count
        );

        return $count > 0
            ? (string) $filled
            : trim($message."\n\nЦвят: ".$colour);
    }

    public function contact(): View
    {
        return view('pages.contact', [
            'socialLinks' => SocialLink::query()->active()->ordered()->get(),
            'faq' => business()->faq(),
            // FAQ markup lives on /order only; see order().
            'schemas' => [$this->breadcrumbsTo('Контакти', 'contact')],
        ]);
    }

    /**
     * Home → this page, for the top-level pages.
     *
     * @return array<string, mixed>|null
     */
    private function breadcrumbsTo(string $name, string $route): ?array
    {
        return app(StructuredData::class)->breadcrumbs([
            ['name' => 'Начало', 'url' => route('home')],
            ['name' => $name, 'url' => route($route)],
        ]);
    }
}
