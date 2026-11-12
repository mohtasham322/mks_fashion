<?php

namespace App\Livewire\Admin;

use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\MeterPrice;
use App\Models\PricingTier;
use App\Models\PrintMaterial;
use App\Models\PrintSizeBand;
use App\Models\RollWidth;
use App\Models\Setting;
use App\Services\Pricing\PricingRules;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Print services (admin/print-services.js): print-only ordering — ordering units, materials, size bands,
 * roll widths, price per linear metre, minimums / increments, piece + length tiers, arrangement service,
 * with live calculators that use the unsaved values. Saves to print_materials, print_size_bands,
 * roll_widths, meter_prices, pricing_tiers (dtf, meter) and the "print_only" setting.
 */
class PrintServices extends Component
{
    use AdminComponent;

    public array $paths = ['transfers' => true, 'meter' => true];

    public string $dimensionUnit = 'cm';

    public array $materials = [];

    public array $bands = [];

    public array $rolls = [];

    /** material code => roll code => price ('' = not offered) */
    public array $ppm = [];

    public array $transfers = [];

    public array $meter = [];

    public array $tiers = [];

    public bool $dirty = false;

    public array $calcT = [];

    public array $calcM = [];

    protected function permission(): ?Permission
    {
        return Permission::Pricing;
    }

    public function mount(): void
    {
        $this->load();
        $this->calcT = ['material' => $this->materials[0]['code'] ?? null, 'w' => 10, 'h' => 10, 'qty' => 100];
        $this->calcM = ['material' => collect($this->materials)->firstWhere('forMeter', true)['code'] ?? null, 'rollWidth' => $this->rolls[0]['code'] ?? null, 'length' => 2.5, 'designs' => 0, 'arrangement' => false];
    }

    private function load(): void
    {
        $po = Setting::get('print_only', []);
        $this->paths = ['transfers' => (bool) ($po['paths']['transfers'] ?? true), 'meter' => (bool) ($po['paths']['meter'] ?? true)];
        $this->dimensionUnit = ($po['dimensionUnit'] ?? 'cm') === 'in' ? 'in' : 'cm';
        $this->transfers = [
            'minQtyPerDesign' => (int) ($po['transfers']['minQtyPerDesign'] ?? 1),
            'qtyStep' => (int) ($po['transfers']['qtyStep'] ?? 1),
            'maxInstantQtyPerDesign' => (int) ($po['transfers']['maxInstantQtyPerDesign'] ?? 2000),
        ];
        $a = $po['meter']['arrangement'] ?? [];
        $this->meter = [
            'minLength' => (float) ($po['meter']['minLength'] ?? 0.5),
            'lengthStep' => (float) ($po['meter']['lengthStep'] ?? 0.1),
            'allowDecimal' => (bool) ($po['meter']['allowDecimal'] ?? true),
            'maxInstantLength' => (float) ($po['meter']['maxInstantLength'] ?? 30),
            'arrangement' => ['enabled' => (bool) ($a['enabled'] ?? false), 'label' => (string) ($a['label'] ?? 'Artwork arrangement'), 'flatFee' => (float) ($a['flatFee'] ?? 0), 'perDesignFee' => (float) ($a['perDesignFee'] ?? 0)],
        ];

        $this->materials = PrintMaterial::orderBy('sort')->get()->map(fn ($m) => [
            'code' => $m->code, 'label' => $m->label, 'kind' => $m->kind, 'adhesive' => (bool) $m->is_adhesive,
            'forPieces' => (bool) $m->for_pieces, 'forMeter' => (bool) $m->for_meter, 'pieceMultiplier' => (float) $m->piece_multiplier,
            'active' => (bool) $m->active, 'note' => (string) $m->note,
        ])->all();
        $this->bands = PrintSizeBand::orderBy('sort')->get()->map(fn ($b) => ['code' => $b->code, 'label' => $b->label, 'maxW' => (float) $b->max_w_cm, 'maxH' => (float) $b->max_h_cm, 'price' => (float) $b->price_per_piece])->all();
        $this->rolls = RollWidth::orderBy('sort')->get()->map(fn ($r) => ['code' => $r->code, 'label' => $r->label, 'widthCm' => (float) $r->width_cm, 'active' => (bool) $r->active])->all();

        $this->ppm = [];
        foreach ($this->materials as $m) {
            foreach ($this->rolls as $r) {
                $this->ppm[$m['code']][$r['code']] = '';
            }
        }
        foreach (MeterPrice::with(['material', 'rollWidth'])->get() as $mp) {
            $this->ppm[$mp->material->code][$mp->rollWidth->code] = (string) (float) $mp->price_per_linear_m;
        }

        $this->tiers = [];
        foreach (['dtf' => 'pcs', 'meter' => 'm'] as $set => $unit) {
            $rows = PricingTier::where('tier_set', $set)->orderBy('min')->get();
            $this->tiers[$set] = [
                'label' => $rows->first()?->tier_set_label ?: ($set === 'dtf' ? 'Transfers (pieces)' : 'Metre printing (length)'),
                'unit' => $unit,
                'tiers' => $rows->map(fn ($t) => ['min' => (float) $t->min, 'discountPct' => (float) $t->discount_pct, 'label' => $t->label])->all() ?: [['min' => $set === 'dtf' ? 1 : 0, 'discountPct' => 0, 'label' => 'Standard']],
            ];
        }
    }

