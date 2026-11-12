<?php

namespace Tests\Feature\Checkout;

use App\Enums\ArtworkStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Events\OrderPlaced;
use App\Models\Discount;
use App\Models\InventoryLevel;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use App\Services\Cart\CartException;
use App\Services\Cart\CartService;
use App\Services\Checkout\CheckoutService;
use App\Services\Quotes\QuoteService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\PrintServicesSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, CatalogSeeder::class, PricingSeeder::class, PrintServicesSeeder::class]);
        $this->customer = User::factory()->create(['phone' => '0300 1234567']);
        $this->actingAs($this->customer);
    }

    private function cart(): CartService
    {
        return app(CartService::class);
    }

    private function product(string $slug): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    private function details(array $overrides = []): array
    {
        return array_replace_recursive([
            'contact' => ['name' => 'Test Customer', 'email' => $this->customer->email, 'phone' => '0300 1234567'],
            'shipping' => ['address' => '12 Sample Street', 'city' => 'Karachi', 'postcode' => '75500', 'country' => 'Pakistan'],
            'shippingMethod' => 'standard',
            'paymentMethod' => 'cod',
            'notes' => null,
        ], $overrides);
    }

    private function stock(Product $p, string $key): int
    {
        return InventoryLevel::where('product_id', $p->id)->where('variant_key', $key)->value('qty');
    }

    public function test_cart_recalculates_prices_server_side(): void
    {
        $tee = $this->product('never-give-up-tee');
        $item = $this->cart()->add($tee, ['config' => ['color' => 'black', 'sizes' => ['M' => 2]]]);

        $this->assertEquals(1450, $item->unit_price);
        $this->assertEquals(2900, $item->line_total);
        $this->assertSame('standard', $item->order_type->value);
    }

    public function test_adding_the_same_ready_made_line_merges_quantities(): void
    {
        $tee = $this->product('never-give-up-tee');
        $this->cart()->add($tee, ['config' => ['color' => 'black', 'sizes' => ['M' => 1]]]);
        $this->cart()->add($tee, ['config' => ['color' => 'black', 'sizes' => ['M' => 2]]]);

        $this->assertCount(1, $this->cart()->items());
        $this->assertEquals(3, $this->cart()->items()->first()->qty);
    }

    public function test_cannot_add_more_than_stock(): void
    {
        $tee = $this->product('never-give-up-tee');
        $available = $this->stock($tee, 'black|M');

        $this->expectException(CartException::class);
        $this->cart()->add($tee, ['config' => ['color' => 'black', 'sizes' => ['M' => $available + 1]]]);
    }

    public function test_cod_checkout_creates_order_and_decrements_stock(): void
    {
        Event::fake([OrderPlaced::class]);
        $tee = $this->product('never-give-up-tee');
        $before = $this->stock($tee, 'black|M');
        $this->cart()->add($tee, ['config' => ['color' => 'black', 'sizes' => ['M' => 2]]]);

        $order = app(CheckoutService::class)->place($this->details(), $this->customer);

        $this->assertSame('MKS-1049', $order->number);
        $this->assertSame(OrderStatus::PendingReview, $order->status);
        $this->assertSame(PaymentStatus::Cod, $order->payment_status);
        $this->assertEquals(2900, $order->subtotal);
        $this->assertEquals(250, $order->shipping_total);
        $this->assertEquals(3150, $order->total);
        $this->assertSame($before - 2, $this->stock($tee, 'black|M'));
        $this->assertCount(0, $this->cart()->items());
        $this->assertSame(1, $order->histories()->count());
        Event::assertDispatched(OrderPlaced::class);
    }

    public function test_bank_transfer_starts_as_transfer_pending(): void
    {
        $this->cart()->add($this->product('never-give-up-tee'), ['config' => ['color' => 'black', 'sizes' => ['L' => 1]]]);
        $order = app(CheckoutService::class)->place($this->details(['paymentMethod' => 'transfer', 'shippingMethod' => 'pickup']), $this->customer);

        $this->assertSame(PaymentStatus::TransferPending, $order->payment_status);
        $this->assertEquals(0, $order->shipping_total);
    }

    public function test_print_only_lines_do_not_touch_stock_and_create_artwork_records(): void
    {
        $levelsBefore = InventoryLevel::sum('qty');
        $this->cart()->add($this->product('dtf-transfers-by-quantity'), ['config' => [
            'material' => 'dtf-film', 'design' => ['name' => 'Logo', 'width' => 8, 'height' => 8, 'unit' => 'cm'], 'qty' => 150,
        ]]);

        $order = app(CheckoutService::class)->place($this->details(), $this->customer);

        $this->assertEquals($levelsBefore, InventoryLevel::sum('qty'));
        $this->assertEquals(7380, $order->subtotal);
        $artwork = $order->artwork()->first();
        $this->assertNotNull($artwork);
        $this->assertSame(ArtworkStatus::AwaitingUpload, $artwork->status);
        // Artwork approval is independent of production + payment
        $this->assertSame(OrderStatus::PendingReview, $order->fresh()->status);
    }

    public function test_quote_only_lines_stay_in_cart_and_are_not_ordered(): void
    {
        $this->cart()->add($this->product('never-give-up-tee'), ['config' => ['color' => 'black', 'sizes' => ['S' => 1]]]);
        $this->cart()->add($this->product('dtf-printing-by-the-meter'), ['config' => [
            'material' => 'dtf-film', 'rollWidth' => 'rw58', 'length' => 0, 'artworkMode' => 'individual',
            'designs' => [['name' => 'A', 'width' => 9, 'height' => 9, 'unit' => 'cm', 'repeat' => 10]],
        ]]);

        $order = app(CheckoutService::class)->place($this->details(), $this->customer);

        $this->assertCount(1, $order->items);
        $remaining = $this->cart()->items();
        $this->assertCount(1, $remaining);
        $this->assertTrue($remaining->first()->requires_quote);
    }

    public function test_checkout_fails_when_only_quote_lines_remain(): void
    {
        $this->cart()->add($this->product('dtf-transfers-by-quantity'), ['config' => [
            'material' => 'dtf-film', 'design' => ['width' => 50, 'height' => 60, 'unit' => 'cm'], 'qty' => 5,
        ]]);

        $this->expectException(CartException::class);
        app(CheckoutService::class)->place($this->details(), $this->customer);
    }

    public function test_coupon_is_applied_and_its_usage_counted(): void
    {
        $this->cart()->add($this->product('never-give-up-tee'), ['config' => ['color' => 'black', 'sizes' => ['M' => 2]]]);
        $code = Discount::create(['code' => 'TEST10', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 0, 'active' => true]);

        $this->cart()->applyCoupon('test10');
        $order = app(CheckoutService::class)->place($this->details(), $this->customer);

        $this->assertEquals(290, $order->discount_total);
        $this->assertSame('TEST10', $order->coupon_code);
        $this->assertSame(1, $code->fresh()->usage_count);
    }

    public function test_coupon_minimum_spend_is_enforced(): void
    {
        $this->cart()->add($this->product('never-give-up-tee'), ['config' => ['color' => 'black', 'sizes' => ['M' => 1]]]);
        Discount::create(['code' => 'BIG', 'type' => 'fixed', 'value' => 500, 'min_subtotal' => 15000, 'active' => true]);

        $this->expectException(CartException::class);
        $this->cart()->applyCoupon('BIG');
    }

    public function test_quote_request_from_cart_lines(): void
    {
        $this->cart()->add($this->product('dtf-printing-by-the-meter'), ['config' => [
            'material' => 'dtf-film', 'rollWidth' => 'rw58', 'length' => 0, 'artworkMode' => 'individual',
            'designs' => [['name' => 'A', 'width' => 9, 'height' => 9, 'unit' => 'cm', 'repeat' => 10]],
        ]]);
        $lines = $this->cart()->items()->filter->requires_quote;

        $quote = app(QuoteService::class)->fromCartLines($lines, [
            'name' => 'Test Customer', 'email' => $this->customer->email, 'phone' => '0300 1234567', 'city' => 'Karachi',
        ], null, 'Please arrange.', $this->customer);

        $this->assertSame('Q-2035', $quote->number);
        $this->assertSame(QuoteStatus::New, $quote->status);
        $this->assertTrue($quote->layout_review);
        $this->assertCount(1, $quote->items);
        $this->assertCount(0, $this->cart()->items());
    }

    public function test_accepted_quote_checks_out_and_converts(): void
    {
        $quote = Quote::create([
            'number' => 'Q-9000', 'user_id' => $this->customer->id, 'status' => QuoteStatus::Accepted,
            'contact' => ['name' => 'Test', 'email' => $this->customer->email], 'draft_discount' => 100, 'draft_shipping' => 0,
        ]);
        $quote->lines()->create(['label' => 'Custom tee job', 'qty' => 2, 'unit_price' => 2950]);

        $line = $this->cart()->addQuote($quote);
        $this->assertEquals(5800, $line->line_total); // 2 × 2,950 − 100 discount (delivery chosen at checkout)

        $order = app(CheckoutService::class)->place($this->details(), $this->customer);

        $this->assertSame(QuoteStatus::Converted, $quote->fresh()->status);
        $this->assertSame($order->id, $quote->fresh()->order_id);
        $this->assertSame('quote', $order->items->first()->order_type->value);
    }

    public function test_guest_checkout_creates_a_customer_without_password(): void
    {
        auth()->logout();
        $this->startSession();
        app('request')->setLaravelSession(app('session')->driver());

        $this->cart()->add($this->product('never-give-up-tee'), ['config' => ['color' => 'black', 'sizes' => ['M' => 1]]]);
        $order = app(CheckoutService::class)->place($this->details(['contact' => ['email' => 'new.guest@example.com', 'name' => 'New Guest']]));

        $guest = User::where('email', 'new.guest@example.com')->first();
        $this->assertNotNull($guest);
        $this->assertNull($guest->password);
        $this->assertSame($guest->id, $order->user_id);
    }

    public function test_confirmation_page_is_private(): void
    {
        $this->cart()->add($this->product('never-give-up-tee'), ['config' => ['color' => 'black', 'sizes' => ['M' => 1]]]);
        $order = app(CheckoutService::class)->place($this->details(), $this->customer);

        $this->get(route('checkout.complete', $order))->assertOk()->assertSee($order->number);

        $this->actingAs(User::factory()->create());
        $this->get(route('checkout.complete', $order))->assertNotFound();
    }

    public function test_orders_are_numbered_sequentially(): void
    {
        foreach ([1, 2] as $n) {
            $this->cart()->add($this->product('never-give-up-tee'), ['config' => ['color' => 'black', 'sizes' => ['M' => 1]]]);
            app(CheckoutService::class)->place($this->details(), $this->customer);
        }
        $this->assertSame(['MKS-1049', 'MKS-1050'], Order::orderBy('id')->pluck('number')->all());
    }
}
