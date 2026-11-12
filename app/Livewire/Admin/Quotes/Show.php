<?php

namespace App\Livewire\Admin\Quotes;

use App\Enums\OrderType;
use App\Enums\Permission;
use App\Enums\QuoteStatus;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Quote;
use App\Services\Admin\QuoteWorkflow;
use App\Services\Cart\CartException;
use App\Services\Pricing\PricingService;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Admin quote detail (admin/quote.js): request review, draft editor, send / accept / reject, convert to order. */
class Show extends Component
{
    use AdminComponent;

    #[Locked]
    public int $quoteId;

    /** @var list<array{label: string, qty: string|float, unit: string|float, unitLabel: string}> */
    public array $lines = [];

    public $discount = 0;

    public $shipping = 0;

    public $validDays = 14;

    public string $message = '';

    public bool $rejecting = false;

    public string $reason = '';

    public bool $confirmConvert = false;

    public string $note = '';

    protected function permission(): ?Permission
    {
        return Permission::Quotes;
    }

    public function mount(Quote $quote): void
    {
        $this->quoteId = $quote->id;
        $this->loadDraft($quote->load('lines'));
    }

    private function loadDraft(Quote $quote): void
    {
        $this->lines = $quote->lines->map(fn ($l) => [
            'label' => $l->label, 'qty' => (float) $l->qty, 'unit' => (float) $l->unit_price, 'unitLabel' => (string) $l->unit_label,
        ])->all();
        $this->discount = (float) $quote->draft_discount;
        $this->shipping = (float) $quote->draft_shipping;
        $this->validDays = $quote->valid_days ?: (int) setting('store.quoteValidityDays', 14);
        $this->message = (string) $quote->draft_message;
    }

    private function quote(): Quote
    {
        return Quote::with(['items.product', 'lines', 'files', 'histories', 'internalNotes', 'customer', 'order'])->findOrFail($this->quoteId);
    }

    public function addLine(): void
    {
        $this->lines[] = ['label' => '', 'qty' => 1, 'unit' => 0, 'unitLabel' => ''];
    }

    public function removeLine(int $i): void
    {
        unset($this->lines[$i]);
        $this->lines = array_values($this->lines);
    }

    public function prefill(QuoteWorkflow $wf): void
    {
        foreach ($wf->prefillLines($this->quote()) as $l) {
            $this->lines[] = ['label' => $l['label'], 'qty' => $l['qty'], 'unit' => $l['unit'], 'unitLabel' => (string) $l['unitLabel']];
        }
        $this->toast('Lines prefilled from online pricing — adjust before sending.', 'info');
    }

    private function persist(QuoteWorkflow $wf): bool
    {
        try {
            $wf->saveDraft($this->quote(), $this->lines, (float) $this->discount, (float) $this->shipping, (int) $this->validDays, $this->message, $this->staff());
        } catch (CartException $e) {
            $this->toast($e->getMessage(), 'error');

            return false;
        }

        return true;
    }

    public function saveDraft(QuoteWorkflow $wf): void
    {
        if ($this->persist($wf)) {
            $this->toast('Draft saved.');
        }
    }

    public function send(QuoteWorkflow $wf): void
    {
        if (! $this->lines) {
            $this->toast('Add at least one line first.', 'error');

            return;
        }
        if (! $this->persist($wf)) {
            return;
        }
        try {
            $wf->send($this->quote(), $this->staff());
        } catch (CartException $e) {
            $this->toast($e->getMessage(), 'error');

            return;
        }
        $this->toast('Quote sent. The customer can accept it in their account.');
    }

    public function setStatus(string $status, QuoteWorkflow $wf): void
    {
        $st = QuoteStatus::tryFrom($status);
        if (! $st || ! in_array($st, [QuoteStatus::Reviewing, QuoteStatus::Accepted], true)) {
            return;
        }
        $wf->setStatus($this->quote(), $st, null, $this->staff());
        $this->toast('Quote updated.');
    }

    public function reject(QuoteWorkflow $wf): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:3', 'max:500']], ['reason.*' => 'Add a short reason.']);
        $wf->setStatus($this->quote(), QuoteStatus::Rejected, $this->reason, $this->staff());
        $this->rejecting = false;
        $this->reason = '';
        $this->toast('Quote request rejected.');
    }

    public function convert(QuoteWorkflow $wf)
    {
        try {
            $order = $wf->convert($this->quote(), $this->staff());
        } catch (CartException $e) {
            $this->confirmConvert = false;
            $this->toast($e->getMessage(), 'error');

            return null;
        }
        session()->flash('toast', ['message' => 'Order '.$order->number.' created.', 'type' => 'success']);

        return $this->redirectRoute('admin.orders.show', $order, navigate: false);
    }

    public function addNote(): void
    {
        $this->validate(['note' => ['required', 'string', 'max:2000']], ['note.required' => 'Write a note first.']);
        $this->quote()->addInternalNote(trim($this->note), $this->staff());
        $this->note = '';
        $this->toast('Note added.');
    }

    public function render()
    {
        $quote = $this->quote();
        $pricing = app(PricingService::class);
        $sub = collect($this->lines)->sum(fn ($l) => (float) $l['qty'] * (float) $l['unit']);

        $estimates = [];
        foreach ($quote->items as $i) {
            if (! $i->product || ($i->config['method'] ?? null) === 'advise') {
                $estimates[$i->id] = null;

                continue;
            }
            try {
                $estimates[$i->id] = $pricing->estimate($i->product, $i->config ?? []);
            } catch (\Throwable) {
                $estimates[$i->id] = null;
            }
        }

        return view('livewire.admin.quotes.show', [
            'quote' => $quote,
            'locked' => in_array($quote->status, [QuoteStatus::Converted, QuoteStatus::Rejected], true),
            'canConvert' => $quote->lines->isNotEmpty() && in_array($quote->status, [QuoteStatus::Quoted, QuoteStatus::Accepted, QuoteStatus::Reviewing], true),
            'sub' => $sub,
            'total' => max(0, $sub - (float) $this->discount + (float) $this->shipping),
            'estimates' => $estimates,
            'pp' => $pricing->print(),
            'meterType' => OrderType::Meter,
        ]);
    }
}