    public function updated($name): void
    {
        if (! str_starts_with($name, 'calc')) {
            $this->dirty = true;
        }
    }

    /* ---------------- rows ---------------- */

    private static function code(string $prefix): string
    {
        return $prefix.Str::lower(Str::random(4));
    }

    public function addMaterial(): void
    {
        $code = self::code('mat-');
        $this->materials[] = ['code' => $code, 'label' => 'New material', 'kind' => 'transfer', 'adhesive' => false, 'forPieces' => true, 'forMeter' => true, 'pieceMultiplier' => 1, 'active' => false, 'note' => ''];
        foreach ($this->rolls as $r) {
            $this->ppm[$code][$r['code']] = '';
        }
        $this->dirty = true;
    }

    public function removeMaterial(int $i): void
    {
        if (count($this->materials) <= 1 || ! isset($this->materials[$i])) {
            return;
        }
        unset($this->ppm[$this->materials[$i]['code']], $this->materials[$i]);
        $this->materials = array_values($this->materials);
        $this->dirty = true;
    }

    public function addBand(): void
    {
        $last = end($this->bands) ?: ['maxW' => 0, 'maxH' => 0, 'price' => 0];
        $this->bands[] = ['code' => self::code('b'), 'label' => 'New band', 'maxW' => (float) $last['maxW'] + 10, 'maxH' => (float) $last['maxH'] + 10, 'price' => (float) $last['price'] + 100];
        $this->dirty = true;
    }

    public function removeBand(int $i): void
    {
        if (count($this->bands) <= 1) {
            return;
        }
        unset($this->bands[$i]);
        $this->bands = array_values($this->bands);
        $this->dirty = true;
    }

    public function addRoll(): void
    {
        $code = self::code('rw');
        $this->rolls[] = ['code' => $code, 'label' => 'New roll', 'widthCm' => 40, 'active' => false];
        foreach ($this->materials as $m) {
            $this->ppm[$m['code']][$code] = '';
        }
        $this->dirty = true;
    }

    public function removeRoll(int $i): void
    {
        if (count($this->rolls) <= 1 || ! isset($this->rolls[$i])) {
            return;
        }
        $code = $this->rolls[$i]['code'];
        foreach ($this->ppm as $mat => $row) {
            unset($this->ppm[$mat][$code]);
        }
        unset($this->rolls[$i]);
        $this->rolls = array_values($this->rolls);
        if (($this->calcM['rollWidth'] ?? null) === $code) {
            $this->calcM['rollWidth'] = $this->rolls[0]['code'];
        }
        $this->dirty = true;
    }

