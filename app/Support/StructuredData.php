<?php

namespace App\Support;

use App\Enums\TintPalette;
use App\Models\Color;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Builds the JSON-LD graphs emitted in <head>.
 *
 * Two rules run through everything here:
 *
 *  1. Nothing is invented. Every value comes from the settings table, and a
 *     block is omitted entirely rather than filled with a placeholder — an
 *     inaccurate address or phone number actively damages local ranking.
 *  2. No purchasable Offer. RATO takes no orders and no payments, so emitting
 *     price-bearing Offer/Product markup would advertise a transaction that
 *     cannot happen. Products are described, never priced, in schema.
 */
class StructuredData
{
    public function __construct(private readonly BusinessProfile $business) {}

    /** Stable @id so the graphs reference one another rather than duplicating. */
    private function businessId(): string
    {
        return url('/').'#business';
    }

    /**
     * The shop itself. HardwareStore is the closest schema.org type to
     * "строителни материали" and inherits from LocalBusiness.
     *
     * @return array<string, mixed>|null
     */
    public function localBusiness(): ?array
    {
        if (! $this->business->isComplete()) {
            return null;
        }

        $graph = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'HardwareStore',
            '@id' => $this->businessId(),
            'name' => $this->business->name(),
            'alternateName' => $this->business->alternateNames() ?: null,
            'legalName' => $this->business->legalName(),
            'taxID' => $this->business->companyId(),
            'vatID' => $this->business->vatNumber(),
            'description' => $this->business->description(),
            'url' => url('/'),
            'telephone' => $this->business->phoneForLinks(),
            'email' => $this->business->email(),
            'image' => Brand::url(Brand::SOCIAL) ?? Brand::url(Brand::FULL),
            'logo' => Brand::url(Brand::FULL) ?? Brand::url(Brand::MARK),
            'priceRange' => $this->business->priceRange(),
            // Bulgaria replaced the lev with the euro on 2026-01-01.
            'currenciesAccepted' => BusinessProfile::CURRENCY,
            'hasMap' => $this->business->googleBusinessUrl(),
            'address' => $this->postalAddress(),
            'geo' => $this->geo(),
            'openingHoursSpecification' => $this->openingHours(),
            'areaServed' => $this->areaServed(),
            'sameAs' => $this->business->socialUrls() ?: null,
            'makesOffer' => $this->tintingService(),
        ], fn ($value) => $value !== null && $value !== []);

        return $graph;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function postalAddress(): ?array
    {
        if (! $this->business->hasAddress()) {
            return null;
        }

        return array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $this->business->streetAddress(),
            'addressLocality' => $this->business->locality(),
            'postalCode' => $this->business->postalCode(),
            'addressRegion' => $this->business->region(),
            'addressCountry' => $this->business->country(),
        ], fn ($value) => $value !== null);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function geo(): ?array
    {
        if (! $this->business->hasGeo()) {
            return null;
        }

        return [
            '@type' => 'GeoCoordinates',
            'latitude' => $this->business->latitude(),
            'longitude' => $this->business->longitude(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function openingHours(): array
    {
        return $this->business->openingHours()
            ->reject(fn (array $day) => $day['closed'])
            ->map(fn (array $day, string $key) => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/'.BusinessProfile::DAYS[$key]['schema'],
                'opens' => $day['open'],
                'closes' => $day['close'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function areaServed(): ?array
    {
        $area = $this->business->areaServed();

        return $area === null ? null : [
            '@type' => 'Place',
            'name' => $area,
        ];
    }

    /**
     * The tinting service — the actual differentiator, and the thing an answer
     * engine should be able to state about RATO. Described, not priced.
     *
     * @return array<string, mixed>
     */
    private function tintingService(): array
    {
        return [
            '@type' => 'Offer',
            'itemOffered' => array_filter([
                '@type' => 'Service',
                'name' => 'Тониране на бои на място',
                'description' => 'Тониране на интериорни и фасадни бои по палитрите '
                    .collect(TintPalette::cases())->map->label()->implode(' и ')
                    .' в магазина, обикновено до 15 минути.',
                'serviceType' => 'Тониране на бои',
                'provider' => ['@id' => $this->businessId()],
                'areaServed' => $this->areaServed(),
            ], fn ($value) => $value !== null),
        ];
    }

    /**
     * The site, plus the catalogue search as a SearchAction. The target is a
     * real, working URL — /colors?q= filters by code or name.
     *
     * @return array<string, mixed>
     */
    public function website(): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'name' => $this->business->name(),
            // Google reads site names from here, alternates included.
            'alternateName' => $this->business->alternateNames() ?: null,
            'url' => url('/'),
            'inLanguage' => 'bg-BG',
            // Only reference the business graph when it is actually emitted,
            // otherwise this is a dangling @id.
            'publisher' => $this->business->isComplete()
                ? ['@id' => $this->businessId()]
                : null,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('colors').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ], fn ($value) => $value !== null);
    }

    /** schema.org page types a public page may declare through the layout. */
    public const PAGE_TYPES = ['WebPage', 'CollectionPage', 'ContactPage', 'ItemPage', 'AboutPage', 'FAQPage'];

    /**
     * The page itself, typed by purpose and tied into the graph: part of the
     * website, about the business.
     *
     * An answer engine that lands on a single page can then place it without
     * crawling the rest — "the contact page of that shop in София". An unknown
     * type degrades to plain WebPage rather than emitting an invalid one.
     *
     * @return array<string, mixed>
     */
    public function webPage(string $type, string $url, string $name, ?string $description = null): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => in_array($type, self::PAGE_TYPES, true) ? $type : 'WebPage',
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $name,
            'description' => filled($description) ? $description : null,
            'inLanguage' => 'bg-BG',
            'isPartOf' => ['@id' => url('/').'#website'],
            // Same guard as website(): never point at a graph that is not emitted.
            'about' => $this->business->isComplete() ? ['@id' => $this->businessId()] : null,
        ], fn ($value) => $value !== null);
    }

    /**
     * @param  array<int, array{name: string, url: ?string}>  $crumbs
     * @return array<string, mixed>|null
     */
    public function breadcrumbs(array $crumbs): ?array
    {
        if (count($crumbs) < 2) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)
                ->values()
                ->map(fn (array $crumb, int $i) => array_filter([
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'] ?? null,
                ], fn ($value) => $value !== null))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function faq(): ?array
    {
        $entries = $this->business->faq();

        if ($entries->isEmpty()) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entries->map(fn (array $entry) => [
                '@type' => 'Question',
                'name' => $entry['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $entry['answer'],
                ],
            ])->all(),
        ];
    }

    /**
     * The product range as a plain list of names.
     *
     * Deliberately an ItemList of names and not Product/Offer: the prices shown
     * on /offers are indicative "from" figures for an in-store conversation,
     * not purchasable offers.
     *
     * @param  Collection<int, Product>  $products
     * @return array<string, mixed>|null
     */
    public function productList($products): ?array
    {
        if ($products->isEmpty()) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Продукти и оферти',
            'itemListElement' => $products->values()
                ->map(fn ($product, int $i) => array_filter([
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $product->name,
                    'description' => $product->description,
                    // Each card carries its slug as an anchor, so an answer
                    // engine can cite the product rather than the whole page.
                    'url' => route('offers').'#'.$product->slug,
                ], fn ($value) => $value !== null))
                ->all(),
        ];
    }

    /**
     * A single paint shade, described as a Product without an Offer — it is a
     * catalogue entry the customer asks us to mix, not something on sale here.
     *
     * @return array<string, mixed>
     */
    public function color(Color $color): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $color->name,
            'sku' => $color->code,
            'color' => $color->hex_code,
            'description' => $color->description,
            'category' => $color->family?->label(),
            'brand' => $color->isImported()
                ? ['@type' => 'Brand', 'name' => 'Vitex']
                : ['@type' => 'Brand', 'name' => $this->business->name()],
        ], fn ($value) => $value !== null);
    }
}
