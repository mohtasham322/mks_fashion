<?php

namespace Database\Seeders;

use App\Enums\OrderType;
use App\Models\ArtworkFile;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use Database\Seeders\Support\DemoArtwork;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo operational data ported from frontend/assets/js/data/sample-records.js:
 * customers, orders (hand-written + generated history), artwork, quotes, discounts.
 * Dates are relative to "now", exactly like the prototype. ALL of this is sample content.
 *
 * Demo customer login: sana.demo@example.com / password
 */
class DemoSeeder extends Seeder
{
    /** Prototype product id → slug */
    private const PRODUCTS = [
        'p-classic-tee' => 'classic-cotton-t-shirt',
        'p-oversized-tee' => 'oversized-drop-shoulder-t-shirt',
        'p-kids-tee' => 'kids-cotton-t-shirt',
        'p-pullover-hoodie' => 'pullover-hoodie',
        'p-crew-sweatshirt' => 'crewneck-sweatshirt',
        'p-staff-polo' => 'staff-polo-shirt',
        'p-dtf-transfer' => 'dtf-transfers-by-quantity',
        'p-dtf-gang' => 'dtf-printing-by-the-meter',
        'p-never-give-up' => 'never-give-up-tee',
        'p-break-rules' => 'break-rules-tee',
        'p-next-gen' => 'next-generation-tee',
        'p-surf' => 'surf-breaking-waves-tee',
        'p-run-faster' => 'run-faster-tee',
        'p-explore' => 'explore-more-tee',
        'p-good-vibes' => 'good-vibes-tee',
        'p-blank-tee' => 'plain-cotton-t-shirt',
    ];

    /** @var array<string, User> */
    private array $customers = [];

    /** @var array<string, Product> */
    private array $products = [];

    /** @var array<string, Order> */
    private array $orders = [];

    /** @var array<string, OrderItem> */
    private array $items = [];

    /** @var array<string, string> art key => private disk path */
    private array $art = [];

    public function run(): void
    {
        $this->art = DemoArtwork::store();
        $this->products = Product::whereIn('slug', self::PRODUCTS)->get()->keyBy('slug')->all();

        $this->seedCustomers();
        $this->seedDiscounts();
        $this->seedHandWrittenOrders();
        $this->seedGeneratedOrders();
        $this->seedArtwork();
        $this->seedQuotes();
    }

    /* ======================================================================
     * Helpers
     * ==================================================================== */

    private static function daysAgo(int $d, ?int $h = null): Carbon
    {
        return now()->subDays($d)->setTime($h ?? 11, ($d * 17) % 60, 0);
    }

    private static function daysAhead(int $d): Carbon
    {
        return today()->addDays($d);
    }

    private function product(string $protoId): Product
    {
        return $this->products[self::PRODUCTS[$protoId]];
    }

    private function contact(string $cid): array
    {
        $c = $this->customers[$cid];

        return ['name' => $c->name, 'email' => $c->email, 'phone' => $c->phone];
    }

    private function ship(string $cid): array
    {
        $c = $this->customers[$cid];

        return ['address' => $c->address, 'city' => $c->city, 'postcode' => $c->postcode, 'country' => 'Pakistan'];
    }

    /** @param list<array{0: string, 1: Carbon, 2?: string, 3?: string}> $rows [status, at, by, note] */
    private function history(Model $subject, array $rows): void
    {
        foreach ($rows as $row) {
            $subject->histories()->create([
                'status' => $row[0],
                'created_at' => $row[1],
                'actor_name' => $row[2] ?? 'System',
                'note' => $row[3] ?? null,
            ]);
        }
    }

