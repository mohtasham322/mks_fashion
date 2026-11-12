<?php

namespace Database\Seeders;

use App\Models\Sequence;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Settings groups. JSON keys stay camelCase so the existing frontend JS can read them as-is.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        Setting::put('store', [
            'storeName' => 'MKS Fashion',
            'legalName' => '',
            'domain' => 'mksfashion.com',
            'tagline' => 'Your Design. Your Style. We Print It.',
            'brandLine' => 'Quality is our first priority',
            'currencySymbol' => 'Rs',
            'currencyCode' => 'PKR',
            'contact' => ['phone' => '', 'whatsapp' => '', 'email' => '', 'address' => '', 'hours' => ''],
            'social' => ['facebook' => '', 'instagram' => '', 'tiktok' => ''],
            'orderPrefix' => 'MKS-',
            'quotePrefix' => 'Q-',
            'quoteValidityDays' => 14,
            'lowStockThreshold' => 5,
            'requireArtworkApproval' => true,
            // Launch payment methods: cash on delivery + bank transfer only.
            'payments' => ['cod' => true, 'transfer' => true],
            // Shown at checkout / on the order page when "Bank transfer" is chosen. Placeholders.
            'bank' => [
                'accountTitle' => '[Account title]',
                'bankName' => '[Bank name]',
                'accountNumber' => '[Account number]',
                'iban' => '[IBAN]',
                'instructions' => 'Use your order number as the payment reference, then send the transfer receipt via WhatsApp or email.',
            ],
            'notifications' => ['newOrder' => true, 'newQuote' => true, 'artworkChange' => true],
            // Floating chat button — shows once contact.whatsapp is filled in (Admin → Settings).
            'whatsappButton' => ['enabled' => true, 'label' => 'Chat with us', 'message' => 'Hi MKS Fashion, I have a question about printing.'],
        ]);

        // When an item cannot be priced instantly it is flagged "Quote required".
        Setting::put('quote_rules', [
            'maxInstantQty' => 250,
            'quoteOnlyOptionIds' => [],
        ]);

        Setting::put('tax_note', 'Taxes, if applicable, are confirmed on the final invoice.');

        Setting::put('print_only', [
            'paths' => ['transfers' => true, 'meter' => true],
            'dimensionUnit' => 'cm',
            'transfers' => [
                'minQtyPerDesign' => 1,
                'qtyStep' => 1,
                'maxInstantQtyPerDesign' => 2000,
                'tierSet' => 'dtf',
            ],
            'meter' => [
                'minLength' => 0.5,
                'lengthStep' => 0.1,
                'allowDecimal' => true,
                'maxInstantLength' => 30,
                'tierSet' => 'meter',
                'arrangement' => [
                    'enabled' => true,
                    'label' => 'Artwork arrangement (our team builds the gang sheet)',
                    'flatFee' => 500,
                    'perDesignFee' => 50,
                ],
            ],
        ]);

        Setting::put('home', [
            'announcement' => [
                'enabled' => true,
                'text' => 'Single pieces and bulk orders welcome — build your design and see an indicative price instantly.',
                'linkText' => 'Start designing',
                'link' => '/customize',
            ],
            'hero' => [
                'eyebrow' => 'Custom T-shirt & DTF printing studio',
                'line1' => 'Your Design.',
                'line2' => 'Your Style.',
                'accent' => 'We Print It.',
                'lead' => 'Custom T-shirts, hoodies, polos and DTF transfers — printed from your artwork, one piece or a full bulk run.',
                'primaryLabel' => 'Start a custom design',
                'primaryLink' => '/customize',
                'secondaryLabel' => 'Shop ready designs',
                'secondaryLink' => '/c/ready-designs',
                'image' => 'studio-rack-tees.jpg',
            ],
            // Product slugs, in display order
            'featuredProducts' => [
                'classic-cotton-t-shirt', 'oversized-drop-shoulder-t-shirt', 'pullover-hoodie', 'dtf-transfers-by-quantity',
                'never-give-up-tee', 'explore-more-tee', 'staff-polo-shirt', 'dtf-printing-by-the-meter',
            ],
        ]);

        // Order/quote numbers continue from the demo data (MKS-1048, Q-2034 are the last seeded).
        Sequence::query()->updateOrCreate(['name' => 'order'], ['next_value' => 1049]);
        Sequence::query()->updateOrCreate(['name' => 'quote'], ['next_value' => 2035]);
    }
}
