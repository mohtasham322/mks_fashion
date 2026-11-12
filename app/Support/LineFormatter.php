<?php

namespace App\Support;

use App\Enums\OrderType;
use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\QuoteItem;
use App\Services\Pricing\PricingRules;
use App\Services\Pricing\PrintPricingService as PP;

/**
 * Human text for cart / order / quote lines — port of ui/components.js
 * specRows, lineSummary, qtyText, unitPriceText, artworkLabel, sizesText, optionText, areaText.
 * Works with CartItem, OrderItem and QuoteItem (all keep order_type / unit / qty / config).
 */
final class LineFormatter
{
    private static ?array $rules = null;

    private static function rules(): array
    {
        return self::$rules ??= PricingRules::get();
    }

    public static function type(CartItem|OrderItem|QuoteItem $item): OrderType
    {
        return $item->order_type ?? OrderType::Custom;
    }

    /** "100 pcs", "2.5 linear m", "1 quoted job" */
    public static function qtyText(CartItem|OrderItem|QuoteItem $item): string
    {
        return match ($item->unit) {
            'm' => PP::lengthText($item->qty),
            'job' => '1 quoted job',
            default => fmt_number($item->qty).' pcs',
        };
    }

    /** "Rs 49 / pc", "Rs 1,800 / linear m" */
    public static function unitPriceText(CartItem|OrderItem $item): string
    {
        if ($item->unit === 'job') {
            return 'Fixed quoted price';
        }
        if ($item instanceof CartItem && ! $item->priced) {
            return 'Priced after layout review';
        }
        $amount = $item->unit === 'm' && ! empty($item->breakdown['ppm']) ? $item->breakdown['ppm'] : $item->unit_price;

        return money($amount).($item->unit === 'm' ? ' / linear m' : ' / pc');
    }

    public static function sizesText(?array $sizes): string
    {
        return collect($sizes ?? [])->filter(fn ($q) => $q > 0)->map(fn ($q, $s) => $s.' × '.$q)->implode(', ');
    }

    public static function optionText(?Product $product, ?array $options): string
    {
        if (! $product || ! $options) {
            return '';
        }

        return collect($product->options ?? [])->map(function ($o) use ($options) {
            $v = collect($o['values'])->firstWhere('id', $options[$o['id']] ?? null);

            return $v ? $o['label'].': '.$v['label'] : '';
        })->filter()->implode(' · ');
    }

    public static function areaText(?array $areas): string
    {
        $r = self::rules()['printAreas'] ?? [];

        return collect($areas ?? [])->map(fn ($a) => $r[$a]['label'] ?? $a)->implode(', ');
    }

    public static function methodText(?string $m): string
    {
        return self::rules()['printMethods'][$m]['label'] ?? (string) $m;
    }

