<?php

namespace App\Services\Pricing;

/**
 * Print-only pricing (no garment) — line-by-line port of frontend/assets/js/core/print-pricing.js.
 *
 * Two ordering units:
 *   - PIECES:        DTF transfers / print stickers ordered by quantity, priced by size band.
 *   - LINEAR METRES: printing by the metre at a chosen roll width. 1 linear metre = 1 m of roll
 *                    LENGTH at that width (NOT a square metre).
 *
 * We never infer how many designs fit on a roll, or how long a roll must be, from uploaded
 * images. When fit / arrangement needs a person, the result is flagged `layoutReview`.
 */
class PrintPricingService
{
    public const CM_PER_IN = 2.54;

    public function __construct(private array $rules, private PricingService $pricing) {}

    /* ---------------- formatting helpers ---------------- */

    public static function toCm(mixed $v, ?string $unit): float
    {
        return $unit === 'in' ? self::num($v) * self::CM_PER_IN : self::num($v);
    }

    /** "21 × 29.7 cm" */
    public static function dimText(mixed $w, mixed $h, ?string $unit = 'cm'): string
    {
        $f = fn ($x) => fmt_qty(round(self::num($x) * 10) / 10);

        return $f($w).' × '.$f($h).' '.($unit ?: 'cm');
    }

    /** "58 cm (22.8 in)" */
    public static function widthText(float $cm): string
    {
        return fmt_qty($cm).' cm ('.fmt_qty(round($cm / self::CM_PER_IN * 10) / 10).' in)';
    }

    /** "2.5 linear m" */
    public static function lengthText(mixed $m): string
    {
        return fmt_qty(round(self::num($m) * 100) / 100).' linear m';
    }

    /* ---------------- rule lookups ---------------- */

    private function cfg(): array
    {
        return $this->rules['printOnly'] ?? [];
    }

    /** @return list<array> active materials for 'pieces' or 'meter' */
    public function materials(string $scope): array
    {
        return array_values(array_filter($this->cfg()['materials'] ?? [], fn ($m) => $m['active'] && ($scope === 'meter' ? $m['forMeter'] : $m['forPieces'])));
    }

    public function material(?string $id): ?array
    {
        foreach ($this->cfg()['materials'] ?? [] as $m) {
            if ($m['id'] === $id) {
                return $m;
            }
        }

        return null;
    }

    public function rollWidths(): array
    {
        return array_values(array_filter($this->cfg()['meter']['rollWidths'] ?? [], fn ($r) => $r['active']));
    }

    public function rollWidth(?string $id): ?array
    {
        foreach ($this->cfg()['meter']['rollWidths'] ?? [] as $r) {
            if ($r['id'] === $id) {
                return $r;
            }
        }

        return null;
    }

    public function pricePerMeter(?string $materialId, ?string $rollId): ?float
    {
        $v = $this->cfg()['meter']['pricePerMeter'][$materialId][$rollId] ?? null;

        return $v === null || $v === '' ? null : self::num($v);
    }

    /** Smallest size band a design fits in (rotation allowed). Sizes in cm. */
    public function bandFor(float $wCm, float $hCm): ?array
    {
        $bands = $this->cfg()['transfers']['sizeBands'] ?? [];
        usort($bands, fn ($a, $b) => ($a['maxW'] * $a['maxH']) <=> ($b['maxW'] * $b['maxH']));
        $e = 1e-9;
        foreach ($bands as $b) {
            if (($wCm <= $b['maxW'] + $e && $hCm <= $b['maxH'] + $e) || ($hCm <= $b['maxW'] + $e && $wCm <= $b['maxH'] + $e)) {
                return $b;
            }
        }

        return null;
    }

    /** Validate a length against min / increment / decimal rules. Error string or null. */
    public function lengthError(mixed $length): ?string
    {
        $m = $this->cfg()['meter'];
        $L = self::num($length);
        if (! ($L > 0)) {
            return 'Enter the length you need in linear metres.';
        }
        if (empty($m['allowDecimal']) && round($L) != $L) {
            return 'Length must be a whole number of metres.';
        }
        if ($L < $m['minLength'] - 1e-9) {
            return 'Minimum length is '.fmt_qty($m['minLength']).' linear m.';
        }
        $step = (float) $m['lengthStep'];
        if ($step > 0) {
            $steps = $L / $step;
            if (abs($steps - round($steps)) > 1e-6) {
                $decimals = str_contains((string) $step, '.') ? strlen(explode('.', (string) $step)[1]) : 0;

                return 'Length must be in steps of '.fmt_qty($step).' m (e.g. '.number_format($m['minLength'] + $step, $decimals, '.', '').').';
            }
        }

        return null;
    }

