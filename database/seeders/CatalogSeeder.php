<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Colours, categories and products ported from frontend/assets/js/data/catalog.js.
 * ALL prices are placeholders for the MKS team to edit in the admin.
 */
class CatalogSeeder extends Seeder
{
    private const APPAREL_SIZES = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'];

    public function run(): void
    {
        $this->seedColors();
        $categories = $this->seedCategories();
        $colors = Color::pluck('id', 'code');

        foreach ($this->products() as $p) {
            $product = Product::create([
                'category_id' => $categories[$p['category']],
                'slug' => $p['slug'],
                'name' => $p['name'],
                'purchase_type' => $p['purchase_type'],
                'pricing_model' => $p['pricing_model'],
                'base_price' => $p['base_price'],
                'tier_set' => $p['tier_set'],
                'status' => 'active',
                'featured' => $p['featured'],
                'availability' => $p['availability'] ?? null,
                'graphic' => $p['graphic'] ?? null,
                'summary' => $p['summary'],
                'description' => $p['description'],
                'badges' => $p['badges'],
                'sizes' => $p['sizes'],
                'options' => $p['options'],
                'customization' => $p['customization'],
                'limits' => $p['limits'],
                'specs' => $p['specs'],
                'photos' => $p['photos'],
                'created_at' => Carbon::parse($p['created_at']),
                'updated_at' => Carbon::parse($p['created_at']),
            ]);

            $attach = [];
            foreach ($p['colors'] as $i => $code) {
                $attach[$colors[$code]] = ['sort' => $i];
            }
            $product->colors()->attach($attach);

            $inventory = $p['inventory'] ?? (isset($p['stock_base'])
                ? self::stock($p['colors'], $p['sizes'], $p['stock_base'])
                : []);

            foreach ($inventory as $key => $qty) {
                $product->inventory()->create(['variant_key' => $key, 'qty' => $qty]);
            }
        }
    }

    /**
     * Deterministic but varied sample stock — identical to catalog.js stock().
     *
     * @return array<string, int> "color|size" => qty
     */
    public static function stock(array $colors, array $sizes, int $base): array
    {
        $inv = [];
        foreach ($colors as $ci => $c) {
            foreach ($sizes as $si => $s) {
                $n = 8 + ($base + $ci * 7 + $si * 5) % 52;
                if (($ci * 3 + $si) % 17 === 9) {
                    $n = 0;
                } elseif (($ci * 5 + $si) % 13 === 6) {
                    $n = 2 + ($ci % 3);
                }
                $inv[$c.'|'.$s] = $n;
            }
        }

        return $inv;
    }

    private function seedColors(): void
    {
        $colors = [
            'white' => ['White', '#FFFFFF'],
            'black' => ['Black', '#1B1D1F'],
            'teal' => ['Deep Teal', '#0A4452'],
            'orange' => ['Orange', '#F36A1D'],
            'cream' => ['Cream', '#F3E6CF'],
            'navy' => ['Navy', '#1F2A44'],
            'maroon' => ['Maroon', '#5E1A24'],
            'red' => ['Red', '#B8262C'],
            'heather' => ['Heather Grey', '#9EA2A6'],
            'charcoal' => ['Charcoal', '#3E4246'],
            'bottle' => ['Bottle Green', '#1F4D36'],
            'olive' => ['Olive', '#4B5A31'],
            'seafoam' => ['Sea Green', '#5FA89A'],
            'rose' => ['Dusty Rose', '#C48B8F'],
            'royal' => ['Royal Blue', '#2447A0'],
            // Non-garment: transparent DTF film (transfer sheet mockups)
            'clear' => ['Clear film', '#D6EEF3'],
        ];

        $sort = 0;
        foreach ($colors as $code => [$name, $hex]) {
            Color::create(['code' => $code, 'name' => $name, 'hex' => $hex, 'sort' => $sort++]);
        }
    }