    /**
     * Exact specification rows [label, value] for any line (used on every screen).
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function specRows(CartItem|OrderItem|QuoteItem $item): array
    {
        $t = self::type($item);
        $cfg = $item->config ?? [];
        $pp = app(\App\Services\Pricing\PricingService::class)->print();
        $rows = [['Order type', $t->label()]];

        if ($t === OrderType::Transfer) {
            $d = $cfg['design'] ?? [];
            $mat = $pp->material($cfg['material'] ?? null);
            $unit = $d['unit'] ?? 'cm';
            $rows[] = ['Design', ($d['name'] ?? '' ?: 'Untitled design').(! empty($d['ref']) ? ' (ref '.$d['ref'].')' : '')];
            $rows[] = ['Print size', PP::dimText($d['width'] ?? 0, $d['height'] ?? 0, $unit)
                .($unit === 'in' ? ' ('.PP::dimText(PP::toCm($d['width'] ?? 0, 'in'), PP::toCm($d['height'] ?? 0, 'in'), 'cm').')' : '')];
            if ($band = ($item->breakdown['band'] ?? null)) {
                $rows[] = ['Size band', $band['label'].' — up to '.PP::dimText($band['maxW'], $band['maxH'], 'cm')];
            }
            $rows[] = ['Material', $mat ? $mat['label'].($mat['adhesive'] ? ' — self-adhesive' : ' — heat-applied, not adhesive') : ($cfg['material'] ?? '—')];
            $rows[] = ['Quantity', fmt_number($cfg['qty'] ?? $item->qty).' pcs'];
        } elseif ($t === OrderType::Meter) {
            $m = $pp->material($cfg['material'] ?? null);
            $rw = $pp->rollWidth($cfg['rollWidth'] ?? null);
            $individual = ($cfg['artworkMode'] ?? 'gang') === 'individual';
            $rows[] = ['Material', $m['label'] ?? ($cfg['material'] ?? '—')];
            $rows[] = ['Roll width', $rw ? $rw['label'].' — '.PP::widthText($rw['widthCm']) : ($cfg['rollWidth'] ?? '—')];
            $rows[] = ['Length', (float) ($cfg['length'] ?? 0) > 0
                ? PP::lengthText($cfg['length']).($individual ? ' (customer estimate — confirmed by layout review)' : '')
                : 'To be confirmed by layout review'];
            $rows[] = ['Artwork', $individual ? 'Individual designs for arrangement' : 'Prepared gang sheet'];
            foreach ($cfg['designs'] ?? [] as $i => $x) {
                $rows[] = ['Design '.($i + 1), ($x['name'] ?? '' ?: 'Untitled').' — '.PP::dimText($x['width'] ?? 0, $x['height'] ?? 0, $x['unit'] ?? 'cm').' × '.($x['repeat'] ?? 0).' copies'];
            }
            if (! empty($cfg['arrangement'])) {
                $rows[] = ['Arrangement', 'Artwork arrangement service requested'];
            }
            if ($individual || ! empty($cfg['arrangement'])) {
                $rows[] = ['Layout', 'Layout review required'];
            }
        } elseif ($t === OrderType::Quote) {
            $qi = $item->quote_items ?? ($item instanceof CartItem ? ($item->config['quoteItems'] ?? []) : []);
            foreach ($qi as $n => $q) {
                $tmp = new QuoteItem(['order_type' => $q['order_type'] ?? 'custom', 'unit' => $q['unit'] ?? 'pcs', 'qty' => $q['qty'] ?? 0, 'config' => $q['config'] ?? [], 'product_id' => $q['product_id'] ?? null]);
                foreach (array_slice(self::specRows($tmp), 1) as [$label, $value]) {
                    $rows[] = [(count($qi) > 1 ? ($n + 1).'. ' : '').$label, $value];
                }
            }
        } else {
            $p = $item->product_id ? $item->product : null;
            if (! empty($cfg['color'])) {
                $rows[] = ['Colour', Mockup::colorName($cfg['color'])];
            }
            if ($o = self::optionText($p, $cfg['options'] ?? [])) {
                $rows[] = ['Options', $o];
            }
            if (! empty($cfg['sizes'])) {
                $rows[] = ['Sizes', self::sizesText($cfg['sizes'])];
            }
            if (! empty($cfg['areas'])) {
                $rows[] = ['Print locations', self::areaText($cfg['areas'])];
            }
            if (! empty($cfg['method'])) {
                $rows[] = ['Method', self::methodText($cfg['method'])];
            }
            $rows[] = ['Quantity', fmt_number($item->qty).' pcs'];
        }

        return $rows;
    }

    /** One-line description of a configured line (cart, orders, quotes). */
    public static function summary(CartItem|OrderItem|QuoteItem $item): string
    {
        $t = self::type($item);
        if (in_array($t, [OrderType::Transfer, OrderType::Meter, OrderType::Quote], true)) {
            return collect(array_slice(self::specRows($item), 1))->reject(fn ($r) => $r[0] === 'Quantity')->pluck(1)->implode(' · ');
        }

        $cfg = $item->config ?? [];
        $p = $item->product_id ? $item->product : null;
        $parts = [];
        if (! empty($cfg['color'])) {
            $parts[] = Mockup::colorName($cfg['color']);
        }
        if ($o = self::optionText($p, $cfg['options'] ?? [])) {
            $parts[] = $o;
        }
        if (! empty($cfg['areas'])) {
            $parts[] = self::areaText($cfg['areas']).(! empty($cfg['method']) ? ' · '.self::methodText($cfg['method']) : '');
        }

        return implode(' · ', $parts);
    }

    /** Label for an artwork entry (array from cart_items.artwork, or ArtworkFile attributes). */
    public static function artworkLabel(array $a): string
    {
        $kind = $a['kind'] ?? null;
        $dims = ! empty($a['width']) ? ' — '.PP::dimText($a['width'], $a['height'] ?? 0, $a['dimUnit'] ?? $a['dim_unit'] ?? 'cm') : '';
        if ($kind === 'gang-sheet') {
            return 'Gang sheet'.$dims;
        }
        $name = $a['designName'] ?? $a['design_name'] ?? null;
        if ($name || $kind === 'design') {
            return ($name ?: 'Design').$dims.(! empty($a['qty']) ? ' × '.$a['qty'] : '');
        }
        $area = $a['area'] ?? null;

        return self::rules()['printAreas'][$area]['label'] ?? ($area === 'main' || ! $area ? 'Artwork' : $area);
    }

    /** Order-type badge [tone, icon, label] (ui.orderTypeBadge). */
    public static function typeBadge(CartItem|OrderItem|QuoteItem $item): array
    {
        $t = self::type($item);

        return [
            match ($t) { OrderType::Standard => 'standard', OrderType::Quote, OrderType::Service => 'quote', OrderType::Custom => 'custom', default => 'dark' },
            match ($t) { OrderType::Meter => 'ruler', OrderType::Transfer => 'layers', OrderType::Standard => 'tag', OrderType::Quote => 'clipboard', default => 'palette' },
            $t->label(),
        ];
    }
}
