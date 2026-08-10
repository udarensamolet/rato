<?php

namespace App\Http\Controllers;

use App\Models\Color;
use App\Models\Product;
use App\Support\BusinessProfile;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * Machine-facing endpoints: sitemap.xml, robots.txt and llms.txt.
 *
 * All GET, all read-only. Every absolute URL comes from APP_URL, so that must
 * be the real domain in production — see the deployment notes in the README.
 */
class SeoController extends Controller
{
    public function __construct(private readonly BusinessProfile $business) {}

    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => route('colors'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('offers'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('order'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('contact'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ];

        // Individual shades are noindex by default: they republish a
        // manufacturer catalogue and would bury five real pages under 1,300
        // near-duplicates. Listing them here would contradict that.
        if ($this->business->indexesColorPages()) {
            foreach (Color::query()->active()->ordered()->get() as $color) {
                $urls[] = [
                    'loc' => route('color', $color),
                    'lastmod' => $color->updated_at?->toAtomString(),
                    'priority' => '0.4',
                    'changefreq' => 'yearly',
                ];
            }
        }

        $lastContentChange = collect([
            Color::query()->active()->max('updated_at'),
            Product::query()->active()->max('updated_at'),
        ])->filter()->max();

        foreach ($urls as $i => $url) {
            $urls[$i]['lastmod'] ??= $lastContentChange
                ? Carbon::parse($lastContentChange)->toAtomString()
                : null;
        }

        return response()
            ->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        /*
         | Deliberately permissive.
         |
         | Filtered catalogue URLs and individual colour pages are handled with
         | meta robots noindex,follow — NOT with Disallow. Blocking them here
         | would stop crawlers fetching the page at all, so they would never
         | read the noindex, and the URLs could still be indexed without a
         | snippet from inbound links. Crawl, then obey the tag.
         */
        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            '# The admin panel is not for crawlers.',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ];

        return response(implode("\n", $lines))
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * A plain-language brief for answer engines.
     *
     * Follows the emerging llms.txt convention: a short, factual, link-bearing
     * summary an assistant can read instead of scraping the whole site. Every
     * fact is pulled from the same settings the pages use, so it cannot drift.
     */
    public function llms(): Response
    {
        $b = $this->business;

        $lines = ['# '.$b->name(), ''];

        if ($tagline = $b->tagline()) {
            $lines[] = '> '.$tagline;
            $lines[] = '';
        }

        $lines[] = $b->name().' е магазин за строителни материали в България. Основната услуга е '
            .'тониране на бои на място по каталога Vitex Global Collection — над 1300 нюанса, '
            .'обикновено готови до 15 минути.';
        $lines[] = '';

        $lines[] = '## Важно за поръчките';
        $lines[] = '';
        $lines[] = 'Сайтът е каталог, а не онлайн магазин. Няма количка, няма плащане онлайн и няма '
            .'регистрация. Поръчките се правят чрез съобщение във Viber, WhatsApp, Messenger, '
            .'Instagram или Telegram, по телефон, или на място в магазина.';
        $lines[] = '';

        $lines[] = '## Контакти';
        $lines[] = '';
        if ($phone = $b->phone()) {
            $lines[] = '- Телефон: '.$phone;
        }
        if ($email = $b->email()) {
            $lines[] = '- Имейл: '.$email;
        }
        if ($address = $b->addressLine()) {
            $lines[] = '- Адрес: '.$address;
        }
        if ($area = $b->areaServed()) {
            $lines[] = '- Обслужван район: '.$area;
        }
        $lines[] = '';

        if ($hours = $b->formattedHours()) {
            $lines[] = '## Работно време';
            $lines[] = '';
            foreach ($hours as $line) {
                $lines[] = '- '.$line;
            }
            if ($note = $b->hoursNote()) {
                $lines[] = '- '.$note;
            }
            $lines[] = '';
        }

        $lines[] = '## Страници';
        $lines[] = '';
        $lines[] = '- ['.$b->name().' — начало]('.route('home').'): кратко представяне и как се поръчва.';
        $lines[] = '- [Цветове]('.route('colors').'): каталог с нюансите за тониране, с търсене по код или име.';
        $lines[] = '- [Продукти и оферти]('.route('offers').'): бои, грундове, мазилки и лепила с ориентировъчни цени.';
        $lines[] = '- [Поръчай]('.route('order').'): каналите за връзка и готово съобщение за поръчка.';
        $lines[] = '- [Контакти]('.route('contact').'): телефон, адрес, работно време и карта.';
        $lines[] = '';

        if ($faq = $b->faq()) {
            $lines[] = '## Често задавани въпроси';
            $lines[] = '';
            foreach ($faq as $entry) {
                $lines[] = '### '.$entry['question'];
                $lines[] = '';
                $lines[] = $entry['answer'];
                $lines[] = '';
            }
        }

        return response(implode("\n", $lines))
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