    /** @return array<string, int> slug => id */
    private function seedCategories(): array
    {
        $rows = [
            ['custom-t-shirts', 'Custom T-Shirts', 'shirt', 'custom', 1,
                'Your artwork printed on quality cotton tees — one piece or a full team run.',
                'Pick a tee, choose your colour and sizes, upload artwork and place it on the front, back, chest or sleeve. You get an indicative price straight away, and the MKS team checks your artwork before anything is printed.',
                ['kind' => 'tee', 'color' => 'white', 'graphic' => 'your-design']],
            ['dtf-printing', 'DTF Printing & Transfers', 'printer', 'custom', 2,
                'Prints only — DTF transfers / print stickers by quantity, or printing by the linear metre.',
                'Already have your own garments or products? Order prints only: DTF transfers / print stickers by the piece, or printing by the linear metre at a chosen roll width. No shirt, colour or size needed.',
                ['kind' => 'sheet', 'color' => 'clear', 'graphic' => 'gang']],
            ['hoodies-sweatshirts', 'Hoodies & Sweatshirts', 'layers', 'custom', 3,
                'Custom-printed hoodies and crewnecks for teams, events and merch.',
                'Heavier garments for colder months, merch drops and team kits. Front, back and sleeve print locations are available depending on the style.',
                ['kind' => 'hoodie', 'color' => 'charcoal', 'graphic' => 'your-design']],
            ['polos-uniforms', 'Polos & Uniforms', 'briefcase', 'custom', 4,
                'Branded polos for staff, schools and corporate teams.',
                'Add your logo to the chest, back or sleeve for a clean, professional uniform. Bulk pricing applies automatically as quantities grow.',
                ['kind' => 'polo', 'color' => 'navy', 'graphic' => 'your-design-chest']],
            ['ready-designs', 'Ready-to-Wear Designs', 'tag', 'standard', 5,
                'Printed designs from the MKS studio, ready to order by size.',
                'Stylish, modern round-neck tees for men and women, printed with MKS studio designs. Choose a colour and size and add to cart — no artwork needed.',
                ['kind' => 'tee', 'color' => 'black', 'graphic' => 'never-give-up']],
        ];

        $ids = [];
        foreach ($rows as [$slug, $name, $icon, $type, $sort, $summary, $intro, $mockup]) {
            $ids[$slug] = Category::create([
                'slug' => $slug, 'name' => $name, 'icon' => $icon, 'purchase_type' => $type,
                'sort' => $sort, 'status' => 'active', 'summary' => $summary, 'intro' => $intro, 'mockup' => $mockup,
            ])->id;
        }

        return $ids;
    }

    /** [[id, label, priceDelta], …] → [{id, label, priceDelta}, …] */
    private static function optionValues(array $values): array
    {
        return array_map(fn ($v) => ['id' => $v[0], 'label' => $v[1], 'priceDelta' => $v[2]], $values);
    }

