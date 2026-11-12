<?php

namespace Tests\Feature\Phase6;

use App\Enums\ArtworkStatus;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Events\ContactMessageReceived;
use App\Events\OrderPlaced;
use App\Livewire\ContactForm;
use App\Mail\OrderConfirmation;
use App\Mail\OrderStatusUpdate;
use App\Mail\ProofReady;
use App\Mail\QuoteReady;
use App\Mail\QuoteReceived;
use App\Mail\StaffArtworkUpdate;
use App\Mail\StaffContactMessage;
use App\Mail\StaffNewOrder;
use App\Mail\StaffNewQuote;
use App\Models\ArtworkFile;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\User;
use App\Services\Admin\ArtworkWorkflow;
use App\Services\Admin\OrderWorkflow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class EmailsAndSeoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    /* ---------------- emails ---------------- */

    public function test_order_placed_emails_customer_and_staff(): void
    {
        Mail::fake();
        $order = Order::firstOrFail();

        event(new OrderPlaced($order));

        Mail::assertQueued(OrderConfirmation::class, fn ($m) => $m->hasTo($order->contact['email']));
        Mail::assertQueued(StaffNewOrder::class, fn ($m) => $m->hasTo('admin@example.com'));
    }

    public function test_staff_alerts_go_to_the_store_email_and_can_be_switched_off(): void
    {
        Mail::fake();
        $order = Order::firstOrFail();
        $store = Setting::get('store');
        $store['contact']['email'] = 'studio@mks.test';
        Setting::put('store', $store);

        event(new OrderPlaced($order));
        Mail::assertQueued(StaffNewOrder::class, fn ($m) => $m->hasTo('studio@mks.test') && ! $m->hasTo('admin@example.com'));

        Mail::fake();
        $store['notifications']['newOrder'] = false;
        Setting::put('store', $store);
        event(new OrderPlaced($order));
        Mail::assertNotQueued(StaffNewOrder::class);
        Mail::assertQueued(OrderConfirmation::class);
    }

    public function test_status_email_respects_the_notify_tick_box(): void
    {
        Mail::fake();
        $order = Order::where('status', OrderStatus::Confirmed)->firstOrFail();

        app(OrderWorkflow::class)->setStatus($order, OrderStatus::InProduction, null, $this->admin, notify: false);
        Mail::assertNotQueued(OrderStatusUpdate::class);

        app(OrderWorkflow::class)->setStatus($order, OrderStatus::Ready, 'Packed', $this->admin);
        Mail::assertQueued(OrderStatusUpdate::class, fn ($m) => $m->status === OrderStatus::Ready);
    }

    public function test_sending_a_proof_emails_the_customer(): void
    {
        Mail::fake();
        $artwork = ArtworkFile::where('status', ArtworkStatus::InReview)->firstOrFail();

        app(ArtworkWorkflow::class)->sendProof($artwork, null, 'Front print 11 in wide.', $this->admin);

        Mail::assertQueued(ProofReady::class, fn ($m) => $m->hasTo($artwork->order->contact['email']));
    }

    public function test_contact_form_alerts_the_team(): void
    {
        Mail::fake();

        Livewire::test(ContactForm::class)
            ->set('name', 'Ali Khan')->set('email', 'ali@example.com')->set('phone', '0300 1112223')
            ->set('topic', ContactForm::TOPICS[0])->set('body', 'Do you print on polyester shirts?')
            ->call('send')->assertHasNoErrors();

        Mail::assertQueued(StaffContactMessage::class, fn ($m) => $m->hasReplyTo('ali@example.com'));
    }

    public function test_every_email_template_renders(): void
    {
        $order = Order::whereHas('items')->firstOrFail();
        $quote = Quote::whereHas('items')->firstOrFail();
        $artwork = ArtworkFile::with('order')->firstOrFail();
        $msg = ContactMessage::create(['name' => 'Ali Khan', 'email' => 'ali@example.com', 'message' => 'Hello there']);

        $quoted = Quote::where('status', QuoteStatus::Quoted)->first() ?? $quote;

        foreach ([
            new OrderConfirmation($order),
            new OrderStatusUpdate($order, OrderStatus::Shipped),
            new ProofReady($artwork),
            new QuoteReceived($quote),
            new QuoteReady($quoted),
            new StaffNewOrder($order),
            new StaffNewQuote($quote),
            new StaffArtworkUpdate($artwork, 'changes'),
            new StaffContactMessage($msg),
        ] as $mail) {
            $html = $mail->render();
            $this->assertStringContainsString('MKS Fashion', $html, $mail::class);
        }
    }

    public function test_bank_transfer_confirmation_includes_bank_details(): void
    {
        $order = Order::where('payment_method', 'transfer')->firstOrFail();
        $html = (new OrderConfirmation($order))->render();

        $this->assertStringContainsString('Bank transfer details', $html);
        $this->assertStringContainsString($order->number, $html);
    }

    /* ---------------- SEO ---------------- */

    public function test_sitemap_lists_active_products_and_categories(): void
    {
        $product = Product::active()->firstOrFail();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('product', $product), false)
            ->assertSee(route('shop'), false);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_private_pages_are_noindex_and_public_pages_canonical(): void
    {
        $this->get(route('cart'))->assertSee('name="robots" content="noindex, nofollow"', false);
        $this->get(route('home'))
            ->assertDontSee('content="noindex', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('"@type":"Store"', false);
        $this->get(route('product', Product::active()->firstOrFail()))->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get(route('home'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
