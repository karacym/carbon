<?php

namespace App\Services;

use App\Models\EmissionSource;
use App\Models\ReportEmissionSource;
use Illuminate\Support\Collection;

/**
 * Inventory calculations shared by the company panel and the PDF report.
 * Rows are normalised arrays; emission values are tonnes CO₂e unless noted.
 */
class InventoryAnalyzer
{
    private const GAS_KEYS = ['co2', 'ch4', 'n2o', 'hfc', 'pfc', 'sf6', 'nf3', 'other', 'unsplit'];

    /** Legacy keyword mapping for records created before ISO subcategories existed. */
    private const LEGACY_KEYWORDS = [
        '2.1' => ['elektrik'],
        '1.1' => ['doğalgaz', 'doğal gaz', 'sabit yanma', 'jeneratör', 'kazan'],
        '1.2' => ['yakıt', 'dizel', 'motorin', 'benzin', 'lpg', 'hareketli'],
        '1.4' => ['soğutucu', 'kaçak', 'r-410', 'r-134', 'r-22', 'sf6'],
        '4.6' => ['wtt', 'iletim kaybı'],
        '3.1' => ['lojistik', 'nakliye', 'taşımacılık', 'kargo'],
        '3.3' => ['personel servis', 'işe gidiş', 'çalışan ulaşım'],
        '3.5' => ['seyahat', 'uçuş', 'uçak', 'otel'],
        '4.3' => ['atık'],
        '4.1' => ['hammadde', 'malzeme', 'kağıt', 'su tüketimi', 'ambalaj'],
    ];

    public function fromSnapshot(ReportEmissionSource $s): array
    {
        $kg = (float) $s->total_emission;
        $factor = $s->emissionFactor;
        $iso = $s->iso_category ?: $this->legacyIso((string) $s->category, (int) $s->scope);

        return $this->row([
            'id' => $s->emission_source_id,
            'name' => trim((string) $s->category),
            'facility' => $s->facility_name,
            'iso' => $iso,
            'scope' => (int) $s->scope,
            'scope3' => $s->scope3_category,
            'amount' => (float) $s->amount,
            'unit' => $s->unit,
            'factor' => (float) $s->emission_factor,
            'factor_source' => $s->emission_factor_source ?: null,
            'factor_year' => $s->emission_factor_year,
            'factor_document' => $s->source_document,
            'dq' => in_array((int) $s->tier, [1, 2, 3], true) ? (int) $s->tier : 3,
            'kg' => $kg,
            'data_source' => $s->data_source,
            'activity_u' => $s->activity_uncertainty ?? (float) (config('ghg.data_sources.'.$s->data_source.'.uncertainty') ?? 5),
            'factor_u' => $s->factor_uncertainty ?? (float) ($factor?->uncertainty ?? config('ghg.factor_uncertainty_by_tier.'.((int) $s->tier ?: 3))),
            'gas_type' => $s->gas_type,
            'gas_split' => $s->gas_split ?? $this->estimateSplit($kg, (float) $s->amount, $factor, (float) $s->emission_factor),
            'documented' => ! empty($s->supporting_documents),
        ]);
    }

    public function fromSource(EmissionSource $s): array
    {
        $factor = $s->emission_factor_id ? $s->emissionFactor : null;

        return $this->row([
            'id' => $s->id,
            'name' => $s->name,
            'facility' => $s->facility?->name,
            'iso' => $s->iso_category ?: ($factor?->isoCategory() ?? $this->legacyIso($s->name, (int) $s->scope)),
            'scope' => (int) $s->scope,
            'scope3' => $s->scope3_category,
            'amount' => (float) $s->amount,
            'unit' => $s->unit,
            'factor' => (float) $s->emission_factor,
            'factor_source' => $factor?->getSourceLabel() ?? ($s->custom_factor_source ?: null),
            'factor_year' => $factor?->source_year,
            'factor_document' => $factor?->source_document,
            'dq' => $factor?->tier ? (int) $factor->tier : 3,
            'kg' => (float) $s->total_emission,
            'data_source' => $s->data_source,
            'activity_u' => $s->activityUncertainty(),
            'factor_u' => $s->factorUncertainty(),
            'gas_type' => $s->gas_type,
            'gas_split' => $s->gasSplit(),
            'documented' => ! empty($s->supporting_documents),
        ]);
    }

    private function row(array $r): array
    {
        $categories = config('ghg.iso_categories');
        $iso = isset($categories[$r['iso']]) ? $r['iso'] : '6.1';
        $meta = $categories[$iso];
        $r['iso'] = $iso;
        $r['iso_group'] = (int) $iso[0];
        $r['scope'] = $meta['scope'];
        $r['scope3'] = $meta['scope'] === 3 ? ($r['scope3'] ?: $meta['scope3']) : null;
        $r['t'] = $r['kg'] / 1000;
        $r['combined_u'] = sqrt($r['activity_u'] ** 2 + $r['factor_u'] ** 2);
        $r['gas_split'] = array_merge(array_fill_keys(self::GAS_KEYS, 0.0), array_map('floatval', (array) $r['gas_split']));

        return $r;
    }

