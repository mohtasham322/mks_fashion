<?php

namespace App\Livewire\Account;

use App\Models\ArtworkFile;
use App\Services\Artwork\ArtworkService;
use App\Services\Cart\CartException;
use App\Support\PrivateFiles;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** One artwork record with its latest proof: approve, request changes, or upload a late file (account.js proofCard). */
class ProofCard extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $artworkId;

    public bool $confirming = false;

    public bool $changing = false;

    public string $note = '';

    public $upload = null;

    public function mount(ArtworkFile $artwork): void
    {
        abort_unless($artwork->user_id === Auth::id() || $artwork->order?->user_id === Auth::id(), 404);
        $this->artworkId = $artwork->id;
    }

    private function artwork(): ArtworkFile
    {
        return ArtworkFile::with('proofs', 'order')->findOrFail($this->artworkId);
    }

    public function approve(ArtworkService $service): void
    {
        try {
            $service->approve($this->artwork(), Auth::user());
        } catch (CartException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }
        $this->confirming = false;
        $this->dispatch('toast', message: 'Proof approved — thank you!', type: 'success');
    }

    public function sendChanges(ArtworkService $service): void
    {
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:600']], [
            'note.min' => 'Please describe the change (at least 5 characters).',
            'note.required' => 'Please describe the change (at least 5 characters).',
        ]);
        try {
            $service->requestChanges($this->artwork(), Auth::user(), $this->note);
        } catch (CartException $e) {
            $this->addError('note', $e->getMessage());

            return;
        }
        $this->changing = false;
        $this->note = '';
        $this->dispatch('toast', message: 'Change request sent to the team.', type: 'success');
    }

    public function updatedUpload(): void
    {
        $service = app(ArtworkService::class);
        $this->validate(['upload' => PrivateFiles::rules()], PrivateFiles::messages('upload'));
        try {
            $service->upload($this->artwork(), Auth::user(), $this->upload);
        } catch (CartException $e) {
            $this->addError('upload', $e->getMessage());

            return;
        } finally {
            $this->upload = null;
        }
        $this->dispatch('toast', message: 'Artwork added — the team will review it.', type: 'success');
    }

    public function render()
    {
        $a = $this->artwork();
        $latest = $a->proofs->last();

        return view('livewire.account.proof-card', [
            'a' => $a,
            'latest' => $latest,
            'img' => PrivateFiles::url($latest?->preview_path ?? $a->preview_path),
            'download' => PrivateFiles::downloadUrl($a->file_path, $a->file_name),
            'label' => \App\Support\LineFormatter::artworkLabel($a->only(['kind', 'design_name', 'width', 'height', 'dim_unit', 'qty', 'area'])),
        ]);
    }
}