    public function addTier(string $set): void
    {
        if (! isset($this->tiers[$set])) {
            return;
        }
        $list = $this->tiers[$set]['tiers'];
        $last = end($list);
        $this->tiers[$set]['tiers'][] = ['min' => $last['min'] ? (float) $last['min'] * 2 : 10, 'discountPct' => min(90, (float) $last['discountPct'] + 5), 'label' => 'New tier'];
        $this->dirty = true;
    }

    public function removeTier(string $set, int $i): void
    {
        if ($i === 0 || ! isset($this->tiers[$set]['tiers'][$i])) {
            return;
        }
        unset($this->tiers[$set]['tiers'][$i]);
        $this->tiers[$set]['tiers'] = array_values($this->tiers[$set]['tiers']);
        $this->dirty = true;
    }

    /* ---------------- rules for the calculators ---------------- */

    private function settingValue(): array
    {
        return array_replace_recursive(Setting::get('print_only', []), [
            'paths' => ['transfers' => (bool) $this->paths['transfers'], 'meter' => (bool) $this->paths['meter']],
            'dimensionUnit' => $this->dimensionUnit,
            'transfers' => array_map('intval', $this->transfers) + ['tierSet' => 'dtf'],
            'meter' => [
                'minLength' => (float) $this->meter['minLength'], 'lengthStep' => (float) $this->meter['lengthStep'],
                'allowDecimal' => (bool) $this->meter['allowDecimal'], 'maxInstantLength' => (float) $this->meter['maxInstantLength'],
                'tierSet' => 'meter',
                'arrangement' => [
                    'enabled' => (bool) $this->meter['arrangement']['enabled'], 'label' => trim((string) $this->meter['arrangement']['label']),
                    'flatFee' => (float) $this->meter['arrangement']['flatFee'], 'perDesignFee' => (float) $this->meter['arrangement']['perDesignFee'],
                ],
            ],
        ]);
    }

    private function draftRules(): array
    {
        $r = PricingRules::get();
        $po = $this->settingValue();
        $po['materials'] = array_map(fn ($m) => [
            'id' => $m['code'], 'label' => $m['label'], 'kind' => $m['kind'], 'adhesive' => (bool) $m['adhesive'], 'active' => (bool) $m['active'],
            'forPieces' => (bool) $m['forPieces'], 'forMeter' => (bool) $m['forMeter'], 'pieceMultiplier' => (float) $m['pieceMultiplier'], 'note' => $m['note'],
        ], $this->materials);
        $po['transfers']['sizeBands'] = array_map(fn ($b) => ['id' => $b['code'], 'label' => $b['label'], 'maxW' => (float) $b['maxW'], 'maxH' => (float) $b['maxH'], 'price' => (float) $b['price']], $this->bands);
        $po['meter']['rollWidths'] = array_map(fn ($rw) => ['id' => $rw['code'], 'label' => $rw['label'], 'widthCm' => (float) $rw['widthCm'], 'active' => (bool) $rw['active']], $this->rolls);
        $ppm = [];
        foreach ($this->ppm as $mat => $row) {
            foreach ($row as $roll => $v) {
                if ($v !== '' && $v !== null && is_numeric($v)) {
                    $ppm[$mat][$roll] = (float) $v;
                }
            }
        }
        $po['meter']['pricePerMeter'] = $ppm;
        $r['printOnly'] = $po;
        foreach ($this->tiers as $set => $ts) {
            $list = array_map(fn ($t) => ['min' => (float) $t['min'], 'discountPct' => (float) $t['discountPct'], 'label' => (string) $t['label']], $ts['tiers']);
            usort($list, fn ($a, $b) => $a['min'] <=> $b['min']);
            $r['tierSets'][$set] = ['label' => $ts['label'], 'tiers' => $list];
        }

        return $r;
    }

    /* ---------------- save ---------------- */

