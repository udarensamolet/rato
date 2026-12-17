<?php

namespace Database\Seeders;

use App\Enums\SourcePlatform;
use App\Models\SocialLink;
use Illuminate\Database\Seeder;

/**
 * Ordering channels shown on /order.
 *
 * URLs are placeholders — replace them in the admin panel with the real
 * RATO accounts before launch.
 */
class SocialLinkSeeder extends Seeder
{
    public function run(): void
    {
        $links = [
            [
                'platform' => SourcePlatform::Viber,
                'label' => 'Viber',
                'url' => 'viber://chat?number=%2B359880000000',
                'icon' => 'viber',
                'sort_order' => 10,
                'is_active' => true,
            ],
            [
                'platform' => SourcePlatform::WhatsApp,
                'label' => 'WhatsApp',
                'url' => 'https://wa.me/359880000000',
                'icon' => 'whatsapp',
                'sort_order' => 20,
                'is_active' => true,
            ],
            [
                'platform' => SourcePlatform::Facebook,
                'label' => 'Facebook Messenger',
                'url' => 'https://m.me/pato',
                'icon' => 'facebook',
                'sort_order' => 30,
                'is_active' => true,
            ],
            [
                'platform' => SourcePlatform::Instagram,
                'label' => 'Instagram',
                'url' => 'https://instagram.com/pato',
                'icon' => 'instagram',
                'sort_order' => 40,
                'is_active' => true,
            ],
            [
                'platform' => SourcePlatform::Telegram,
                'label' => 'Telegram',
                'url' => 'https://t.me/pato',
                'icon' => 'telegram',
                'sort_order' => 50,
                'is_active' => true,
            ],
            [
                'platform' => SourcePlatform::Phone,
                'label' => 'Обаждане',
                'url' => 'tel:+359880000000',
                'icon' => 'phone',
                'sort_order' => 60,
                'is_active' => true,
            ],
            [
                'platform' => SourcePlatform::Email,
                'label' => 'Имейл',
                'url' => 'mailto:info@pato.bg?subject='.rawurlencode('Поръчка от сайта'),
                'icon' => 'email',
                'sort_order' => 70,
                'is_active' => true,
            ],
            // Kept inactive on purpose: proves /order filters correctly.
            [
                'platform' => SourcePlatform::Telegram,
                'label' => 'Стар Telegram профил',
                'url' => 'https://t.me/pato-old',
                'icon' => 'telegram',
                'sort_order' => 900,
                'is_active' => false,
            ],
        ];

        foreach ($links as $link) {
            SocialLink::updateOrCreate(
                ['label' => $link['label']],
                $link
            );
        }
    }
}