    public static function blankEstimate(string $orderType, string $unit): array
    {
        return [
            'orderType' => $orderType, 'unit' => $unit, 'qty' => 0, 'lines' => [], 'perUnit' => [], 'setupFees' => 0.0,
            'gross' => 0.0, 'tierDiscount' => 0.0, 'total' => 0.0, 'unitAvg' => 0.0, 'tier' => null, 'nextTier' => null,
            'requiresQuote' => false, 'quoteReasons' => [], 'layoutReview' => false, 'errors' => [], 'warnings' => [],
            'requiresArtworkApproval' => true, 'priced' => true, 'band' => null, 'ppm' => null,
        ];
    }

    /* ---------------- estimates ---------------- */

    /**
     * DTF transfers / print stickers — ONE design line.
     * config: { material, design: { name, ref, width, height, unit }, qty }
     */
    public function transfer(array $config): array
    {
        $t = $this->cfg()['transfers'];
        $out = self::blankEstimate('transfer', 'pcs');
        $d = $config['design'] ?? [];
        $unit = $d['unit'] ?? ($this->cfg()['dimensionUnit'] ?? 'cm');
        $qty = (int) ($config['qty'] ?? 0);
        $out['qty'] = $qty;
        $mat = $this->material($config['material'] ?? null);
        $minQty = (int) ($t['minQtyPerDesign'] ?? 1) ?: 1;
        $step = (int) ($t['qtyStep'] ?? 1);

        if (! $mat || ! $mat['active'] || ! $mat['forPieces']) {
            $out['errors'][] = 'Choose a print material.';
        }
        if (! (self::num($d['width'] ?? 0) > 0) || ! (self::num($d['height'] ?? 0) > 0)) {
            $out['errors'][] = 'Enter the print width and height ('.$unit.').';
        }
        if ($qty < $minQty) {
            $out['errors'][] = 'Minimum quantity is '.$minQty.' per design.';
        }
        if ($qty && $step > 1 && $qty % $step) {
            $out['errors'][] = 'Quantity must be in multiples of '.$step.'.';
        }
        if ($out['errors']) {
            $out['valid'] = false;

            return $out;
        }

        $wCm = self::toCm($d['width'], $unit);
        $hCm = self::toCm($d['height'], $unit);
        $band = $this->bandFor($wCm, $hCm);
        $out['sizeCm'] = ['w' => $wCm, 'h' => $hCm];
        if (! $band) {
            $out['layoutReview'] = true;
            $out['requiresQuote'] = true;
            $out['priced'] = false;
            $out['quoteReasons'][] = 'Layout review required — '.self::dimText($d['width'], $d['height'], $unit).' is larger than the biggest configured size band.';
            $out['valid'] = true;

            return $out;
        }

        $out['band'] = $band;
        $mult = (float) ($mat['pieceMultiplier'] ?: 1);
        $unitPrice = round($band['price'] * $mult);
        $out['perUnit'][] = ['label' => 'Size band: '.$band['label'].' (up to '.self::dimText($band['maxW'], $band['maxH'], 'cm').')', 'amount' => $band['price']];
        if ($mult != 1) {
            $out['perUnit'][] = ['label' => $mat['label'].' (× '.fmt_qty($mult).')', 'amount' => $unitPrice - $band['price']];
        }
        $out['lines'][] = ['label' => $qty.' pcs × '.money($unitPrice), 'amount' => $unitPrice * $qty];
        $out['gross'] = $unitPrice * $qty;

        $tf = $this->pricing->tierFor($t['tierSet'] ?? 'dtf', $qty);
        $out['tier'] = $tf['tier'];
        if ($tf['tier'] && $tf['tier']['discountPct']) {
            $out['tierDiscount'] = round($out['gross'] * $tf['tier']['discountPct'] / 100);
        }
        if ($tf['next']) {
            $out['nextTier'] = ['min' => $tf['next']['min'], 'discountPct' => $tf['next']['discountPct'], 'needed' => $tf['next']['min'] - $qty, 'label' => $tf['next']['label'], 'unit' => 'pcs'];
        }
        if (! empty($t['maxInstantQtyPerDesign']) && $qty > $t['maxInstantQtyPerDesign']) {
            $out['requiresQuote'] = true;
            $out['quoteReasons'][] = 'More than '.$t['maxInstantQtyPerDesign'].' pieces of one design are priced by quote.';
        }
        $out['total'] = round($out['gross'] - $out['tierDiscount']);
        $out['unitAvg'] = $qty ? round($out['total'] / $qty, 2) : 0;
        $out['valid'] = true;

        return $out;
    }