    public function save(): void
    {
        $this->validate([
            'dimensionUnit' => ['required', 'in:cm,in'],
            'materials.*.label' => ['required', 'string', 'max:120'],
            'materials.*.kind' => ['required', 'in:transfer,sticker'],
            'materials.*.pieceMultiplier' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'materials.*.note' => ['nullable', 'string', 'max:255'],
            'bands.*.label' => ['required', 'string', 'max:60'],
            'bands.*.maxW' => ['required', 'numeric', 'gt:0'],
            'bands.*.maxH' => ['required', 'numeric', 'gt:0'],
            'bands.*.price' => ['required', 'numeric', 'min:0'],
            'rolls.*.label' => ['required', 'string', 'max:60'],
            'rolls.*.widthCm' => ['required', 'numeric', 'gt:0'],
            'ppm.*.*' => ['nullable', 'numeric', 'min:0'],
            'transfers.minQtyPerDesign' => ['required', 'integer', 'min:1'],
            'transfers.qtyStep' => ['required', 'integer', 'min:1'],
            'transfers.maxInstantQtyPerDesign' => ['required', 'integer', 'min:1'],
            'meter.minLength' => ['required', 'numeric', 'gt:0'],
            'meter.lengthStep' => ['required', 'numeric', 'gt:0'],
            'meter.maxInstantLength' => ['required', 'numeric', 'min:1'],
            'meter.arrangement.label' => ['required', 'string', 'max:120'],
            'meter.arrangement.flatFee' => ['required', 'numeric', 'min:0'],
            'meter.arrangement.perDesignFee' => ['required', 'numeric', 'min:0'],
            'tiers.*.tiers.*.min' => ['required', 'numeric', 'min:0'],
            'tiers.*.tiers.*.discountPct' => ['required', 'numeric', 'min:0', 'max:90'],
            'tiers.*.tiers.*.label' => ['required', 'string', 'max:60'],
        ], [
            'bands.*.maxW.*' => 'Every size band needs a width and height above 0.',
            'bands.*.maxH.*' => 'Every size band needs a width and height above 0.',
            'rolls.*.widthCm.*' => 'Every roll needs a width above 0.',
            'tiers.*.tiers.*.discountPct.*' => 'Tier discounts must be between 0 and 90%.',
            'meter.minLength.*' => 'Minimum length must be above 0.',
            'meter.lengthStep.*' => 'Length increment must be above 0.',
            '*.required' => 'Fill in every field (use 0 for free).',
        ]);

        $problems = [];
        if (! collect($this->materials)->contains('active', true)) {
            $problems[] = 'Keep at least one active material.';
        }
        if ($this->paths['meter'] && ! collect($this->rolls)->contains('active', true)) {
            $problems[] = 'Printing by the metre needs at least one active roll width.';
        }
        if (! $this->paths['transfers'] && ! $this->paths['meter']) {
            $problems[] = 'Keep at least one ordering unit (pieces or linear metres) switched on.';
        }
        foreach ($this->tiers as $set => $ts) {
            $mins = array_map(fn ($t) => (float) $t['min'], $ts['tiers']);
            sort($mins);
            $floor = $set === 'meter' ? (float) $this->meter['minLength'] : 1;
            if (($mins[0] ?? 0) > $floor) {
                $problems[] = $ts['label'].': the first tier must start at or below the minimum.';
            }
            if (count($mins) !== count(array_unique($mins))) {
                $problems[] = $ts['label'].': two tiers can’t start at the same amount.';
            }
        }
        if ($problems) {
            throw ValidationException::withMessages(['print' => $problems[0]]);
        }

        DB::transaction(function () {
            // Materials
            PrintMaterial::whereNotIn('code', array_column($this->materials, 'code'))->delete();
            foreach ($this->materials as $i => $m) {
                PrintMaterial::updateOrCreate(['code' => $m['code']], [
                    'label' => trim($m['label']), 'kind' => $m['kind'], 'is_adhesive' => (bool) $m['adhesive'],
                    'for_pieces' => (bool) $m['forPieces'], 'for_meter' => (bool) $m['forMeter'],
                    'piece_multiplier' => (float) $m['pieceMultiplier'], 'active' => (bool) $m['active'],
                    'note' => trim((string) $m['note']) ?: null, 'sort' => $i,
                ]);
            }
            // Size bands
            PrintSizeBand::whereNotIn('code', array_column($this->bands, 'code'))->delete();
            foreach ($this->bands as $i => $b) {
                PrintSizeBand::updateOrCreate(['code' => $b['code']], ['label' => trim($b['label']), 'max_w_cm' => (float) $b['maxW'], 'max_h_cm' => (float) $b['maxH'], 'price_per_piece' => (float) $b['price'], 'sort' => $i]);
            }
            // Roll widths
            RollWidth::whereNotIn('code', array_column($this->rolls, 'code'))->delete();
            foreach ($this->rolls as $i => $r) {
                RollWidth::updateOrCreate(['code' => $r['code']], ['label' => trim($r['label']), 'width_cm' => (float) $r['widthCm'], 'active' => (bool) $r['active'], 'sort' => $i]);
            }
            // Prices per linear metre
            $matIds = PrintMaterial::pluck('id', 'code');
            $rollIds = RollWidth::pluck('id', 'code');
            foreach ($this->materials as $m) {
                foreach ($this->rolls as $r) {
                    $v = $this->ppm[$m['code']][$r['code']] ?? '';
                    $key = ['print_material_id' => $matIds[$m['code']], 'roll_width_id' => $rollIds[$r['code']]];
                    if ($v === '' || $v === null || ! $m['forMeter']) {
                        MeterPrice::where($key)->delete();
                    } else {
                        MeterPrice::updateOrCreate($key, ['price_per_linear_m' => (float) $v]);
                    }
                }
            }
            // Tiers
            foreach ($this->tiers as $set => $ts) {
                PricingTier::where('tier_set', $set)->delete();
                foreach ($ts['tiers'] as $t) {
                    PricingTier::create(['tier_set' => $set, 'tier_set_label' => $ts['label'], 'min' => (float) $t['min'], 'discount_pct' => (float) $t['discountPct'], 'label' => trim($t['label'])]);
                }
            }
            Setting::put('print_only', $this->settingValue());
        });

        PricingRules::flush();
        $this->dirty = false;
        $this->load();
        $this->toast('Print services saved — the builder uses the new settings.');
    }