    public function legacyIso(string $name, int $scope): string
    {
        if ($scope === 2) {
            return '2.1';
        }
        $haystack = mb_strtolower($name);
        foreach (self::LEGACY_KEYWORDS as $iso => $keywords) {
            foreach ($keywords as $k) {
                $group = (int) $iso[0];
                if (str_contains($haystack, $k) && ($scope === 1 ? $group === 1 : $group >= 3)) {
                    return $iso;
                }
            }
        }

        return $scope === 1 ? '1.1' : '6.1';
    }

    private function estimateSplit(float $kg, float $amount, $factor, float $usedFactor): array
    {
        $split = array_fill_keys(self::GAS_KEYS, 0.0);
        if ($factor && (float) $factor->factor > 0 && abs((float) $factor->factor - $usedFactor) < 1e-6) {
            $split['co2'] = $amount * (float) $factor->co2_factor;
            $split['ch4'] = $amount * (float) $factor->ch4_factor;
            $split['n2o'] = $amount * (float) $factor->n2o_factor;
            $split['unsplit'] = max(0, $kg - $split['co2'] - $split['ch4'] - $split['n2o']);
        } else {
            $split['unsplit'] = $kg;
        }

        return $split;
    }

    /** Totals per ISO group (1–6), per subcategory and per scope. */
    public function totals(Collection $rows): array
    {
        $groups = array_fill_keys(range(1, 6), 0.0);
        $subs = array_fill_keys(array_keys(config('ghg.iso_categories')), 0.0);
        $scopes = [1 => 0.0, 2 => 0.0, 3 => 0.0];
        foreach ($rows as $r) {
            $groups[$r['iso_group']] += $r['t'];
            $subs[$r['iso']] += $r['t'];
            $scopes[$r['scope']] += $r['t'];
        }

        return ['groups' => $groups, 'subs' => $subs, 'scopes' => $scopes, 'total' => array_sum($scopes)];
    }

    /** Gas breakdown per ISO group, tonnes CO₂e. */
    public function gasesByGroup(Collection $rows): array
    {
        $result = [];
        foreach (range(1, 6) as $g) {
            $result[$g] = array_fill_keys(self::GAS_KEYS, 0.0);
        }
        foreach ($rows as $r) {
            foreach (self::GAS_KEYS as $k) {
                $result[$r['iso_group']][$k] += $r['gas_split'][$k] / 1000;
            }
        }

        return $result;
    }

    /**
     * ISO 14064-1 §5.2.3 significance assessment of indirect emissions (categories 3–6):
     * items are ranked; those inside the cumulative (100 − threshold)% are significant.
     */
    public function materiality(Collection $rows, float $threshold): array
    {
        $total = $rows->sum('t');
        $indirect = $rows->where('iso_group', '>=', 3)->sortByDesc('t')->values();
        $indirectTotal = $indirect->sum('t');
        $limit = 100 - $threshold;
        $cumulative = 0.0;
        $items = [];

        foreach ($indirect as $r) {
            $share = $indirectTotal > 0 ? $r['t'] / $indirectTotal * 100 : 0;
            $before = $cumulative;
            $cumulative += $share;
            $items[] = [
                'name' => $r['name'],
                'iso' => $r['iso'],
                't' => $r['t'],
                'share_total' => $total > 0 ? $r['t'] / $total * 100 : 0,
                'share' => $share,
                'cumulative' => $cumulative,
                'significant' => $before < $limit,
            ];
        }

        $significant = collect($items)->where('significant', true);

        return [
            'threshold' => $threshold,
            'items' => $items,
            'indirect_total' => $indirectTotal,
            'significant_t' => $significant->sum('t'),
            'insignificant_t' => $indirectTotal - $significant->sum('t'),
        ];
    }

    /**
     * Uncertainty propagation (IPCC 2006 Vol.1 Ch.3, Approach 1):
     * per source U = √(Ua² + Uf²); aggregate U = √Σ(Eᵢ·Uᵢ)² / ΣEᵢ.
     */
    public function uncertainty(Collection $rows): array
    {
        $aggregate = function (Collection $set) {
            $sum = $set->sum('t');
            $sq = $set->sum(fn ($r) => ($r['t'] * $r['combined_u']) ** 2);

            return ['t' => $sum, 'u' => $sum > 0 ? sqrt($sq) / $sum : 0.0];
        };

        $direct = $aggregate($rows->where('iso_group', '<=', 2));
        $indirect = $aggregate($rows->where('iso_group', '>=', 3));
        $total = $aggregate($rows);

        return [
            'rows' => $rows->sortByDesc('t')->values()->all(),
            'direct' => $direct,
            'indirect' => $indirect,
            'total' => $total,
            'level' => match (true) {
                $total['u'] <= 5 => 'high',
                $total['u'] <= 15 => 'good',
                $total['u'] <= 30 => 'fair',
                default => 'poor',
            },
        ];
    }