    /** @return list<array<string, mixed>> */
    private function products(): array
    {
        $apparel = self::APPAREL_SIZES;

        return [
            /* ---------------- Custom apparel ---------------- */
            [
                'slug' => 'classic-cotton-t-shirt', 'name' => 'Classic Cotton T-Shirt',
                'category' => 'custom-t-shirts', 'purchase_type' => 'custom', 'pricing_model' => 'garment',
                'base_price' => 950, 'tier_set' => 'apparel', 'featured' => true, 'created_at' => '2026-08-02',
                'summary' => 'Everyday round-neck tee, printed with your design. Great for events, teams and gifts.',
                'description' => 'A soft, breathable round-neck tee that takes prints well on both light and dark colours. Choose where your artwork goes, mix sizes in one order, and see an indicative price as you build.',
                'badges' => ['Most popular'],
                'colors' => ['white', 'black', 'teal', 'orange', 'cream', 'navy', 'maroon', 'heather', 'bottle'],
                'sizes' => $apparel,
                'options' => [['id' => 'fabric', 'label' => 'Fabric weight', 'values' => self::optionValues([
                    ['regular', 'Regular cotton', 0], ['heavy', 'Heavyweight cotton', 180]])]],
                'customization' => ['mode' => 'garment', 'mockup' => 'tee', 'areas' => ['front', 'back', 'left-chest', 'left-sleeve', 'right-sleeve'], 'methods' => ['dtf', 'screen']],
                'limits' => ['min' => 1, 'bulkFrom' => 12],
                'stock_base' => 30,
                'specs' => [
                    ['Fabric', 'Cotton jersey (weight options above) — placeholder spec, confirm with supplier'],
                    ['Fit', 'Regular, round neck'],
                    ['Print methods', 'DTF, screen printing (bulk)'],
                    ['Print locations', 'Front, back, left chest, sleeves'],
                    ['Care', 'Wash inside out, cool wash, do not iron directly on the print'],
                ],
                'photos' => ['dtf-heat-press.jpg', 'studio-rack-tees.jpg'],
            ],
            [
                'slug' => 'oversized-drop-shoulder-t-shirt', 'name' => 'Oversized Drop-Shoulder Tee',
                'category' => 'custom-t-shirts', 'purchase_type' => 'custom', 'pricing_model' => 'garment',
                'base_price' => 1250, 'tier_set' => 'apparel', 'featured' => true, 'created_at' => '2026-08-20',
                'summary' => 'Relaxed, drop-shoulder streetwear fit with room for big back prints.',
                'description' => 'A roomy streetwear silhouette with dropped shoulders. The larger print area suits bold typography and full-back artwork.',
                'badges' => ['Streetwear fit'],
                'colors' => ['black', 'white', 'cream', 'charcoal', 'olive', 'maroon'],
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'options' => [],
                'customization' => ['mode' => 'garment', 'mockup' => 'tee', 'areas' => ['front', 'back', 'left-chest'], 'methods' => ['dtf', 'screen']],
                'limits' => ['min' => 1, 'bulkFrom' => 12],
                'stock_base' => 22,
                'specs' => [['Fit', 'Oversized, drop shoulder'], ['Print methods', 'DTF, screen printing (bulk)'], ['Print locations', 'Front, back, left chest']],
                'photos' => ['studio-rack-tees.jpg'],
            ],
            [
                'slug' => 'kids-cotton-t-shirt', 'name' => 'Kids Cotton T-Shirt',
                'category' => 'custom-t-shirts', 'purchase_type' => 'custom', 'pricing_model' => 'garment',
                'base_price' => 750, 'tier_set' => 'apparel', 'featured' => false, 'created_at' => '2026-07-11',
                'summary' => 'Soft tees for school events, birthdays and family matching sets.',
                'description' => 'Children’s sizes in bright and classic colours. Popular for school events, birthdays and family sets.',
                'badges' => [],
                'colors' => ['white', 'orange', 'royal', 'red', 'black'],
                'sizes' => ['2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-11Y', '12-13Y'],
                'options' => [],
                'customization' => ['mode' => 'garment', 'mockup' => 'tee', 'areas' => ['front', 'back'], 'methods' => ['dtf']],
                'limits' => ['min' => 1, 'bulkFrom' => 12],
                'stock_base' => 18,
                'specs' => [['Fabric', 'Soft cotton — placeholder spec'], ['Print methods', 'DTF'], ['Print locations', 'Front, back']],
                'photos' => [],
            ],
            [
                'slug' => 'pullover-hoodie', 'name' => 'Pullover Hoodie',
                'category' => 'hoodies-sweatshirts', 'purchase_type' => 'custom', 'pricing_model' => 'garment',
                'base_price' => 2800, 'tier_set' => 'apparel', 'featured' => true, 'created_at' => '2026-08-28',
                'summary' => 'Fleece-lined hoodie with kangaroo pocket — ideal for merch and teams.',
                'description' => 'A warm pullover hoodie with a kangaroo pocket and drawstring hood. Print on the chest, full back or sleeve.',
                'badges' => ['Season pick'],
                'colors' => ['black', 'charcoal', 'navy', 'maroon', 'heather', 'cream'],
                'sizes' => ['S', 'M', 'L', 'XL', '2XL', '3XL'],
                'options' => [],
                'customization' => ['mode' => 'garment', 'mockup' => 'hoodie', 'areas' => ['front', 'back', 'left-sleeve', 'right-sleeve'], 'methods' => ['dtf', 'screen']],
                'limits' => ['min' => 1, 'bulkFrom' => 10],
                'stock_base' => 12,
                'specs' => [['Fabric', 'Cotton-blend fleece — placeholder spec'], ['Features', 'Kangaroo pocket, drawstring hood, ribbed cuffs'], ['Print locations', 'Front, back, sleeves']],
                'photos' => [],
            ],
            [
                'slug' => 'crewneck-sweatshirt', 'name' => 'Crewneck Sweatshirt',
                'category' => 'hoodies-sweatshirts', 'purchase_type' => 'custom', 'pricing_model' => 'garment',
                'base_price' => 2300, 'tier_set' => 'apparel', 'featured' => false, 'created_at' => '2026-06-30',
                'summary' => 'Clean crewneck sweatshirt for everyday branded wear.',
                'description' => 'A comfortable crewneck with ribbed trims. Works well with chest logos and bold back prints.',
                'badges' => [],
                'colors' => ['heather', 'black', 'navy', 'cream', 'bottle'],
                'sizes' => ['S', 'M', 'L', 'XL', '2XL'],
                'options' => [],
                'customization' => ['mode' => 'garment', 'mockup' => 'sweatshirt', 'areas' => ['front', 'back', 'left-chest'], 'methods' => ['dtf']],
                'limits' => ['min' => 1, 'bulkFrom' => 10],
                'stock_base' => 9,
                'specs' => [['Fabric', 'Cotton-blend fleece — placeholder spec'], ['Print locations', 'Front, back, left chest']],
                'photos' => [],
            ],
            [
                'slug' => 'staff-polo-shirt', 'name' => 'Staff Polo Shirt',
                'category' => 'polos-uniforms', 'purchase_type' => 'custom', 'pricing_model' => 'garment',
                'base_price' => 1650, 'tier_set' => 'apparel', 'featured' => true, 'created_at' => '2026-07-25',
                'summary' => 'Collared polo for uniforms, with your logo on the chest or back.',
                'description' => 'A smart pique polo for staff uniforms, schools and corporate events. Most customers add a chest logo and optional back print.',
                'badges' => ['For teams'],
                'colors' => ['navy', 'white', 'black', 'teal', 'maroon', 'royal'],
                'sizes' => ['S', 'M', 'L', 'XL', '2XL', '3XL'],
                'options' => [],
                'customization' => ['mode' => 'garment', 'mockup' => 'polo', 'areas' => ['left-chest', 'back', 'left-sleeve'], 'methods' => ['dtf']],
                'limits' => ['min' => 1, 'bulkFrom' => 10],
                'stock_base' => 26,
                'specs' => [['Fabric', 'Pique knit — placeholder spec'], ['Features', 'Two-button placket, ribbed collar'], ['Print locations', 'Left chest, back, sleeve']],
                'photos' => [],
            ],

            /* ---------------- DTF (print only — pricing lives in print services) ---------------- */
            [
                'slug' => 'dtf-transfers-by-quantity', 'name' => 'DTF Transfers / Print Stickers — By Quantity',
                'category' => 'dtf-printing', 'purchase_type' => 'custom', 'pricing_model' => 'print-qty',
                'base_price' => 0, 'tier_set' => 'dtf', 'featured' => true, 'created_at' => '2026-08-10',
                'availability' => 'made_to_order',
                'summary' => 'Prints only, no garment: upload your artwork and order transfers or print stickers by the piece.',
                'description' => 'For manufacturers, brands and makers who press their own garments or products. Upload each design, enter its print width and height, and choose how many pieces you need. Each design is priced by size band, with quantity discounts per design. DTF heat transfers are not self-adhesive; choose the UV DTF print sticker material when you need peel-and-stick prints.',
                'badges' => ['Print only'],
                'colors' => [], 'sizes' => [], 'options' => [],
                'customization' => ['mode' => 'transfers', 'mockup' => 'sheet', 'areas' => [], 'methods' => ['dtf']],
                'limits' => ['min' => 1, 'bulkFrom' => 25],
                'inventory' => [],
                'specs' => [['Unit', 'Pieces (per design)'], ['Output', 'Printed DTF transfers, ready to press — or UV DTF print stickers where selected'], ['Sizes', 'Priced by size band — enter your exact print size'], ['Files accepted', 'PNG with transparent background (recommended), PDF, SVG, AI'], ['Pressing', 'Pressing guide provided — settings to be confirmed by MKS team']],
                'photos' => ['dtf-printer-studio.jpg', 'dtf-heat-press.jpg'],
            ],
            [
                'slug' => 'dtf-printing-by-the-meter', 'name' => 'DTF Printing by the Metre',
                'category' => 'dtf-printing', 'purchase_type' => 'custom', 'pricing_model' => 'print-meter',
                'base_price' => 0, 'tier_set' => 'meter', 'featured' => true, 'created_at' => '2026-08-12',
                'availability' => 'made_to_order',
                'summary' => 'Prints only, ordered in linear metres at a chosen roll width — send a gang sheet or individual designs.',
                'description' => 'Order printing by length. A linear metre is one metre of roll length at the roll width you choose — it is not a square metre. Upload a ready gang sheet and the length you need, or upload individual designs with their sizes and copies and our team will arrange them (layout review) before confirming the length and price.',
                'badges' => ['Print only', 'Best value'],
                'colors' => [], 'sizes' => [], 'options' => [],
                'customization' => ['mode' => 'meter', 'mockup' => 'sheet', 'areas' => [], 'methods' => ['dtf']],
                'limits' => ['min' => 1, 'bulkFrom' => 5],
                'inventory' => [],
                'specs' => [['Unit', 'Linear metres (length at the chosen roll width)'], ['Roll widths', 'Configured by MKS — shown in the builder (placeholder values)'], ['Artwork', 'Prepared gang sheet at full size, or individual designs for arrangement'], ['Layout', 'Individual designs always get a layout review before pricing is final']],
                'photos' => ['dtf-printer-studio.jpg'],
            ],

            /* ---------------- Ready-to-wear designs (standard) ---------------- */
            $this->readyTee('never-give-up-tee', '“Never Give Up” Typography Tee', 1450, true, '2026-09-01', 'never-give-up',
                'Bold typography print from the MKS studio. Created for champions.',
                'Round-neck tee printed with the “Never Give Up” typography design. Available in the colours below; choose your size and add to cart.',
                ['New'], ['black', 'maroon', 'navy'], ['S', 'M', 'L', 'XL', '2XL'], 14,
                [['Design', 'MKS studio typography print'], ['Fit', 'Regular, round neck'], ['Print', 'DTF']], ['ready-design-tees.jpg']),
            $this->readyTee('break-rules-tee', '“Break Rules” Graphic Tee', 1450, false, '2026-08-24', 'break-rules',
                'Distressed statement print on a round-neck tee.',
                'A distressed “Break Rules” statement print. Pick your colour and size.',
                [], ['red', 'black'], ['S', 'M', 'L', 'XL', '2XL'], 7,
                [['Design', 'MKS studio statement print'], ['Fit', 'Regular, round neck']], ['ready-design-tees.jpg']),
            $this->readyTee('next-generation-tee', '“We Are Next Generation” Tee', 1450, false, '2026-08-18', 'next-gen',
                'Orange outline type with a handwritten accent.',
                'A modern outline-type design in orange with a script accent. Round-neck tee.',
                [], ['black', 'charcoal'], ['S', 'M', 'L', 'XL'], 3,
                [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck']], ['ready-design-tees.jpg']),
            $this->readyTee('surf-breaking-waves-tee', '“Surf — Breaking Waves” Tee', 1350, false, '2026-07-28', 'surf',
                'Summer brush-circle print in orange and white.',
                'Brush-stroke circle with bold “SURF” lettering. A relaxed summer design.',
                [], ['seafoam', 'white', 'navy'], ['S', 'M', 'L', 'XL', '2XL'], 21,
                [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck']], ['ready-design-tees.jpg']),
            $this->readyTee('run-faster-tee', '“Run Faster” Athletic Tee', 1350, false, '2026-07-14', 'run-faster',
                'Circular athletic badge print — increase your speed.',
                'Circular badge-style athletic print. Good for running clubs and gym wear.',
                [], ['rose', 'heather', 'white'], ['XS', 'S', 'M', 'L', 'XL'], 11,
                [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck']], ['ready-design-tees.jpg']),
            $this->readyTee('explore-more-tee', '“Explore More” Mountain Tee', 1450, true, '2026-09-10', 'explore',
                'Mountain-and-sun outdoor print. Adventure lives here.',
                'An outdoor-inspired mountain design with an orange sun. Round-neck tee.',
                ['New'], ['orange', 'black', 'cream'], ['S', 'M', 'L', 'XL', '2XL'], 25,
                [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck'], ['Print', 'DTF']], ['studio-rack-tees.jpg', 'dtf-heat-press.jpg']),
            $this->readyTee('good-vibes-tee', '“Good Vibes” Palm Tee', 1350, false, '2026-09-05', 'good-vibes',
                'Palm trees and a big orange sun — better days ahead.',
                'Palm silhouettes, orange sun and bold “Good Vibes” type.',
                [], ['white', 'cream'], ['S', 'M', 'L', 'XL', '2XL'], 0,
                [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck']], ['studio-rack-tees.jpg']),
            $this->readyTee('plain-cotton-t-shirt', 'Plain Cotton T-Shirt (Blank)', 750, false, '2026-06-10', null,
                'Unprinted blanks for your own pressing — bulk friendly.',
                'Plain round-neck tees without print. Useful with our DTF transfers if you press your own garments.',
                ['Bulk friendly'], ['white', 'black', 'navy', 'heather', 'maroon', 'bottle', 'orange'], $apparel, 40,
                [['Fabric', 'Cotton jersey — placeholder spec'], ['Print', 'None (blank)']], [], bulkFrom: 24),
        ];
    }

    private function readyTee(
        string $slug, string $name, int $price, bool $featured, string $createdAt, ?string $graphic,
        string $summary, string $description, array $badges, array $colors, array $sizes, int $stockBase,
        array $specs, array $photos, int $bulkFrom = 12,
    ): array {
        return [
            'slug' => $slug, 'name' => $name,
            'category' => 'ready-designs', 'purchase_type' => 'standard', 'pricing_model' => 'garment',
            'base_price' => $price, 'tier_set' => 'apparel', 'featured' => $featured, 'created_at' => $createdAt,
            'graphic' => $graphic, 'summary' => $summary, 'description' => $description, 'badges' => $badges,
            'colors' => $colors, 'sizes' => $sizes, 'options' => [], 'customization' => null,
            'limits' => ['min' => 1, 'bulkFrom' => $bulkFrom],
            'stock_base' => $stockBase, 'specs' => $specs, 'photos' => $photos,
        ];
    }
}