    public function render()
    {
        $svc = new PricingService($this->draftRules());
        $pp = $svc->print();
        $t = $this->calcT;
        $m = $this->calcM;
        try {
            $eT = $pp->transfer(['material' => $t['material'], 'design' => ['name' => 'Calc', 'width' => (float) $t['w'], 'height' => (float) $t['h'], 'unit' => $this->dimensionUnit], 'qty' => (int) $t['qty']]);
        } catch (\Throwable) {
            $eT = ['valid' => false, 'errors' => ['Can’t calculate with these values.']];
        }
        $designs = [];
        for ($i = 0; $i < min(50, max(0, (int) $m['designs'])); $i++) {
            $designs[] = ['name' => 'D'.$i, 'width' => 10, 'height' => 10, 'unit' => 'cm', 'repeat' => 1];
        }
        try {
            $eM = $pp->meter(['material' => $m['material'], 'rollWidth' => $m['rollWidth'], 'length' => (float) $m['length'], 'artworkMode' => $designs ? 'individual' : 'gang', 'designs' => $designs, 'arrangement' => (bool) $m['arrangement']]);
        } catch (\Throwable) {
            $eM = ['valid' => false, 'errors' => ['Can’t calculate with these values.']];
        }

        return view('livewire.admin.print-services', [
            'cur' => setting('store.currencySymbol', 'Rs'),
            'eT' => $eT,
            'eM' => $eM,
        ]);
    }
}