    /**
     * Printing by the metre.
     * config: { material, rollWidth, length, artworkMode: 'gang'|'individual',
     *           designs: [{ name, width, height, unit, repeat }], arrangement: bool }
     * In 'individual' mode the length is the customer's ESTIMATE; staff confirm it (layout review).
     */
    public function meter(array $config): array
    {
        $m = $this->cfg()['meter'];
        $out = self::blankEstimate('meter', 'm');
        $mode = ($config['artworkMode'] ?? 'gang') === 'individual' ? 'individual' : 'gang';
        $mat = $this->material($config['material'] ?? null);
        $roll = $this->rollWidth($config['rollWidth'] ?? null);
        $L = self::num($config['length'] ?? 0);
        $out['qty'] = $L;
        $out['artworkMode'] = $mode;

        if (! $mat || ! $mat['active'] || ! $mat['forMeter']) {
            $out['errors'][] = 'Choose a print material.';
        }
        if (! $roll || ! $roll['active']) {
            $out['errors'][] = 'Choose a roll width.';
        }
        $ppm = $mat && $roll ? $this->pricePerMeter($mat['id'], $roll['id']) : null;
        if ($mat && $roll && $ppm === null) {
            $out['errors'][] = $mat['label'].' is not offered on the '.self::widthText($roll['widthCm']).' roll.';
        }

        if ($mode === 'individual') {
            $designs = array_values(array_filter($config['designs'] ?? []));
            if (! $designs) {
                $out['errors'][] = 'Add at least one design.';
            }
            foreach ($designs as $i => $d) {
                $n = $i + 1;
                $w = self::num($d['width'] ?? 0);
                $h = self::num($d['height'] ?? 0);
                if (! ($w > 0) || ! ($h > 0)) {
                    $out['errors'][] = 'Design '.$n.': enter its width and height.';
                }
                if (! ((int) ($d['repeat'] ?? 0) > 0)) {
                    $out['errors'][] = 'Design '.$n.': enter how many copies you need.';
                }
                if ($roll && $w > 0 && $h > 0) {
                    $wCm = self::toCm($w, $d['unit'] ?? 'cm');
                    $hCm = self::toCm($h, $d['unit'] ?? 'cm');
                    if (min($wCm, $hCm) > $roll['widthCm']) {
                        $out['errors'][] = 'Design '.$n.' is wider than the '.fmt_qty($roll['widthCm']).' cm roll in both directions.';
                    }
                }
            }
            $out['layoutReview'] = true;
            $out['requiresQuote'] = true;
            $out['quoteReasons'][] = 'Layout review required — our team arranges your designs and confirms the length before pricing is final.';
            if ($L > 0) {
                if ($le = $this->lengthError($L)) {
                    $out['errors'][] = $le;
                }
            } else {
                $out['priced'] = false;
            }
        } elseif ($lenErr = $this->lengthError($L)) {
            $out['errors'][] = $lenErr;
        }

        if ($out['errors']) {
            $out['valid'] = false;

            return $out;
        }

        $arr = $m['arrangement'] ?? [];
        if (! empty($config['arrangement']) && ! empty($arr['enabled'])) {
            $nDesigns = $mode === 'individual' ? count($config['designs'] ?? []) : 0;
            $out['setupFees'] = round($arr['flatFee'] + $arr['perDesignFee'] * $nDesigns);
            $out['layoutReview'] = true;
            if ($mode === 'gang') {
                $out['requiresQuote'] = true;
                $out['quoteReasons'][] = 'Layout review required — you asked our team to check and adjust your gang sheet.';
            }
        }

        if ($out['priced'] && $L > 0) {
            $out['perUnit'][] = ['label' => $mat['label'].', '.self::widthText($roll['widthCm']).' roll', 'amount' => $ppm, 'unitLabel' => 'per linear m'];
            $out['lines'][] = ['label' => self::lengthText($L).' × '.money($ppm).($mode === 'individual' ? ' (your estimate)' : ''), 'amount' => $ppm * $L];
            $out['gross'] = round($ppm * $L);
            $tf = $this->pricing->tierFor($m['tierSet'] ?? 'meter', $L);
            $out['tier'] = $tf['tier'];
            if ($tf['tier'] && $tf['tier']['discountPct']) {
                $out['tierDiscount'] = round($out['gross'] * $tf['tier']['discountPct'] / 100);
            }
            if ($tf['next'] && $tf['tier'] && $L >= $tf['tier']['min']) {
                $out['nextTier'] = ['min' => $tf['next']['min'], 'discountPct' => $tf['next']['discountPct'], 'needed' => round(($tf['next']['min'] - $L) * 100) / 100, 'label' => $tf['next']['label'], 'unit' => 'm'];
            }
        }
        if ($out['setupFees']) {
            $out['lines'][] = ['label' => $arr['label'] ?? 'Artwork arrangement', 'amount' => $out['setupFees']];
        }
        if (! empty($m['maxInstantLength']) && $L > $m['maxInstantLength']) {
            $out['requiresQuote'] = true;
            $out['quoteReasons'][] = 'Runs longer than '.fmt_qty($m['maxInstantLength']).' linear m are priced by quote.';
        }
        $out['total'] = round($out['gross'] - $out['tierDiscount'] + $out['setupFees']);
        $out['unitAvg'] = $L ? round(($out['total'] - $out['setupFees']) / $L) : 0;
        $out['ppm'] = $ppm;
        $out['valid'] = true;

        return $out;
    }

    private static function num(mixed $v): float
    {
        return is_numeric($v) ? (float) $v : 0.0;
    }
}
