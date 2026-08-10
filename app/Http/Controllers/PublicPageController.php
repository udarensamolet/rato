<?php

namespace App\Http\Controllers;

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
            // ->pato() is load-bearing: without it the strip backfills with
            // imported Vitex shades and their English names.
            'colors' => Color::query()->active()->pato()->ordered()->limit(8)->get(),
            'products' => Product::query()->active()->ordered()->limit(3)->get(),
            'socialLinks' => SocialLink::query()->active()->ordered()->limit(4)->get(),
        ]);
    }

    public function offers(): View
    {
        $products = Product::query()->active()->ordered()->get();

        return view('pages.offers', [
            'products' => $products,
            // An ItemList of names, never Product/Offer with a price: the
            // figures shown are indicative "from" prices for an in-store
            // conversation, not purchasable offers.
            'schemas' => [app(StructuredData::class)->productList($products)],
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
        $color = null;

        $code = (string) $request->query('color', '');

        if (preg_match('/^\d{1,4}$/', $code)) {
            $color = Color::query()
                ->active()
                ->vitex()
                ->where('code', str_pad($code, 4, '0', STR_PAD_LEFT))
                ->first();
        }

        if ($color) {
            $message = $this->withColour($message, 'Vitex '.$color->code.' — '.$color->name);
        }

        return view('pages.order', [
            'socialLinks' => SocialLink::query()->active()->ordered()->get(),
            'orderMessage' => $message,
            'selectedColor' => $color,
            'faq' => business()->faq(),
            'schemas' => [app(StructuredData::class)->faq()],
        ]);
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
            'schemas' => [app(StructuredData::class)->faq()],
        ]);
    }
}
