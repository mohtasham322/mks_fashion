<?php

namespace Tests\Feature;

use App\Livewire\Checkout\CheckoutPage;
use App\Livewire\Shop\ProductDetail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Support\MetaPixel;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\PrintServicesSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Meta Pixel + Conversions API: server events, hashing, and browser/server deduplication. */
class MetaConversionsTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, CatalogSeeder::class, PricingSeeder::class, PrintServicesSeeder::class]);
        config(['services.meta' => ['pixel_id' => '1234567890', 'access_token' => 'test-token', 'test_event_code' => 'TEST1', 'api_version' => 'v24.0']]);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $this->withHeader('User-Agent', self::UA);
    }

    /** @return list<array> events sent to the Conversions API */
    private function sentEvents(): array
    {
        return Http::recorded()->map(fn ($pair) => $pair[0]->data()['data'][0])->all();
    }

    public function test_customer_details_are_normalised_and_hashed(): void
    {
        $h = MetaPixel::hash([
            'email' => '  Ali.Khan@Example.COM ', 'phone' => '0300 123-4567', 'name' => 'Ali Raza Khan',
            'city' => 'Rawal Pindi', 'postcode' => '46 000', 'country' => 'Pakistan', 'gender' => 'Male',
        ]);

        $this->assertSame(hash('sha256', 'ali.khan@example.com'), $h['em']);
        $this->assertSame(hash('sha256', '923001234567'), $h['ph']);
        $this->assertSame(hash('sha256', 'ali'), $h['fn']);
        $this->assertSame(hash('sha256', 'khan'), $h['ln']);
        $this->assertSame(hash('sha256', 'rawalpindi'), $h['ct']);
        $this->assertSame(hash('sha256', '46000'), $h['zp']);
        $this->assertSame(hash('sha256', 'pk'), $h['country']);
        $this->assertSame(hash('sha256', 'm'), $h['ge']);
        $this->assertSame('923001234567', MetaPixel::normalisePhone('+92 300 1234567'));
    }

    public function test_product_page_sends_view_content_with_the_same_event_id_as_the_pixel(): void
    {
        $product = Product::active()->firstOrFail();

        $html = $this->get(route('product', $product))->assertOk()->getContent();

        $events = $this->sentEvents();
        $this->assertCount(1, $events);
        $e = $events[0];
        $this->assertSame('ViewContent', $e['event_name']);
        $this->assertSame('website', $e['action_source']);
        $this->assertSame([(string) $product->id], $e['custom_data']['content_ids']);
        $this->assertSame('PKR', $e['custom_data']['currency']);
        $this->assertSame(self::UA, $e['user_data']['client_user_agent'], 'User agent is sent unhashed');
        $this->assertArrayHasKey('external_id', $e['user_data']);
        $this->assertStringContainsString(route('product', $product), $e['event_source_url']);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://graph.facebook.com/v24.0/1234567890/events'
            && $r['access_token'] === 'test-token' && $r['test_event_code'] === 'TEST1');

        $this->assertStringContainsString("fbq('init', \"1234567890\"", $html);
        $this->assertStringContainsString('"ViewContent"', $html);
        $this->assertStringContainsString($e['event_id'], $html, 'Browser event carries the server event_id');
    }

    public function test_add_to_cart_sends_server_event_and_browser_event_with_one_id(): void
    {
        $tee = Product::where('slug', 'never-give-up-tee')->firstOrFail();

        Livewire::withHeaders(['User-Agent' => self::UA])->test(ProductDetail::class, ['product' => $tee])
            ->set('color', 'black')->set('size', 'M')->set('qty', 2)
            ->call('addToCart')
            ->assertDispatched('meta-track', fn ($name, $params) => $params['event'] === 'AddToCart'
                && $params['id'] === $this->sentEvents()[0]['event_id']);

        $e = $this->sentEvents()[0];
        $this->assertSame('AddToCart', $e['event_name']);
        $this->assertEquals(2900, $e['custom_data']['value']);
        $this->assertSame(2, $e['custom_data']['contents'][0]['quantity']);
    }

    public function test_checkout_sends_initiate_checkout_once_per_cart_and_purchase_with_customer_data(): void
    {
        $this->actingAs(User::factory()->create());
        app(CartService::class)->add(Product::where('slug', 'never-give-up-tee')->firstOrFail(), ['config' => ['color' => 'black', 'sizes' => ['M' => 1]]]);

        $this->get(route('checkout'))->assertOk();
        $this->get(route('checkout'))->assertOk();   // refresh: not counted again
        $this->assertSame(['InitiateCheckout'], array_column($this->sentEvents(), 'event_name'));

        Livewire::withHeaders(['User-Agent' => self::UA])->test(CheckoutPage::class)
            ->set('name', 'Sara Ahmed')->set('email', 'sara@example.com')->set('phone', '0321 7654321')
            ->set('address', '12 Sample Street')->set('city', 'Lahore')->set('postcode', '54000')
            ->set('shippingMethod', 'standard')->set('paymentMethod', 'cod')->set('agree', true)
            ->call('placeOrder');

        $order = Order::firstOrFail();
        $purchase = collect($this->sentEvents())->firstWhere('event_name', 'Purchase');
        $this->assertSame('purchase-'.$order->number, $purchase['event_id']);
        $this->assertEquals((float) $order->total, $purchase['custom_data']['value']);
        $this->assertSame($order->number, $purchase['custom_data']['order_id']);
        $this->assertSame(hash('sha256', 'sara@example.com'), $purchase['user_data']['em']);
        $this->assertSame(hash('sha256', '923217654321'), $purchase['user_data']['ph']);
        $this->assertSame(hash('sha256', 'lahore'), $purchase['user_data']['ct']);

        // Confirmation page fires the browser Purchase with the same id, once.
        $this->get(route('checkout.complete', $order))->assertOk()->assertSee('purchase-'.$order->number, false);
        $this->get(route('checkout.complete', $order))->assertOk()->assertDontSee('purchase-'.$order->number, false);
    }

    public function test_nothing_is_tracked_without_a_pixel_id(): void
    {
        config(['services.meta.pixel_id' => null]);

        $this->get(route('product', Product::active()->firstOrFail()))->assertOk()->assertDontSee('fbevents.js', false);

        Http::assertNothingSent();
    }

    public function test_crawlers_get_no_server_events(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')
            ->get(route('product', Product::active()->firstOrFail()))->assertOk();

        Http::assertNothingSent();
    }
}