    /** @param list<array{0: string, 1: Carbon, 2: string}> $rows [by, at, text] */
    private function notes(Model $subject, array $rows): void
    {
        foreach ($rows as [$by, $at, $text]) {
            $subject->internalNotes()->create([
                'author_name' => $by, 'body' => $text, 'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }

    /* ======================================================================
     * Customers & discounts
     * ==================================================================== */

    private function seedCustomers(): void
    {
        $rows = [
            ['c-demo', 'Sana Malik', 'sana.demo@example.com', '0300 0000000', '', 'Karachi', 'House 00, Sample Street', '75500', 160, true, 'Demo account used on the storefront.', ['Repeat']],
            ['c-bilal', 'Bilal Ahmed', 'bilal.sample@example.com', '0300 0000001', 'Riverside Run Club (sample)', 'Lahore', 'Sample address', '54000', 120, false, 'Organises seasonal races. Prefers WhatsApp.', ['Bulk', 'Club']],
            ['c-hira', 'Hira Qureshi', 'hira.sample@example.com', '0300 0000002', 'Brightpath School (sample)', 'Karachi', 'Sample address', '75300', 90, true, 'Annual sports day shirts.', ['School', 'Bulk']],
            ['c-omar', 'Omar Farooq', 'omar.sample@example.com', '0300 0000003', 'Noor Café (sample)', 'Islamabad', 'Sample address', '44000', 60, false, 'Staff polos, reorders quarterly.', ['Uniforms']],
            ['c-zainab', 'Zainab Hussain', 'zainab.sample@example.com', '0300 0000004', '', 'Karachi', 'Sample address', '75600', 35, true, '', []],
            ['c-daniyal', 'Daniyal Sheikh', 'daniyal.sample@example.com', '0300 0000005', 'Falcons Cricket Club (sample)', 'Hyderabad', 'Sample address', '71000', 22, false, '', ['Club']],
            ['c-ayaan', 'Ayaan Raza', 'ayaan.sample@example.com', '0300 0000006', 'Loop Studio (sample)', 'Lahore', 'Sample address', '54600', 12, true, '', ['Startup']],
        ];

        foreach ($rows as [$key, $name, $email, $phone, $company, $city, $address, $postcode, $days, $marketing, $notes, $tags]) {
            $user = new User([
                'name' => $name, 'email' => $email, 'phone' => $phone, 'company' => $company ?: null,
                'city' => $city, 'address' => $address, 'postcode' => $postcode, 'marketing_opt_in' => $marketing,
                // Only the demo customer can sign in; the others behave like guest-created customers.
                'password' => $key === 'c-demo' ? 'password' : null,
            ]);
            $user->forceFill([
                'notes' => $notes ?: null,
                'tags' => $tags,
                'email_verified_at' => $key === 'c-demo' ? now() : null,
                'created_at' => self::daysAgo($days),
                'updated_at' => self::daysAgo($days),
            ])->save();

            $this->customers[$key] = $user;
        }
    }

    private function seedDiscounts(): void
    {
        $rows = [
            ['WELCOME10', '10% off a first order (sample)', 'percent', 10, 2000, true, 60, 14, 200],
            ['BULK500', 'Rs 500 off orders over Rs 15,000 (sample)', 'fixed', 500, 15000, true, 90, 6, null],
            ['SUMMER15', 'Seasonal promo (sample, expired)', 'percent', 15, 0, false, -20, 41, 100],
        ];
        foreach ($rows as [$code, $desc, $type, $value, $min, $active, $expiresIn, $used, $limit]) {
            Discount::create([
                'code' => $code, 'description' => $desc, 'type' => $type, 'value' => $value,
                'min_subtotal' => $min, 'active' => $active, 'expires_at' => self::daysAhead($expiresIn),
                'usage_count' => $used, 'usage_limit' => $limit,
            ]);
        }
    }

    /* ======================================================================
     * Orders
     * ==================================================================== */

    /**
     * Create an order from a prototype-shaped array.
     * Items use either a full `config` (print-only lines) or the top-level
     * color/options/sizes/areas/method fields (garments).
     */
    private function makeOrder(array $o): Order
    {
        $cid = $o['customer'];
        $order = new Order([
            'number' => $o['number'],
            'user_id' => $this->customers[$cid]->id,
            'status' => $o['status'],
            'payment_status' => $o['paymentStatus'],
            'payment_method' => $o['paymentMethod'],
            'shipping_method' => $o['shippingMethod'],
            'contact' => $this->contact($cid),
            'shipping_address' => $this->ship($cid),
            'subtotal' => $o['totals'][0],
            'discount_total' => $o['totals'][1],
            'shipping_total' => $o['totals'][2],
            'total' => $o['totals'][3],
            'coupon_code' => $o['coupon'] ?? null,
            'customer_note' => ($o['note'] ?? '') ?: null,
        ]);
        $order->created_at = $o['createdAt'];
        $order->updated_at = $o['createdAt'];
        $order->save();

        foreach ($o['items'] as $sort => $i) {
            $product = $this->product($i['product']);
            $orderType = $i['orderType'] ?? ($i['purchaseType'] === 'standard' ? OrderType::Standard->value : OrderType::Custom->value);

            $config = $i['config'] ?? array_filter([
                'color' => $i['color'] ?? null,
                'options' => $i['options'] ?? [],
                'sizes' => $i['sizes'] ?? null,
                'qty' => empty($i['sizes']) ? $i['qty'] : null,
                'areas' => $i['areas'] ?? null,
                'method' => $i['method'] ?? null,
                'personalization' => $i['personalization'] ?? null,
            ], fn ($v) => $v !== null);

            $item = $order->items()->create([
                'product_id' => $product->id,
                'name' => $i['name'] ?? $product->name,
                'purchase_type' => $i['purchaseType'],
                'order_type' => $orderType,
                'unit' => $i['unit'] ?? OrderType::from($orderType)->unit(),
                'qty' => $i['qty'],
                'config' => $config,
                'breakdown' => $i['breakdown'] ?? null,
                'unit_price' => $i['unitPrice'],
                'line_total' => $i['lineTotal'],
                'requires_artwork_approval' => $i['requiresArtworkApproval'],
                'mockup' => $i['mockup'] ?? null,
                'sort' => $sort,
                'created_at' => $o['createdAt'],
                'updated_at' => $o['createdAt'],
            ]);

            if (isset($i['id'])) {
                $this->items[$i['id']] = $item;
            }
        }

        $this->history($order, $o['history']);
        $this->notes($order, $o['internalNotes'] ?? []);
        $this->orders[$o['id']] = $order;

        return $order;
    }

    private function seedHandWrittenOrders(): void
    {
        $d = fn (int $days, ?int $h = null) => self::daysAgo($days, $h);
        $dtfTransfer = 'DTF Transfers / Print Stickers — By Quantity';

        $orders = [
            [
                'id' => 'o-1048', 'number' => 'MKS-1048', 'customer' => 'c-demo', 'createdAt' => $d(2, 15),
                'status' => 'confirmed', 'paymentStatus' => 'cod', 'paymentMethod' => 'cod', 'shippingMethod' => 'standard',
                'items' => [[
                    'id' => 'oi-1048-1', 'product' => 'p-classic-tee', 'purchaseType' => 'custom',
                    'color' => 'orange', 'options' => ['fabric' => 'regular'], 'sizes' => ['S' => 2, 'M' => 4, 'L' => 4, 'XL' => 2], 'qty' => 12,
                    'areas' => ['front', 'back'], 'method' => 'dtf', 'unitPrice' => 1701, 'lineTotal' => 20412, 'requiresArtworkApproval' => true,
                    'mockup' => ['kind' => 'tee', 'color' => 'orange', 'art' => 'family'],
                ]],
                'totals' => [20412, 0, 250, 20662],
                'note' => 'Family reunion shirts. Please keep the text large on the back.',
                'history' => [['pending_review', $d(2, 15), 'Customer'], ['confirmed', $d(1, 10), 'Hamza (sample staff)', 'Confirmed; proof sent for front design.']],
            ],
            [
                'id' => 'o-1043', 'number' => 'MKS-1043', 'customer' => 'c-demo', 'createdAt' => $d(9, 12),
                'status' => 'in_production', 'paymentStatus' => 'transfer_pending', 'paymentMethod' => 'transfer', 'shippingMethod' => 'express',
                'items' => [
                    ['id' => 'oi-1043-1', 'product' => 'p-explore', 'purchaseType' => 'standard', 'color' => 'orange', 'options' => [], 'sizes' => ['M' => 1], 'qty' => 1,
                        'unitPrice' => 1450, 'lineTotal' => 1450, 'requiresArtworkApproval' => false, 'mockup' => ['kind' => 'tee', 'color' => 'orange', 'graphic' => 'explore']],
                    ['id' => 'oi-1043-2', 'product' => 'p-dtf-transfer', 'name' => $dtfTransfer, 'purchaseType' => 'custom', 'orderType' => 'transfer', 'unit' => 'pcs',
                        'config' => ['material' => 'dtf-film', 'design' => ['name' => 'Loop logo — full front', 'ref' => 'LOOP-FF', 'width' => 21, 'height' => 29.7, 'unit' => 'cm'], 'qty' => 20],
                        'qty' => 20, 'unitPrice' => 260, 'lineTotal' => 5200,
                        'breakdown' => ['lines' => [['label' => '20 pcs × Rs 260', 'amount' => 5200]], 'tierDiscount' => 0, 'setupFees' => 0],
                        'requiresArtworkApproval' => true, 'mockup' => ['kind' => 'sheet', 'color' => 'clear', 'art' => 'startup']],
                ],
                'totals' => [6650, 0, 600, 7250],
                'internalNotes' => [['Areeba (sample staff)', $d(7, 16), 'Transfers queued on printer 1.']],
                'history' => [['pending_review', $d(9, 12), 'Customer'], ['confirmed', $d(8, 10), 'System'], ['in_production', $d(6, 9), 'Areeba (sample staff)', 'Artwork approved by customer.']],
            ],
            [
                'id' => 'o-1031', 'number' => 'MKS-1031', 'customer' => 'c-demo', 'createdAt' => $d(34, 11),
                'status' => 'delivered', 'paymentStatus' => 'paid', 'paymentMethod' => 'cod', 'shippingMethod' => 'standard',
                'items' => [
                    ['id' => 'oi-1031-1', 'product' => 'p-never-give-up', 'purchaseType' => 'standard', 'color' => 'black', 'options' => [], 'sizes' => ['L' => 2], 'qty' => 2,
                        'unitPrice' => 1450, 'lineTotal' => 2900, 'requiresArtworkApproval' => false, 'mockup' => ['kind' => 'tee', 'color' => 'black', 'graphic' => 'never-give-up']],
                    ['id' => 'oi-1031-2', 'product' => 'p-staff-polo', 'purchaseType' => 'custom', 'color' => 'navy', 'options' => [],
                        'sizes' => ['M' => 2, 'L' => 1], 'qty' => 3, 'areas' => ['left-chest'], 'method' => 'dtf',
                        'unitPrice' => 1870, 'lineTotal' => 5610, 'requiresArtworkApproval' => true,
                        'mockup' => ['kind' => 'polo', 'color' => 'navy', 'art' => 'cafe']],
                ],
                'totals' => [8510, 851, 250, 7909], 'coupon' => 'WELCOME10',
                'history' => [['pending_review', $d(34, 11), 'Customer'], ['confirmed', $d(33, 10)], ['in_production', $d(31, 9)], ['ready', $d(29, 16)], ['shipped', $d(28, 12)], ['delivered', $d(26, 14)]],
            ],
            [
                'id' => 'o-1046', 'number' => 'MKS-1046', 'customer' => 'c-hira', 'createdAt' => $d(4, 10),
                'status' => 'pending_review', 'paymentStatus' => 'unpaid', 'paymentMethod' => 'transfer', 'shippingMethod' => 'standard',
                'items' => [['id' => 'oi-1046-1', 'product' => 'p-classic-tee', 'purchaseType' => 'custom', 'color' => 'white', 'options' => ['fabric' => 'regular'],
                    'sizes' => ['XS' => 10, 'S' => 25, 'M' => 30, 'L' => 15], 'qty' => 80, 'areas' => ['front', 'left-sleeve'], 'method' => 'dtf',
                    'unitPrice' => 1363, 'lineTotal' => 109040, 'requiresArtworkApproval' => true, 'mockup' => ['kind' => 'tee', 'color' => 'white', 'art' => 'school']]],
                'totals' => [109040, 0, 250, 109290], 'note' => 'Needed before sports day.',
                'history' => [['pending_review', $d(4, 10), 'Customer']],
            ],
            [
                'id' => 'o-1045', 'number' => 'MKS-1045', 'customer' => 'c-omar', 'createdAt' => $d(5, 13),
                'status' => 'ready', 'paymentStatus' => 'paid', 'paymentMethod' => 'transfer', 'shippingMethod' => 'pickup',
                'items' => [['id' => 'oi-1045-1', 'product' => 'p-staff-polo', 'purchaseType' => 'custom', 'color' => 'teal', 'options' => [],
                    'sizes' => ['M' => 6, 'L' => 6, 'XL' => 3], 'qty' => 15, 'areas' => ['left-chest', 'back'], 'method' => 'dtf',
                    'unitPrice' => 2135, 'lineTotal' => 32025, 'requiresArtworkApproval' => true, 'mockup' => ['kind' => 'polo', 'color' => 'teal', 'art' => 'cafe']]],
                'totals' => [32025, 500, 0, 31525], 'coupon' => 'BULK500',
                'internalNotes' => [['Hamza (sample staff)', $d(1, 12), 'Packed. Customer will collect.']],
                'history' => [['pending_review', $d(5, 13)], ['confirmed', $d(5, 16)], ['in_production', $d(3, 9)], ['ready', $d(1, 12), 'Hamza (sample staff)']],
            ],
            [
                'id' => 'o-1044', 'number' => 'MKS-1044', 'customer' => 'c-daniyal', 'createdAt' => $d(6, 18),
                'status' => 'confirmed', 'paymentStatus' => 'cod', 'paymentMethod' => 'cod', 'shippingMethod' => 'standard',
                'items' => [['id' => 'oi-1044-1', 'product' => 'p-pullover-hoodie', 'purchaseType' => 'custom', 'color' => 'navy', 'options' => [],
                    'sizes' => ['M' => 5, 'L' => 5, 'XL' => 4], 'qty' => 14, 'areas' => ['front', 'back'], 'method' => 'dtf',
                    'unitPrice' => 3423, 'lineTotal' => 47922, 'requiresArtworkApproval' => true, 'mockup' => ['kind' => 'hoodie', 'color' => 'navy', 'art' => 'falcons']]],
                'totals' => [47922, 0, 250, 48172], 'note' => 'Add player numbers later — will send list.',
                'history' => [['pending_review', $d(6, 18)], ['confirmed', $d(5, 11), 'Areeba (sample staff)', 'Customer asked for a change to logo colour.']],
            ],
            [
                'id' => 'o-1040', 'number' => 'MKS-1040', 'customer' => 'c-bilal', 'createdAt' => $d(12, 9),
                'status' => 'shipped', 'paymentStatus' => 'cod', 'paymentMethod' => 'cod', 'shippingMethod' => 'standard',
                'items' => [['id' => 'oi-1040-1', 'product' => 'p-classic-tee', 'purchaseType' => 'custom', 'color' => 'teal', 'options' => ['fabric' => 'regular'],
                    'sizes' => ['S' => 20, 'M' => 40, 'L' => 40, 'XL' => 20], 'qty' => 120, 'areas' => ['front', 'back'], 'method' => 'screen',
                    'unitPrice' => 1133, 'lineTotal' => 135960, 'requiresArtworkApproval' => true, 'mockup' => ['kind' => 'tee', 'color' => 'teal', 'art' => 'runners']]],
                'totals' => [135960, 0, 250, 136210],
                'history' => [['pending_review', $d(12, 9)], ['confirmed', $d(12, 15)], ['in_production', $d(10, 9)], ['ready', $d(4, 17)], ['shipped', $d(3, 11)]],
            ],
            [
                'id' => 'o-1036', 'number' => 'MKS-1036', 'customer' => 'c-zainab', 'createdAt' => $d(18, 14),
                'status' => 'cancelled', 'paymentStatus' => 'refunded', 'paymentMethod' => 'transfer', 'shippingMethod' => 'standard',
                'items' => [['id' => 'oi-1036-1', 'product' => 'p-good-vibes', 'purchaseType' => 'standard', 'color' => 'white', 'options' => [], 'sizes' => ['M' => 2], 'qty' => 2,
                    'unitPrice' => 1350, 'lineTotal' => 2700, 'requiresArtworkApproval' => false, 'mockup' => ['kind' => 'tee', 'color' => 'white', 'graphic' => 'good-vibes']]],
                'totals' => [2700, 0, 250, 2950],
                'internalNotes' => [['Admin (sample)', $d(17, 10), 'Out of stock in M — customer asked to cancel.']],
                'history' => [['pending_review', $d(18, 14)], ['cancelled', $d(17, 10), 'Admin (sample)', 'Item out of stock.']],
            ],

            /* ---- Print-only orders (no garment, no garment stock used) ---- */
            [
                'id' => 'o-1047', 'number' => 'MKS-1047', 'customer' => 'c-ayaan', 'createdAt' => $d(3, 12),
                'status' => 'in_production', 'paymentStatus' => 'paid', 'paymentMethod' => 'transfer', 'shippingMethod' => 'standard',
                'items' => [
                    ['id' => 'oi-1047-1', 'product' => 'p-dtf-transfer', 'name' => $dtfTransfer, 'purchaseType' => 'custom', 'orderType' => 'transfer', 'unit' => 'pcs',
                        'config' => ['material' => 'dtf-film', 'design' => ['name' => 'Loop chest logo', 'ref' => 'LP-CH-01', 'width' => 8, 'height' => 8, 'unit' => 'cm'], 'qty' => 150],
                        'qty' => 150, 'unitPrice' => 49.2, 'lineTotal' => 7380,
                        'breakdown' => ['lines' => [['label' => '150 pcs × Rs 60', 'amount' => 9000]], 'tierDiscount' => 1620, 'setupFees' => 0, 'tier' => ['label' => 'Bulk', 'discountPct' => 18]],
                        'requiresArtworkApproval' => true, 'mockup' => ['kind' => 'sheet', 'color' => 'clear', 'art' => 'startup']],
                    ['id' => 'oi-1047-2', 'product' => 'p-dtf-transfer', 'name' => $dtfTransfer, 'purchaseType' => 'custom', 'orderType' => 'transfer', 'unit' => 'pcs',
                        'config' => ['material' => 'dtf-film', 'design' => ['name' => 'Loop back print', 'ref' => 'LP-BK-02', 'width' => 25, 'height' => 30, 'unit' => 'cm'], 'qty' => 60],
                        'qty' => 60, 'unitPrice' => 432, 'lineTotal' => 25920,
                        'breakdown' => ['lines' => [['label' => '60 pcs × Rs 480', 'amount' => 28800]], 'tierDiscount' => 2880, 'setupFees' => 0, 'tier' => ['label' => 'Batch', 'discountPct' => 10]],
                        'requiresArtworkApproval' => true, 'mockup' => ['kind' => 'sheet', 'color' => 'clear', 'art' => 'startup']],
                ],
                'totals' => [33300, 0, 250, 33550], 'note' => 'We press these on our own blanks.',
                'internalNotes' => [['Areeba (sample staff)', $d(1, 11), 'Printing on DTF printer 1 — film only, no garments.']],
                'history' => [['pending_review', $d(3, 12), 'Customer'], ['confirmed', $d(3, 15), 'Admin (sample)'], ['in_production', $d(1, 11), 'Areeba (sample staff)']],
            ],
            [
                'id' => 'o-1042', 'number' => 'MKS-1042', 'customer' => 'c-demo', 'createdAt' => $d(2, 9),
                'status' => 'confirmed', 'paymentStatus' => 'transfer_pending', 'paymentMethod' => 'transfer', 'shippingMethod' => 'pickup',
                'items' => [[
                    'id' => 'oi-1042-1', 'product' => 'p-dtf-gang', 'name' => 'DTF Printing by the Metre', 'purchaseType' => 'custom', 'orderType' => 'meter', 'unit' => 'm',
                    'config' => ['material' => 'dtf-film', 'rollWidth' => 'rw58', 'length' => 2.5, 'artworkMode' => 'gang', 'designs' => [], 'arrangement' => false],
                    'qty' => 2.5, 'unitPrice' => 1800, 'lineTotal' => 4500,
                    'breakdown' => ['lines' => [['label' => '2.5 linear m × Rs 1,800', 'amount' => 4500]], 'tierDiscount' => 0, 'setupFees' => 0],
                    'requiresArtworkApproval' => true, 'mockup' => ['kind' => 'sheet', 'color' => 'clear', 'art' => 'gang'],
                ]],
                'totals' => [4500, 0, 0, 4500], 'note' => 'Gang sheet is print-ready at 58 cm wide.',
                'history' => [['pending_review', $d(2, 9), 'Customer'], ['confirmed', $d(1, 16), 'Admin (sample)']],
            ],
        ];

        foreach ($orders as $o) {
            $this->makeOrder($o);
        }
    }

    /** Generated history so the dashboard chart has realistic volume (same maths as the prototype). */
    private function seedGeneratedOrders(): void
    {
        // [productId, purchaseType, color, graphic, unitPrice]
        $gen = [
            ['p-explore', 'standard', 'orange', 'explore', 1450], ['p-never-give-up', 'standard', 'black', 'never-give-up', 1450],
            ['p-surf', 'standard', 'seafoam', 'surf', 1350], ['p-blank-tee', 'standard', 'black', null, 750],
            ['p-run-faster', 'standard', 'rose', 'run-faster', 1350], ['p-break-rules', 'standard', 'red', 'break-rules', 1450],
        ];
        $who = ['c-zainab', 'c-ayaan', 'c-bilal', 'c-omar', 'c-daniyal', 'c-hira'];

        // Last 30 days
        for ($i = 0; $i < 18; $i++) {
            $day = 1 + (($i * 5) % 29);
            [$pid, $ptype, $color, $graphic, $price] = $gen[$i % count($gen)];
            $q = 1 + ($i % 4) * ($pid === 'p-blank-tee' ? 6 : 1);
            $st = $day > 14 ? 'delivered' : ($day > 7 ? 'shipped' : ($i % 3 === 0 ? 'ready' : 'pending_review'));
            $line = $price * $q;
            $num = 1000 + $i + 1;

            $history = [['pending_review', self::daysAgo($day, 9)]];
            if ($st !== 'pending_review') {
                $history[] = [$st, self::daysAgo(max(0, $day - 3), 12)];
            }

            $this->makeOrder([
                'id' => 'o-'.$num, 'number' => 'MKS-'.$num, 'customer' => $who[$i % count($who)],
                'createdAt' => self::daysAgo($day, 9 + ($i % 9)),
                'status' => $st, 'paymentStatus' => $st === 'delivered' ? 'paid' : 'cod', 'paymentMethod' => 'cod', 'shippingMethod' => 'standard',
                'items' => [[
                    'product' => $pid, 'purchaseType' => $ptype, 'color' => $color,
                    'options' => [], 'sizes' => ['M' => $q], 'qty' => $q,
                    'unitPrice' => $price, 'lineTotal' => $line, 'requiresArtworkApproval' => false,
                    'mockup' => ['kind' => 'tee', 'color' => $color, 'graphic' => $graphic],
                ]],
                'totals' => [$line, 0, 250, $line + 250],
                'history' => $history,
            ]);
        }

        // Older history (31–60 days ago) so "vs previous 30 days" comparisons are meaningful
        $olderSizes = [6, 30, 2, 15, 1, 48, 3, 20, 12, 4, 60, 2];
        foreach ($olderSizes as $k => $oq) {
            $od = 31 + (($k * 7) % 29);
            $g = $gen[$k % count($gen)];
            $custom = $k % 3 === 0;
            $pid = $custom ? 'p-classic-tee' : $g[0];
            $product = $this->product($pid);
            $unit = $custom ? 1400 : $g[4];
            $onum = 1019 + $k;
            $cancelled = $k === 5;
            $garment = $product->pricing_model->value === 'garment';
            $color = $custom ? 'white' : $g[2];

            $this->makeOrder([
                'id' => 'o-'.$onum, 'number' => 'MKS-'.$onum, 'customer' => $who[($k + 2) % count($who)],
                'createdAt' => self::daysAgo($od, 10 + ($k % 7)),
                'status' => $cancelled ? 'cancelled' : 'delivered', 'paymentStatus' => $cancelled ? 'refunded' : 'paid',
                'paymentMethod' => 'cod', 'shippingMethod' => 'standard',
                'items' => [[
                    'product' => $pid, 'purchaseType' => $product->purchase_type->value, 'color' => $color,
                    'options' => $custom ? ['fabric' => 'regular'] : [],
                    'sizes' => $garment ? ['L' => $oq] : null, 'qty' => $oq,
                    'areas' => $custom ? ['front'] : null, 'method' => $custom ? 'dtf' : null,
                    'unitPrice' => $unit, 'lineTotal' => $unit * $oq, 'requiresArtworkApproval' => $custom,
                    'mockup' => ['kind' => 'tee', 'color' => $color, 'graphic' => $custom ? 'your-design' : $g[3]],
                ]],
                'totals' => [$unit * $oq, 0, 250, $unit * $oq + 250],
                'history' => [['pending_review', self::daysAgo($od, 10)], [$cancelled ? 'cancelled' : 'delivered', self::daysAgo($od - 5, 15)]],
            ]);
        }
    }

    /* ======================================================================
     * Artwork
     * ==================================================================== */

    private function seedArtwork(): void
    {
        $d = fn (int $days, ?int $h = null) => self::daysAgo($days, $h);

        $records = [
            ['order' => 'o-1048', 'item' => 'oi-1048-1', 'area' => 'front', 'file' => ['khan-family-front.png', 482000], 'art' => 'family',
                'status' => 'proof_sent', 'notes' => 'Keep the text large.', 'updated' => $d(1, 10),
                'proofs' => [[$d(1, 10), 'family', 'Hamza (sample staff)', 'Front print at 11 in wide on orange tee. Please approve or request changes.']],
                'history' => [['in_review', $d(2, 15), 'System'], ['proof_sent', $d(1, 10), 'Hamza (sample staff)']]],
            ['order' => 'o-1048', 'item' => 'oi-1048-1', 'area' => 'back', 'file' => ['khan-family-back.png', 390000], 'art' => 'family',
                'status' => 'in_review', 'notes' => 'Back should say FAMILY in big letters.', 'updated' => $d(2, 15),
                'history' => [['in_review', $d(2, 15), 'System']]],
            ['order' => 'o-1043', 'item' => 'oi-1043-2', 'area' => 'design', 'kind' => 'design', 'spec' => ['Loop logo — full front', 'LOOP-FF', 21, 29.7, 'cm', 20],
                'file' => ['loop-logo-a4.png', 1220000], 'art' => 'startup', 'status' => 'approved', 'updated' => $d(6, 9),
                'proofs' => [[$d(8, 10), 'startup', 'Areeba (sample staff)', 'A4 transfer layout.']],
                'history' => [['in_review', $d(9, 12)], ['proof_sent', $d(8, 10)], ['approved', $d(6, 9), 'Customer']]],
            ['order' => 'o-1031', 'item' => 'oi-1031-2', 'area' => 'left-chest', 'file' => ['noor-cafe-logo.svg', 24000], 'art' => 'cafe',
                'status' => 'approved', 'updated' => $d(33, 12), 'history' => [['approved', $d(33, 12), 'Customer']]],
            ['order' => 'o-1046', 'item' => 'oi-1046-1', 'area' => 'front', 'file' => ['brightpath-crest.pdf', 2100000], 'art' => 'school',
                'status' => 'in_review', 'notes' => 'Use gold for the crest outline.', 'updated' => $d(4, 10), 'history' => [['in_review', $d(4, 10)]]],
            ['order' => 'o-1045', 'item' => 'oi-1045-1', 'area' => 'left-chest', 'file' => ['noor-cafe-chest.png', 310000], 'art' => 'cafe',
                'status' => 'approved', 'updated' => $d(4, 11),
                'proofs' => [[$d(5, 16), 'cafe', 'Hamza (sample staff)', 'Chest logo 3.5 in.']],
                'history' => [['approved', $d(4, 11), 'Customer']]],
            ['order' => 'o-1044', 'item' => 'oi-1044-1', 'area' => 'front', 'file' => ['falcons-crest-v2.png', 860000], 'art' => 'falcons',
                'status' => 'changes_requested', 'notes' => 'Please make the bird orange, not red.', 'updated' => $d(4, 9),
                'proofs' => [[$d(5, 11), 'falcons', 'Areeba (sample staff)', 'First proof.']],
                'history' => [['in_review', $d(6, 18)], ['proof_sent', $d(5, 11)], ['changes_requested', $d(4, 9), 'Customer', 'Make the bird orange.']]],
            ['order' => 'o-1040', 'item' => 'oi-1040-1', 'area' => 'front', 'file' => ['riverside-10k.ai', 3400000], 'art' => 'runners',
                'status' => 'approved', 'updated' => $d(11, 10), 'history' => [['approved', $d(11, 10), 'Customer']]],
            // Print-only artwork carries its print specification
            ['order' => 'o-1047', 'item' => 'oi-1047-1', 'area' => 'design', 'kind' => 'design', 'spec' => ['Loop chest logo', 'LP-CH-01', 8, 8, 'cm', 150],
                'file' => ['loop-chest-8cm.png', 210000], 'art' => 'startup', 'status' => 'approved', 'updated' => $d(3, 15),
                'history' => [['approved', $d(3, 15), 'Admin (sample)', 'Print-ready file, no proof needed.']]],
            ['order' => 'o-1047', 'item' => 'oi-1047-2', 'area' => 'design', 'kind' => 'design', 'spec' => ['Loop back print', 'LP-BK-02', 25, 30, 'cm', 60],
                'file' => ['loop-back-25x30.png', 1450000], 'art' => 'startup', 'status' => 'approved', 'updated' => $d(3, 15),
                'history' => [['approved', $d(3, 15), 'Admin (sample)']]],
            ['order' => 'o-1042', 'item' => 'oi-1042-1', 'area' => 'gang-sheet', 'kind' => 'gang-sheet', 'spec' => ['Mixed logo gang sheet', null, 58, 250, 'cm', 1],
                'file' => ['logo-gang-58x250cm.pdf', 8200000], 'art' => 'gang', 'status' => 'proof_sent', 'updated' => $d(1, 16),
                'proofs' => [[$d(1, 16), 'gang', 'Admin (sample)', 'Checked at 58 cm roll width × 2.5 linear m. Please approve.']],
                'history' => [['in_review', $d(2, 9)], ['proof_sent', $d(1, 16), 'Admin (sample)']]],
        ];

        foreach ($records as $r) {
            $order = $this->orders[$r['order']];
            $spec = $r['spec'] ?? [null, null, null, null, null, null];

            $artwork = new ArtworkFile([
                'order_id' => $order->id,
                'order_item_id' => $this->items[$r['item']]->id,
                'user_id' => $order->user_id,
                'area' => $r['area'],
                'kind' => $r['kind'] ?? null,
                'design_name' => $spec[0],
                'reference' => $spec[1],
                'width' => $spec[2],
                'height' => $spec[3],
                'dim_unit' => $spec[4],
                'qty' => $spec[5],
                'file_name' => $r['file'][0],
                'file_size' => $r['file'][1],
                // Demo: the sample SVG stands in for both the original file and its preview.
                'file_path' => $this->art[$r['art']],
                'mime' => 'image/svg+xml',
                'preview_path' => $this->art[$r['art']],
                'status' => $r['status'],
                'customer_notes' => $r['notes'] ?? null,
            ]);
            $artwork->created_at = $order->created_at;
            $artwork->updated_at = $r['updated'];
            $artwork->save();

            foreach ($r['proofs'] ?? [] as [$at, $art, $by, $note]) {
                $artwork->proofs()->create([
                    'author_name' => $by, 'note' => $note, 'file_name' => basename($this->art[$art]),
                    'file_path' => $this->art[$art], 'preview_path' => $this->art[$art],
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            }

            $this->history($artwork, $r['history']);
        }
    }

    /* ======================================================================
     * Quotes
     * ==================================================================== */

    private function seedQuotes(): void
    {
        $d = fn (int $days, ?int $h = null) => self::daysAgo($days, $h);
        $meterName = 'DTF Printing by the Metre';

        $quotes = [
            [
                'number' => 'Q-2034', 'customer' => 'c-demo', 'createdAt' => $d(3, 11), 'status' => 'quoted', 'preferred' => 'whatsapp', 'deadline' => 21,
                'items' => [['p-pullover-hoodie', null, 'custom', 'pcs', 75, ['color' => 'black', 'sizes' => ['S' => 10, 'M' => 25, 'L' => 25, 'XL' => 15], 'areas' => ['front', 'back'], 'method' => 'screen', 'options' => []], ['kind' => 'hoodie', 'color' => 'black', 'art' => 'startup']]],
                'files' => [['loop-merch-front.png', 'startup']],
                'instructions' => 'Company merch drop. Front logo small, back large.',
                'draft' => ['lines' => [['Pullover hoodie, black (75 pcs)', 75, 2650, null], ['Screen print setup — 2 locations', 1, 5000, null]], 'discount' => 0, 'shipping' => 0, 'validDays' => 14,
                    'message' => 'Thanks for your enquiry — pricing below is valid for 14 days. (Sample quote)'],
                'history' => [['new', $d(3, 11), 'Customer'], ['reviewing', $d(2, 9), 'Admin (sample)'], ['quoted', $d(1, 17), 'Admin (sample)']],
            ],
            [
                'number' => 'Q-2033', 'customer' => 'c-bilal', 'createdAt' => $d(1, 16), 'status' => 'new', 'preferred' => 'whatsapp', 'deadline' => 30,
                'items' => [['p-classic-tee', null, 'custom', 'pcs', 360, ['color' => 'orange', 'sizes' => ['S' => 60, 'M' => 120, 'L' => 120, 'XL' => 60], 'areas' => ['front', 'back'], 'method' => 'screen', 'options' => ['fabric' => 'regular']], ['kind' => 'tee', 'color' => 'orange', 'art' => 'runners']]],
                'files' => [['riverside-10k-2026.ai', 'runners']],
                'instructions' => 'Race-day shirts. Sponsor logos on back (final list next week).',
                'history' => [['new', $d(1, 16), 'Customer']],
            ],
            [
                'number' => 'Q-2032', 'customer' => 'c-hira', 'createdAt' => $d(6, 10), 'status' => 'reviewing', 'preferred' => 'email', 'deadline' => 12,
                'items' => [['p-kids-tee', null, 'custom', 'pcs', 40, ['color' => 'white', 'sizes' => ['6-7Y' => 15, '8-9Y' => 15, '10-11Y' => 10], 'areas' => ['front'], 'method' => 'dtf', 'options' => []], ['kind' => 'tee', 'color' => 'white', 'art' => 'school']]],
                'files' => [['brightpath-crest.pdf', 'school']],
                'instructions' => '40 kids tees for sports day, crest on the front.',
                'draft' => ['lines' => [['Kids cotton tee, white, front DTF print (40 pcs)', 40, 1100, null]], 'discount' => 2000, 'shipping' => 0, 'validDays' => 14, 'message' => ''],
                'history' => [['new', $d(6, 10)], ['reviewing', $d(5, 12), 'Admin (sample)']],
                'internalNotes' => [['Admin (sample)', $d(5, 12), 'Check kids tee stock for 40 pcs.']],
            ],
            [
                'number' => 'Q-2030', 'customer' => 'c-ayaan', 'createdAt' => $d(10, 13), 'status' => 'accepted', 'preferred' => 'email', 'deadline' => 5,
                'items' => [['p-oversized-tee', null, 'custom', 'pcs', 30, ['color' => 'black', 'sizes' => ['M' => 10, 'L' => 12, 'XL' => 8], 'areas' => ['front', 'back'], 'method' => 'dtf', 'options' => []], ['kind' => 'tee', 'color' => 'black', 'art' => 'startup']]],
                'files' => [['loop-launch-tee.pdf', 'startup']],
                'instructions' => 'Launch event tees for the team.',
                'draft' => ['lines' => [['Oversized tee, black, front + back DTF print (30 pcs)', 30, 1950, null]], 'discount' => 0, 'shipping' => 250, 'validDays' => 14, 'message' => ''],
                'history' => [['new', $d(10, 13)], ['quoted', $d(9, 11)], ['accepted', $d(8, 15), 'Customer']],
            ],
            [
                'number' => 'Q-2027', 'customer' => 'c-zainab', 'createdAt' => $d(25, 10), 'status' => 'rejected', 'preferred' => 'phone', 'deadline' => -10,
                'items' => [['p-oversized-tee', null, 'custom', 'pcs', 6, ['color' => 'cream', 'sizes' => ['M' => 6], 'areas' => ['back'], 'method' => 'dtf', 'options' => []], ['kind' => 'tee', 'color' => 'cream']]],
                'files' => [],
                'instructions' => 'Needed in 2 days.',
                'history' => [['new', $d(25, 10)], ['rejected', $d(24, 11), 'Admin (sample)', 'Deadline could not be met.']],
            ],
            // Print by the metre — individual designs → layout review → sample quote ready for the demo customer
            [
                'number' => 'Q-2029', 'customer' => 'c-demo', 'createdAt' => $d(5, 14), 'status' => 'quoted', 'preferred' => 'whatsapp', 'deadline' => 10,
                'layoutReview' => true, 'source' => 'print-only builder',
                'items' => [['p-dtf-gang', $meterName, 'meter', 'm', 1.5, ['material' => 'dtf-film', 'rollWidth' => 'rw58', 'length' => 1.5, 'artworkMode' => 'individual', 'arrangement' => true,
                    'designs' => [['name' => 'Café cup logo', 'width' => 9, 'height' => 9, 'unit' => 'cm', 'repeat' => 40], ['name' => 'Family reunion text', 'width' => 25, 'height' => 12, 'unit' => 'cm', 'repeat' => 12]]],
                    ['kind' => 'sheet', 'color' => 'clear', 'art' => 'cafe']]],
                'files' => [['cafe-cup-logo.png', 'cafe', 'Café cup logo', 9, 9, 'cm', 40], ['family-text.png', 'family', 'Family reunion text', 25, 12, 'cm', 12]],
                'instructions' => 'Please arrange both designs on one gang sheet.',
                'draft' => ['lines' => [['DTF printing by the metre — 58 cm roll, confirmed length after layout', 1.4, 1800, 'linear m'], ['Artwork arrangement (2 designs)', 1, 600, null]],
                    'discount' => 0, 'shipping' => 0, 'validDays' => 14,
                    'message' => 'Layout review done: 40 × café logo and 12 × text fit on 1.4 linear m at the 58 cm roll width. (Sample quote — placeholder prices.)',
                    'layout' => ['lengthM' => 1.4, 'rollWidth' => 'rw58']],
                'history' => [['new', $d(5, 14), 'Customer'], ['reviewing', $d(4, 10), 'Admin (sample)', 'Layout review started.'], ['quoted', $d(3, 17), 'Admin (sample)']],
            ],
            // UV DTF stickers → layout review needed, still new
            [
                'number' => 'Q-2031', 'customer' => 'c-omar', 'createdAt' => $d(0, 9), 'status' => 'new', 'preferred' => 'email', 'deadline' => 14,
                'layoutReview' => true, 'source' => 'print-only builder',
                'items' => [['p-dtf-gang', $meterName, 'meter', 'm', 0, ['material' => 'uv-dtf', 'rollWidth' => 'rw30', 'length' => 0, 'artworkMode' => 'individual', 'arrangement' => true,
                    'designs' => [['name' => 'Menu board badge', 'width' => 6, 'height' => 6, 'unit' => 'cm', 'repeat' => 200], ['name' => 'Window logo', 'width' => 20, 'height' => 20, 'unit' => 'cm', 'repeat' => 4]]],
                    ['kind' => 'sheet', 'color' => 'clear', 'art' => 'cafe']]],
                'files' => [['menu-badge.svg', 'cafe', 'Menu board badge', 6, 6, 'cm', 200], ['window-logo.png', 'cafe', 'Window logo', 20, 20, 'cm', 4]],
                'instructions' => 'UV DTF stickers for cups and the shop window.',
                'history' => [['new', $d(0, 9), 'Customer', 'Layout review requested from the print-only builder.']],
            ],
        ];

        foreach ($quotes as $q) {
            $customer = $this->customers[$q['customer']];
            $draft = $q['draft'] ?? null;
            $historyAt = fn (string $status) => collect($q['history'])->firstWhere(0, $status)[1] ?? null;

            $quote = new Quote([
                'number' => $q['number'],
                'user_id' => $customer->id,
                'status' => $q['status'],
                'contact' => [
                    'name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone,
                    'company' => $customer->company ?? '', 'city' => $customer->city, 'preferred' => $q['preferred'],
                ],
                'deadline' => self::daysAhead($q['deadline']),
                'instructions' => $q['instructions'],
                'source' => $q['source'] ?? 'website',
                'layout_review' => $q['layoutReview'] ?? false,
                'draft_started_at' => $draft ? ($historyAt('reviewing') ?? $historyAt('quoted') ?? $q['createdAt']) : null,
                'draft_discount' => $draft['discount'] ?? 0,
                'draft_shipping' => $draft['shipping'] ?? 0,
                'valid_days' => $draft['validDays'] ?? null,
                'draft_message' => ($draft['message'] ?? '') ?: null,
                'layout' => $draft['layout'] ?? null,
                'quoted_at' => $historyAt('quoted'),
            ]);
            $quote->created_at = $q['createdAt'];
            $quote->updated_at = $q['createdAt'];
            $quote->save();

            foreach ($q['items'] as $sort => [$pid, $name, $type, $unit, $qty, $config, $mockup]) {
                $product = $this->product($pid);
                $quote->items()->create([
                    'product_id' => $product->id, 'name' => $name ?? $product->name, 'order_type' => $type,
                    'unit' => $unit, 'qty' => $qty, 'config' => $config, 'mockup' => $mockup, 'sort' => $sort,
                ]);
            }

            foreach ($q['files'] as $f) {
                $quote->files()->create([
                    'kind' => isset($f[2]) ? 'design' : null,
                    'file_name' => $f[0],
                    'file_path' => $this->art[$f[1]],
                    'preview_path' => $this->art[$f[1]],
                    'design_name' => $f[2] ?? null,
                    'width' => $f[3] ?? null,
                    'height' => $f[4] ?? null,
                    'dim_unit' => $f[5] ?? null,
                    'qty' => $f[6] ?? null,
                ]);
            }

            foreach ($draft['lines'] ?? [] as $sort => [$label, $qty, $price, $unitLabel]) {
                $quote->lines()->create(['label' => $label, 'qty' => $qty, 'unit_price' => $price, 'unit_label' => $unitLabel, 'sort' => $sort]);
            }

            $this->history($quote, $q['history']);
            $this->notes($quote, $q['internalNotes'] ?? []);
        }
    }
}
