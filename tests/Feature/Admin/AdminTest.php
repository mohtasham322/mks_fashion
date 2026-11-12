<?php

namespace Tests\Feature\Admin;

use App\Enums\ArtworkStatus;
use App\Enums\CatalogStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Enums\StaffRole;
use App\Enums\StaffStatus;
use App\Livewire\Admin\Artwork;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\Orders\Show as OrderShow;
use App\Livewire\Admin\Pricing;
use App\Livewire\Admin\Products\Edit as ProductEdit;
use App\Livewire\Admin\Quotes\Show as QuoteShow;
use App\Livewire\Admin\Settings;
use App\Models\ArtworkFile;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use App\Services\Pricing\PricingRules;
use App\Services\Quotes\QuoteService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function staff(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /* ---------------- access control ---------------- */

    public function test_guests_and_customers_are_sent_to_the_admin_sign_in(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.orders'))->assertRedirect(route('admin.login'));
    }

    public function test_invited_staff_cannot_open_the_admin_yet(): void
    {
        $this->actingAs($this->staff('support@example.com'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_open_every_admin_page(): void
    {
        $this->actingAs($this->admin);
        $order = Order::firstOrFail();
        $quote = Quote::firstOrFail();
        $customer = User::customers()->firstOrFail();
        $product = Product::firstOrFail();

        foreach ([
            route('admin.dashboard'), route('admin.orders'), route('admin.orders.show', $order), route('admin.production'),
            route('admin.quotes'), route('admin.quotes.show', $quote), route('admin.artwork'), route('admin.customers'),
            route('admin.customers.show', $customer), route('admin.messages'), route('admin.products'), route('admin.products.create'),
            route('admin.products.edit', $product), route('admin.categories'), route('admin.inventory'), route('admin.pricing'),
            route('admin.print-services'), route('admin.discounts'), route('admin.content'), route('admin.settings'),
            route('admin.settings', ['tab' => 'staff']),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_product_editor_tabs_render(): void
    {
        $this->actingAs($this->admin);
        $product = Product::where('slug', 'classic-cotton-t-shirt')->firstOrFail();
        foreach (array_keys(ProductEdit::TABS) as $tab) {
            $this->get(route('admin.products.edit', ['product' => $product, 'tab' => $tab]))->assertOk();
        }
    }

    public function test_permissions_follow_the_role_matrix(): void
    {
        $this->actingAs($this->staff('areeba@example.com')); // production
        $this->get(route('admin.orders'))->assertOk();
        $this->get(route('admin.artwork'))->assertOk();
        $this->get(route('admin.pricing'))->assertForbidden();
        $this->get(route('admin.settings'))->assertForbidden();
        $this->get(route('admin.quotes'))->assertForbidden();

        $this->actingAs($this->staff('hamza@example.com')); // manager
        $this->get(route('admin.pricing'))->assertOk();
        $this->get(route('admin.settings'))->assertForbidden();
    }

    public function test_livewire_actions_recheck_the_permission(): void
    {
        $this->actingAs($this->staff('areeba@example.com'));
        Livewire::test(Pricing::class)->assertForbidden();
    }

    /* ---------------- orders ---------------- */

    public function test_status_change_records_history_and_keeps_payment(): void
    {
        $this->actingAs($this->admin);
        $order = Order::where('status', OrderStatus::Confirmed)->firstOrFail();
        $payment = $order->payment_status;
        $before = $order->histories()->count();

        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('newStatus', OrderStatus::InProduction->value)
            ->set('statusNote', 'Printing today')
            ->set('notify', false)
            ->call('updateStatus');

        $order->refresh();
        $this->assertSame(OrderStatus::InProduction, $order->status);
        $this->assertSame($payment, $order->payment_status);
        $this->assertSame($before + 1, $order->histories()->count());
    }

    public function test_marking_payment_received(): void
    {
        $this->actingAs($this->admin);
        $order = Order::where('payment_status', PaymentStatus::TransferPending)->firstOrFail();
        $status = $order->status;

        Livewire::test(OrderShow::class, ['order' => $order])->call('setPayment', PaymentStatus::Paid->value);

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame($status, $order->status);
    }

    /* ---------------- quotes ---------------- */

    public function test_quote_draft_send_and_convert_to_order(): void
    {
        $this->actingAs($this->admin);
        $tee = Product::where('slug', 'classic-cotton-t-shirt')->firstOrFail();
        $quote = app(QuoteService::class)->create(
            ['name' => 'Bulk Buyer', 'email' => 'bulk@example.com', 'phone' => '0300 7654321', 'city' => 'Lahore'],
            [['product_id' => $tee->id, 'name' => $tee->name, 'order_type' => 'custom', 'unit' => 'pcs', 'qty' => 300,
                'config' => ['color' => 'white', 'sizes' => ['M' => 150, 'L' => 150], 'areas' => ['front'], 'method' => 'dtf'], 'mockup' => null]],
        );

        $component = Livewire::test(QuoteShow::class, ['quote' => $quote])
            ->set('lines', [['label' => 'Classic tee, front DTF', 'qty' => 300, 'unit' => 950, 'unitLabel' => '']])
            ->set('shipping', 500)
            ->call('send');

        $quote->refresh();
        $this->assertSame(QuoteStatus::Quoted, $quote->status);
        $this->assertEquals(300 * 950 + 500, $quote->draftTotal());

        $component->call('convert')->assertRedirect();

        $quote->refresh();
        $this->assertSame(QuoteStatus::Converted, $quote->status);
        $this->assertNotNull($quote->order_id);
        $order = $quote->order;
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertEquals(300 * 950 + 500, (float) $order->total);
    }

    public function test_rejecting_a_quote_needs_a_reason(): void
    {
        $this->actingAs($this->admin);
        $quote = Quote::whereIn('status', [QuoteStatus::New, QuoteStatus::Reviewing])->firstOrFail();

        Livewire::test(QuoteShow::class, ['quote' => $quote])->set('reason', '')->call('reject')->assertHasErrors('reason');
        $this->assertNotSame(QuoteStatus::Rejected, $quote->fresh()->status);

        Livewire::test(QuoteShow::class, ['quote' => $quote])->set('reason', 'Deadline is too close')->call('reject')->assertHasNoErrors();
        $this->assertSame(QuoteStatus::Rejected, $quote->fresh()->status);
    }

    /* ---------------- artwork ---------------- */

    public function test_staff_approval_does_not_touch_order_status(): void
    {
        $this->actingAs($this->staff('areeba@example.com'));
        $artwork = ArtworkFile::where('status', ArtworkStatus::InReview)->firstOrFail();
        $orderStatus = $artwork->order->status;

        Livewire::test(Artwork::class)->call('open', $artwork->id)->call('approve');

        $this->assertSame(ArtworkStatus::Approved, $artwork->fresh()->status);
        $this->assertSame($orderStatus, $artwork->order->fresh()->status);
    }

    public function test_requesting_a_revision_needs_a_note(): void
    {
        $this->actingAs($this->admin);
        $artwork = ArtworkFile::where('status', ArtworkStatus::InReview)->firstOrFail();

        Livewire::test(Artwork::class)->call('open', $artwork->id)->call('requestRevision')->assertHasErrors('note');
        Livewire::test(Artwork::class)->call('open', $artwork->id)->set('note', 'Please send a higher-resolution file')->call('requestRevision')->assertHasNoErrors();

        $this->assertSame(ArtworkStatus::ChangesRequested, $artwork->fresh()->status);
    }

    /* ---------------- catalogue ---------------- */

    public function test_creating_a_product(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ProductEdit::class, ['product' => null])
            ->set('p.name', 'Test Heavy Tee')
            ->set('p.status', 'active')
            ->set('p.base_price', 1200)
            ->set('inv', ['white|M' => '10'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $p = Product::where('slug', 'test-heavy-tee')->firstOrFail();
        $this->assertSame(CatalogStatus::Active, $p->status);
        $this->assertEquals(['white', 'black'], $p->colors->pluck('code')->all());
        $this->assertSame(10, $p->inventory()->where('variant_key', 'white|M')->value('qty'));
    }

    public function test_product_needs_a_name_and_a_size(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ProductEdit::class, ['product' => null])
            ->set('p.name', '')
            ->set('p.sizes', [])
            ->call('save')
            ->assertHasErrors(['p.name', 'p.sizes']);
    }

    public function test_only_empty_categories_can_be_deleted(): void
    {
        $this->actingAs($this->admin);
        $used = Category::has('products')->firstOrFail();

        Livewire::test(Categories::class)->call('delete', $used->id);
        $this->assertModelExists($used);

        $empty = Category::create(['slug' => 'empty-cat', 'name' => 'Empty', 'purchase_type' => 'custom', 'status' => 'active', 'sort' => 99]);
        Livewire::test(Categories::class)->call('delete', $empty->id);
        $this->assertModelMissing($empty);
    }

    public function test_saving_pricing_updates_the_storefront_rules(): void
    {
        $this->actingAs($this->admin);
        PricingRules::get(); // warm the cache

        Livewire::test(Pricing::class)->set('methods.dtf.prices.front', 777)->call('save')->assertHasNoErrors();

        $this->assertEquals(777, PricingRules::get()['printMethods']['dtf']['areaPrices']['front']);
    }

    /* ---------------- settings & staff ---------------- */

    public function test_keeps_at_least_one_payment_method(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(Settings::class)
            ->set('s.payments.cod', false)
            ->set('s.payments.transfer', false)
            ->call('saveStore')
            ->assertHasErrors('s.payments');
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(Settings::class)->call('setRole', $this->admin->id, StaffRole::Manager->value);

        $this->assertSame(StaffRole::Admin, $this->admin->fresh()->role);
    }

    public function test_inviting_staff_creates_an_invited_account_and_sends_a_link(): void
    {
        Notification::fake();
        $this->actingAs($this->admin);

        Livewire::test(Settings::class)
            ->set('invite', ['name' => 'New Helper', 'email' => 'helper@example.com', 'role' => 'production'])
            ->call('sendInvite')
            ->assertHasNoErrors();

        $u = User::where('email', 'helper@example.com')->firstOrFail();
        $this->assertSame(StaffRole::Production, $u->role);
        $this->assertSame(StaffStatus::Invited, $u->staff_status);
        $this->assertFalse($u->canAccessAdmin());
        Notification::assertSentTo($u, \Illuminate\Auth\Notifications\ResetPassword::class);
    }
}