    /**
     * Energy balance and Scope 2 per GHG Protocol Scope 2 Guidance.
     * Location-based uses the grid factors of the records; market-based removes
     * kWh covered by contractual instruments and applies the residual mix (or the
     * average grid factor when no residual mix is provided) to the remainder.
     */
    public function energy(Collection $rows, array $settings): array
    {
        $electricity = $rows->filter(fn ($r) => $r['iso'] === '2.1' && in_array(mb_strtolower((string) $r['unit']), ['kwh', 'mwh'], true));
        $gridKwh = $electricity->sum(fn ($r) => mb_strtolower($r['unit']) === 'mwh' ? $r['amount'] * 1000 : $r['amount']);
        $gridT = $electricity->sum('t');
        $otherScope2 = $rows->where('scope', 2)->sum('t') - $gridT;

        $certificates = collect($settings['certificates'] ?? [])->filter(fn ($c) => (float) ($c['kwh'] ?? 0) > 0)->values();
        $certKwh = min($gridKwh, (float) $certificates->sum('kwh'));
        $gridFactor = $gridKwh > 0 ? $gridT * 1000 / $gridKwh : 0.0;
        $residual = isset($settings['residual_mix_factor']) && $settings['residual_mix_factor'] !== '' && $settings['residual_mix_factor'] !== null
            ? (float) $settings['residual_mix_factor'] : null;
        $marketElec = ($gridKwh - $certKwh) * ($residual ?? $gridFactor) / 1000;

        $selfConsumed = (float) ($settings['solar_self_consumed_kwh'] ?? 0);
        $consumption = $gridKwh + $selfConsumed;
        $renewable = $selfConsumed + $certKwh;

        return [
            'grid_kwh' => $gridKwh,
            'grid_factor' => $gridFactor,
            'solar_generated_kwh' => (float) ($settings['solar_generated_kwh'] ?? 0),
            'solar_self_consumed_kwh' => $selfConsumed,
            'grid_export_kwh' => (float) ($settings['grid_export_kwh'] ?? 0),
            'certificates' => $certificates->all(),
            'certificate_kwh' => $certKwh,
            'residual_mix_factor' => $residual,
            'consumption_kwh' => $consumption,
            'renewable_kwh' => $renewable,
            'renewable_share' => $consumption > 0 ? $renewable / $consumption * 100 : 0,
            'scope2_location' => $gridT + $otherScope2,
            'scope2_market' => max(0, $marketElec) + $otherScope2,
        ];
    }

    /** Inclusion status of every ISO subcategory. */
    public function categoryStatus(Collection $rows, array $notes): array
    {
        $subs = $this->totals($rows)['subs'];
        $counts = $rows->countBy('iso')->all();
        $result = [];

        foreach (config('ghg.iso_categories') as $code => $meta) {
            $note = $notes[$code] ?? [];
            $result[$code] = [
                'code' => $code,
                't' => $subs[$code],
                'count' => $counts[$code] ?? 0,
                'status' => ($counts[$code] ?? 0) > 0 ? 'included' : ($note['status'] ?? 'no_source'),
                'reason' => $note['reason'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Subcategories whose emissions changed notably versus the comparison year
     * (|Δ| ≥ 10% and at least 1% of the current total, or newly added / removed).
     */
    public function changes(array $currentSubs, array $previousSubs, float $currentTotal): array
    {
        $result = [];
        foreach ($currentSubs as $code => $now) {
            $before = $previousSubs[$code] ?? 0.0;
            if ($now <= 0 && $before <= 0) {
                continue;
            }
            $pct = $before > 0 ? ($now - $before) / $before * 100 : null;
            $material = max($now, $before) >= 0.01 * max($currentTotal, 1e-9);
            if ($material && ($pct === null || abs($pct) >= 10 || $now <= 0)) {
                $result[] = ['code' => $code, 'previous' => $before, 'current' => $now, 'change' => $pct];
            }
        }

        usort($result, fn ($a, $b) => abs($b['current'] - $b['previous']) <=> abs($a['current'] - $a['previous']));

        return $result;
    }

    /** User-defined intensity ratios (tCO₂e per unit of the denominator). */
    public function intensity(float $total, array $metrics): array
    {
        return collect($metrics)
            ->filter(fn ($m) => filled($m['name'] ?? null) && (float) ($m['value'] ?? 0) > 0)
            ->map(fn ($m) => [
                'name' => $m['name'],
                'unit' => $m['unit'] ?? '',
                'value' => (float) $m['value'],
                'intensity' => $total / (float) $m['value'],
            ])
            ->values()
            ->all();
    }
}
