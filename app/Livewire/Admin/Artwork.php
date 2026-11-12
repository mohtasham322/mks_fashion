<?php

namespace App\Livewire\Admin;

use App\Enums\ArtworkStatus;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\ArtworkFile;
use App\Services\Admin\ArtworkWorkflow;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Artwork & proofs queue (admin/artwork.js): tabs by status, review modal, proof upload, approve / request revision. */
class Artwork extends Component
{
    use AdminComponent, WithFileUploads, WithPagination;

    #[Url(except: 'needs')]
    public string $status = 'needs';

    /** Artwork open in the review modal (?id= deep link from orders / dashboard). */
    #[Url(as: 'id', except: null)]
    public ?int $openId = null;

    public $proof = null;

    public string $note = '';

    protected function permission(): ?Permission
    {
        return Permission::Artwork;
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function open(int $id): void
    {
        $this->resetReview();
        $this->openId = $id;
    }

    public function close(): void
    {
        $this->resetReview();
        $this->openId = null;
    }

    private function resetReview(): void
    {
        $this->reset('proof', 'note');
        $this->resetValidation();
    }

    public function updatedProof(): void
    {
        $this->validate(['proof' => ['file', 'max:25600', 'extensions:png,jpg,jpeg,webp,svg']], [
            'proof.max' => 'Proof images must be 25 MB or smaller.',
            'proof.extensions' => 'Use a PNG, JPG, WEBP or SVG image for the proof.',
        ]);
    }

    private function artwork(): ArtworkFile
    {
        return ArtworkFile::with(['order', 'item', 'proofs', 'histories'])->findOrFail($this->openId);
    }

    public function requestRevision(ArtworkWorkflow $wf): void
    {
        $this->validate(['note' => ['required', 'string', 'max:1000']], ['note.required' => 'Explain what the customer needs to change.']);
        $wf->requestRevision($this->artwork(), $this->note, $this->staff());
        $this->close();
        $this->toast('Revision requested — the customer has been notified.');
    }

    public function sendProof(ArtworkWorkflow $wf): void
    {
        $a = $this->artwork();
        $this->validate([
            'note' => ['required', 'string', 'max:1000'],
            'proof' => [$a->file_path ? 'nullable' : 'required', 'file', 'max:25600', 'extensions:png,jpg,jpeg,webp,svg'],
        ], [
            'note.required' => 'Add a short note for the customer.',
            'proof.required' => 'Upload a proof image first.',
            'proof.max' => 'Proof images must be 25 MB or smaller.',
            'proof.extensions' => 'Use a PNG, JPG, WEBP or SVG image for the proof.',
        ]);
        $wf->sendProof($a, $this->proof, $this->note, $this->staff());
        $this->close();
        $this->toast('Proof sent — the customer can approve it in their account.');
    }

    public function approve(ArtworkWorkflow $wf): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $wf->approve($this->artwork(), $this->note, $this->staff());
        $this->close();
        $this->toast('Artwork approved for print.');
    }

    public function render()
    {
        $counts = ArtworkFile::query()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $needs = collect(ArtworkStatus::needsStaffAction())->sum(fn ($s) => $counts[$s->value] ?? 0);

        $list = ArtworkFile::with(['order', 'item', 'proofs'])
            ->when($this->status === 'needs', fn ($q) => $q->needsStaffAction())
            ->when($this->status !== 'needs' && ArtworkStatus::tryFrom($this->status), fn ($q) => $q->where('status', $this->status))
            ->latest('updated_at')->paginate(24);

        $review = null;
        if ($this->openId) {
            $review = ArtworkFile::with(['order', 'item', 'proofs', 'histories'])->find($this->openId);
            if (! $review) {
                $this->openId = null;
            }
        }

        return view('livewire.admin.artwork', [
            'list' => $list,
            'counts' => $counts,
            'needs' => $needs,
            'total' => $counts->sum(),
            'review' => $review,
        ]);
    }
}
