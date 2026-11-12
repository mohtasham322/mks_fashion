<?php

namespace App\Livewire\Admin;

use App\Enums\CatalogStatus;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Faq;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** Homepage content (admin/content.js): announcement bar, hero, featured products, testimonials, FAQs. */
class Content extends Component
{
    use AdminComponent;

    public const HERO_PHOTOS = ['studio-rack-tees.jpg', 'dtf-heat-press.jpg', 'dtf-printer-studio.jpg', 'ready-design-tees.jpg', 'folded-brand-tees.jpg'];

    public const MAX_FEATURED = 8;

    public array $announcement = [];

    public array $hero = [];

    /** product slugs in display order */
    public array $featured = [];

    public string $addFeatured = '';

    public array $testimonials = [];

    public array $faqs = [];

    public bool $dirty = false;

    protected function permission(): ?Permission
    {
        return Permission::Content;
    }

    public function mount(): void
    {
        $this->load();
    }

    private function load(): void
    {
        $home = Setting::get('home', []);
        $a = $home['announcement'] ?? [];
        $this->announcement = ['enabled' => (bool) ($a['enabled'] ?? false), 'text' => (string) ($a['text'] ?? ''), 'linkText' => (string) ($a['linkText'] ?? ''), 'link' => (string) ($a['link'] ?? '')];
        $h = $home['hero'] ?? [];
        $this->hero = [];
        foreach (['eyebrow', 'line1', 'line2', 'accent', 'lead', 'primaryLabel', 'primaryLink', 'secondaryLabel', 'secondaryLink'] as $k) {
            $this->hero[$k] = (string) ($h[$k] ?? '');
        }
        $this->hero['image'] = (string) ($h['image'] ?? self::HERO_PHOTOS[0]);
        $this->featured = array_values($home['featuredProducts'] ?? []);
        $this->testimonials = Testimonial::orderBy('sort')->get()->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'role' => (string) $t->role, 'body' => $t->body, 'rating' => (int) $t->rating, 'active' => (bool) $t->active])->all();
        $this->faqs = Faq::orderBy('sort')->get()->map(fn ($f) => ['id' => $f->id, 'category' => $f->category, 'question' => $f->question, 'answer' => $f->answer, 'show_on_home' => (bool) $f->show_on_home, 'active' => (bool) $f->active])->all();
    }

    public function updated($name): void
    {
        if ($name !== 'addFeatured') {
            $this->dirty = true;
        }
    }

    public function updatedAddFeatured($slug): void
    {
        if ($slug && count($this->featured) < self::MAX_FEATURED && ! in_array($slug, $this->featured, true) && Product::where('slug', $slug)->exists()) {
            $this->featured[] = $slug;
            $this->dirty = true;
        }
        $this->addFeatured = '';
    }

    public function moveFeatured(int $i, int $dir): void
    {
        $j = $i + ($dir < 0 ? -1 : 1);
        if (! isset($this->featured[$i], $this->featured[$j])) {
            return;
        }
        [$this->featured[$i], $this->featured[$j]] = [$this->featured[$j], $this->featured[$i]];
        $this->dirty = true;
    }

    public function removeFeatured(int $i): void
    {
        unset($this->featured[$i]);
        $this->featured = array_values($this->featured);
        $this->dirty = true;
    }

    public function addTestimonial(): void
    {
        $this->testimonials[] = ['id' => null, 'name' => '', 'role' => '', 'body' => '', 'rating' => 5, 'active' => true];
        $this->dirty = true;
    }

    public function removeTestimonial(int $i): void
    {
        unset($this->testimonials[$i]);
        $this->testimonials = array_values($this->testimonials);
        $this->dirty = true;
    }

    public function addFaq(): void
    {
        $this->faqs[] = ['id' => null, 'category' => 'Ordering', 'question' => '', 'answer' => '', 'show_on_home' => false, 'active' => true];
        $this->dirty = true;
    }

    public function removeFaq(int $i): void
    {
        unset($this->faqs[$i]);
        $this->faqs = array_values($this->faqs);
        $this->dirty = true;
    }

    public function moveFaq(int $i, int $dir): void
    {
        $j = $i + ($dir < 0 ? -1 : 1);
        if (! isset($this->faqs[$i], $this->faqs[$j])) {
            return;
        }
        [$this->faqs[$i], $this->faqs[$j]] = [$this->faqs[$j], $this->faqs[$i]];
        $this->dirty = true;
    }

    public function save(): void
    {
        $link = ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#'];
        $this->validate([
            'announcement.text' => [$this->announcement['enabled'] ? 'required' : 'nullable', 'string', 'max:140'],
            'announcement.linkText' => ['nullable', 'string', 'max:40'],
            'announcement.link' => $link,
            'hero.eyebrow' => ['nullable', 'string', 'max:80'],
            'hero.line1' => ['required', 'string', 'max:40'],
            'hero.line2' => ['nullable', 'string', 'max:40'],
            'hero.accent' => ['required', 'string', 'max:40'],
            'hero.lead' => ['nullable', 'string', 'max:220'],
            'hero.primaryLabel' => ['required', 'string', 'max:40'],
            'hero.primaryLink' => ['required', 'string', 'max:255', 'regex:#^(/|https?://)#'],
            'hero.secondaryLabel' => ['nullable', 'string', 'max:40'],
            'hero.secondaryLink' => $link,
            'hero.image' => ['required', 'in:'.implode(',', self::HERO_PHOTOS)],
            'testimonials.*.name' => ['required', 'string', 'max:100'],
            'testimonials.*.role' => ['nullable', 'string', 'max:100'],
            'testimonials.*.body' => ['required', 'string', 'max:300'],
            'testimonials.*.rating' => ['required', 'integer', 'between:1,5'],
            'faqs.*.category' => ['required', 'string', 'max:60'],
            'faqs.*.question' => ['required', 'string', 'max:255'],
            'faqs.*.answer' => ['required', 'string', 'max:3000'],
        ], [
            'hero.line1.required' => 'The hero headline can’t be empty.',
            'hero.accent.required' => 'The hero accent line can’t be empty.',
            '*.regex' => 'Links must start with / (a page on this site) or https://.',
            'testimonials.*.*.required' => 'Fill in or remove empty testimonials before publishing.',
            'faqs.*.*.required' => 'Fill in or remove empty FAQs before publishing.',
            'announcement.text.required' => 'Write the announcement message, or switch the bar off.',
        ]);

        DB::transaction(function () {
            Setting::put('home', array_merge(Setting::get('home', []), [
                'announcement' => ['enabled' => (bool) $this->announcement['enabled']] + array_map(fn ($v) => trim((string) $v), array_diff_key($this->announcement, ['enabled' => 1])),
                'hero' => array_map(fn ($v) => trim((string) $v), $this->hero),
                'featuredProducts' => array_values($this->featured),
            ]));

            $keep = [];
            foreach ($this->testimonials as $i => $t) {
                $row = ($t['id'] ? Testimonial::find($t['id']) : null) ?? new Testimonial;
                $row->fill([
                    'name' => trim($t['name']), 'role' => trim((string) $t['role']) ?: null, 'body' => trim($t['body']),
                    'rating' => (int) $t['rating'], 'active' => (bool) $t['active'], 'sort' => $i,
                ])->save();
                $keep[] = $row->id;
            }
            Testimonial::whereNotIn('id', $keep ?: [0])->delete();

            $keep = [];
            foreach ($this->faqs as $i => $f) {
                $row = ($f['id'] ? Faq::find($f['id']) : null) ?? new Faq;
                $row->fill([
                    'category' => trim($f['category']), 'question' => trim($f['question']), 'answer' => trim($f['answer']),
                    'show_on_home' => (bool) $f['show_on_home'], 'active' => (bool) $f['active'], 'sort' => $i,
                ])->save();
                $keep[] = $row->id;
            }
            Faq::whereNotIn('id', $keep ?: [0])->delete();
        });

        $this->dirty = false;
        $this->load();
        $this->toast('Homepage content published.', 'success', ['label' => 'View', 'href' => route('home')]);
    }

    public function render()
    {
        $all = Product::where('status', CatalogStatus::Active)->orderBy('name')->get(['id', 'name', 'slug']);
        $bySlug = Product::whereIn('slug', $this->featured)->get(['name', 'slug', 'status'])->keyBy('slug');

        return view('livewire.admin.content', [
            'featuredRows' => collect($this->featured)->map(fn ($s) => ['slug' => $s, 'product' => $bySlug[$s] ?? null])->all(),
            'available' => $all->reject(fn ($p) => in_array($p->slug, $this->featured, true)),
        ]);
    }
}
