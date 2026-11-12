<?php

namespace Tests\Feature\Account;

use App\Enums\ArtworkStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Account\ProofCard;
use App\Livewire\Account\QuoteActions;
use App\Models\ArtworkFile;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use App\Services\Cart\CartService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Customer account screens against the full demo data (DatabaseSeeder). */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $sana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->sana = User::where('email', 'sana.demo@example.com')->firstOrFail();
        $this->actingAs($this->sana);
    }

    public function test_account_pages_render(): void
    {
        $order = Order::where('number', 'MKS-1048')->firstOrFail();
        $quote = Quote::where('number', 'Q-2034')->firstOrFail();

        foreach ([
            route('account'), route('account.orders'), route('account.order', $order), route('account.quotes'),
            route('account.quote', $quote), route('account.designs'), route('account.artwork'), route('account.profile'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_other_customers_records_are_hidden(): void
    {
        $theirs = Order::where('number', 'MKS-1046')->firstOrFail(); // belongs to Hira
        $this->get(route('account.order', $theirs))->assertNotFound();
    }

    public function test_approving_a_proof_does_not_change_production_or_payment(): void
    {
        $artwork = ArtworkFile::where('file_name', 'khan-family-front.png')->firstOrFail();
        $this->assertSame(ArtworkStatus::ProofSent, $artwork->status);

        Livewire::test(ProofCard::class, ['artwork' => $artwork])->call('approve');

        $this->assertSame(ArtworkStatus::Approved, $artwork->fresh()->status);
        $order = $artwork->order->fresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentStatus::Cod, $order->payment_status);
    }

    public function test_requesting_changes_needs_a_note(): void
    {
        $artwork = ArtworkFile::where('file_name', 'khan-family-front.png')->firstOrFail();

        Livewire::test(ProofCard::class, ['artwork' => $artwork])
            ->set('note', 'no')->call('sendChanges')->assertHasErrors('note')
            ->set('note', 'Please make the text bigger')->call('sendChanges')->assertHasNoErrors();

        $this->assertSame(ArtworkStatus::ChangesRequested, $artwork->fresh()->status);
    }

    public function test_accepting_a_quote_and_adding_it_to_the_cart(): void
    {
        $quote = Quote::where('number', 'Q-2034')->firstOrFail();

        Livewire::test(QuoteActions::class, ['quote' => $quote])->call('respond', true);
        $this->assertSame('accepted', $quote->fresh()->status->value);

        Livewire::test(QuoteActions::class, ['quote' => $quote->fresh()])->call('addToCart');
        $line = app(CartService::class)->items()->firstWhere('quote_id', $quote->id);
        $this->assertNotNull($line);
        $this->assertEquals(75 * 2650 + 5000, $line->line_total);
    }

    public function test_reorder_puts_lines_back_at_todays_prices(): void
    {
        $order = Order::where('number', 'MKS-1031')->firstOrFail(); // delivered: ready tee + custom polo

        $this->post(route('account.reorder', $order))->assertRedirect();

        $items = app(CartService::class)->items();
        $this->assertCount(2, $items);
        $this->assertEquals(2900, $items->firstWhere('order_type.value', 'standard')->line_total);
    }

    public function test_builder_and_bulk_order_pages_render(): void
    {
        foreach (['/customize', '/customize?path=garment', '/customize?path=transfers', '/customize?path=meter',
            '/customize?product=pullover-hoodie', '/customize?product=staff-polo-shirt', '/bulk-order', '/bulk-order?product=pullover-hoodie'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
