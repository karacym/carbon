<?php

namespace App\Services;

use App\Models\EmissionSource;
use App\Models\InventoryYear;
use App\Models\Report;
use Illuminate\Support\Collection;

class ReportDocumentBuilder
{
    /** Approximate conversion factors to kWh (net calorific basis where applicable). */
    private const ENERGY = [
        'electricity' => ['keywords' => ['elektrik'], 'units' => ['kwh' => 1, 'mwh' => 1000]],
        'natural_gas' => ['keywords' => ['doğalgaz', 'doğal gaz'], 'units' => ['m³' => 10.64, 'm3' => 10.64, 'sm³' => 10.64, 'kwh' => 1]],
        'diesel' => ['keywords' => ['dizel', 'motorin'], 'units' => ['litre' => 10.0, 'l' => 10.0, 'lt' => 10.0]],
        'gasoline' => ['keywords' => ['benzin'], 'units' => ['litre' => 9.1, 'l' => 9.1, 'lt' => 9.1]],
        'lpg' => ['keywords' => ['lpg'], 'units' => ['kg' => 12.8, 'litre' => 7.1, 'l' => 7.1]],
        'fuel_oil' => ['keywords' => ['fuel oil'], 'units' => ['litre' => 10.9, 'l' => 10.9]],
        'coal' => ['keywords' => ['kömür'], 'units' => ['kg' => 7.0, 'ton' => 7000]],
    ];

    public function __construct(
        protected EmissionCalculatorService $calculator,
        protected InventoryAnalyzer $analyzer
    ) {
    }

    public function build(Report $report): array
    {
        $report->loadMissing(['company', 'verification.verifier', 'snapshotEmissions.emissionFactor']);
        $company = $report->company;
        $settings = $report->inventory_snapshot ?? InventoryYear::for($company, $report->year)->toSnapshot();
        $annual = $report->report_type === 'annual';

        $rows = $report->snapshotEmissions->map(fn ($s) => $this->analyzer->fromSnapshot($s))->values();
        $totalsByIso = $this->analyzer->totals($rows);

        $totals = [
            1 => (float) $report->total_scope1 / 1000,
            2 => (float) $report->total_scope2 / 1000,
            3 => (float) $report->total_scope3 / 1000,
        ];
        $total = array_sum($totals);

        $rows = $rows
            ->map(fn ($r) => $r + ['share' => $total > 0 ? $r['t'] / $total * 100 : 0])
            ->sortBy([['iso', 'asc'], ['t', 'desc']])
            ->values();

        $previous = $annual ? $this->totalsForYear($report, $report->year - 1) : null;
        $base = $company->base_year && $company->base_year < $report->year && $annual
            ? $this->totalsForYear($report, $company->base_year)
            : null;

        $energy = $this->analyzer->energy($rows, $settings['energy'] ?? []);
        $energyItems = $this->energyItems($rows);
        if ($energy['solar_self_consumed_kwh'] > 0) {
            $energyItems['items'][] = ['type' => 'solar', 'quantity' => $energy['solar_self_consumed_kwh'], 'unit' => 'kWh', 'mwh' => $energy['solar_self_consumed_kwh'] / 1000, 'factor' => 1];
            $energyItems['total'] += $energy['solar_self_consumed_kwh'] / 1000;
        }
        $intensity = [
            'employee' => $company->employee_count > 0 && $annual ? $total / $company->employee_count : null,
            'revenue' => $company->annual_revenue > 0 && $annual ? $total / ((float) $company->annual_revenue / 1_000_000) : null,
            'custom' => $this->analyzer->intensity($total, $settings['intensity_metrics'] ?? []),
        ];

        return [
            'company' => $company,
            'settings' => $settings,
            'totals' => $totals,
            'total' => $total,
            'shares' => array_map(fn ($v) => $total > 0 ? $v / $total * 100 : 0, $totals),
            'rows' => $rows,
            'byScope' => $rows->groupBy('scope'),
            'byIso' => $rows->groupBy('iso_group'),
            'topSources' => $rows->sortByDesc('t')->take(5)->values(),
            'facilities' => $this->facilities($rows),
            'previous' => $previous,
            'base' => $base,
            'change' => $previous && $previous['total'] > 0 ? ($total - $previous['total']) / $previous['total'] * 100 : null,
            'changes' => $previous ? $this->analyzer->changes($totalsByIso['subs'], $previous['subs'], $total) : [],
            'intensity' => $intensity,
            'iso' => $totalsByIso['groups'],
            'isoSubs' => $totalsByIso['subs'],
            'categoryStatus' => $this->analyzer->categoryStatus($rows, $settings['category_notes'] ?? []),
            'gasesByGroup' => $this->analyzer->gasesByGroup($rows),
            'scope3' => $this->scope3Categories($rows),
            'gases' => $this->gases($rows),
            'energy' => $energyItems + ['balance' => $energy],
            'scope2_market' => $energy['scope2_market'],
            'materiality' => $this->analyzer->materiality($rows, (float) ($settings['materiality_threshold'] ?? config('ghg.default_materiality_threshold'))),
            'uncertainty' => $this->analyzer->uncertainty($rows),
            'factors' => $this->factors($rows),
            'quality' => $this->quality($rows, $total),
            'target' => $this->target($report, $total),
            'verification' => $this->verification($report),
        ];
    }

    private function facilities(Collection $rows): array
    {
        return $rows->groupBy(fn ($r) => $r['facility'] ?: '')
            ->map(fn ($set, $name) => [
                'name' => $name,
                'scopes' => [1 => $set->where('scope', 1)->sum('t'), 2 => $set->where('scope', 2)->sum('t'), 3 => $set->where('scope', 3)->sum('t')],
                'total' => $set->sum('t'),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    private function scope3Categories(Collection $rows): array
    {
        $reported = array_fill_keys(range(1, 15), 0.0);
        $other = 0.0;
        foreach ($rows->where('scope', 3) as $row) {
            if ($row['scope3']) {
                $reported[$row['scope3']] += $row['t'];
            } else {
                $other += $row['t'];
            }
        }

        return ['categories' => $reported, 'other' => $other];
    }

    private function gases(Collection $rows): array
    {
        $result = array_fill_keys(['co2', 'ch4', 'n2o', 'hfc', 'pfc', 'sf6', 'nf3', 'other', 'unsplit'], 0.0);
        foreach ($rows as $row) {
            foreach ($result as $k => $_) {
                $result[$k] += $row['gas_split'][$k] / 1000;
            }
        }

        return $result;
    }

    private function energyItems(Collection $rows): array
    {
        $items = [];
        foreach ($rows->whereIn('iso', ['1.1', '1.2', '2.1', '2.2']) as $row) {
            $name = mb_strtolower($row['name']);
            $unit = mb_strtolower(trim((string) $row['unit']));
            foreach (self::ENERGY as $type => $spec) {
                if (! collect($spec['keywords'])->contains(fn ($k) => str_contains($name, $k))) {
                    continue;
                }
                if (! isset($spec['units'][$unit])) {
                    break;
                }
                $key = $type.'|'.$unit;
                $items[$key] ??= ['type' => $type, 'quantity' => 0.0, 'unit' => $row['unit'], 'mwh' => 0.0, 'factor' => $spec['units'][$unit]];
                $items[$key]['quantity'] += $row['amount'];
                $items[$key]['mwh'] += $row['amount'] * $spec['units'][$unit] / 1000;
                break;
            }
        }

        return ['items' => array_values($items), 'total' => array_sum(array_column($items, 'mwh'))];
    }

    private function factors(Collection $rows): Collection
    {
        return $rows->map(fn ($r) => [
            'name' => $r['name'],
            'factor' => $r['factor'],
            'unit' => $r['unit'],
            'source' => $r['factor_source'],
            'year' => $r['factor_year'],
            'document' => $r['factor_document'],
            'dq' => $r['dq'],
            'u' => $r['factor_u'],
        ])->unique(fn ($f) => $f['name'].'|'.$f['factor'])->values();
    }

    private function quality(Collection $rows, float $total): array
    {
        $dq = [1 => 0.0, 2 => 0.0, 3 => 0.0];
        $documented = 0.0;
        foreach ($rows as $row) {
            $dq[$row['dq']] += $row['t'];
            if ($row['documented']) {
                $documented += $row['t'];
            }
        }

        $dqShare = array_map(fn ($v) => $total > 0 ? $v / $total * 100 : 0, $dq);
        $documentedShare = $total > 0 ? $documented / $total * 100 : 0;
        $weightedDq = $total > 0 ? ($dq[1] * 1 + $dq[2] * 2 + $dq[3] * 3) / $total : 3;

        $uncertainty = match (true) {
            $documentedShare < 50 || $weightedDq > 2.5 => 'high',
            $documentedShare < 80 || $weightedDq > 1.8 => 'medium',
            default => 'low',
        };

        return [
            'dq' => $dqShare,
            'weighted' => $weightedDq,
            'documented' => $documentedShare,
            'undocumented_count' => $rows->where('documented', false)->count(),
            'uncertainty' => $uncertainty,
        ];
    }

    private function totalsForYear(Report $report, int $year): ?array
    {
        $other = Report::where('company_id', $report->company_id)
            ->where('year', $year)
            ->where('report_type', 'annual')
            ->where('id', '!=', $report->id)
            ->latest('id')
            ->with('snapshotEmissions.emissionFactor')
            ->first();

        if ($other) {
            $values = [
                1 => (float) $other->total_scope1 / 1000,
                2 => (float) $other->total_scope2 / 1000,
                3 => (float) $other->total_scope3 / 1000,
            ];
            $subs = $this->analyzer->totals($other->snapshotEmissions->map(fn ($s) => $this->analyzer->fromSnapshot($s)))['subs'];
            $source = 'report';
        } else {
            $sources = EmissionSource::where('company_id', $report->company_id)->where('year', $year)->with(['emissionFactor', 'facility'])->get();
            if ($sources->sum('total_emission') <= 0) {
                return null;
            }
            $t = $this->analyzer->totals($sources->map(fn ($s) => $this->analyzer->fromSource($s)));
            $values = $t['scopes'];
            $subs = $t['subs'];
            $source = 'inventory';
        }

        return ['year' => $year, 'scopes' => $values, 'subs' => $subs, 'total' => array_sum($values), 'source' => $source];
    }

    private function target(Report $report, float $total): ?array
    {
        $company = $report->company;
        if (! $company->base_year || ! $company->reduction_target_percent) {
            return null;
        }

        $base = $company->base_year < $report->year ? $this->totalsForYear($report, $company->base_year) : null;
        $goal = (float) $company->reduction_target_percent;
        $achieved = $base && $base['total'] > 0 && $report->report_type === 'annual'
            ? ($base['total'] - $total) / $base['total'] * 100
            : null;

        return [
            'base_year' => $company->base_year,
            'base_total' => $base['total'] ?? null,
            'target_year' => $company->target_year,
            'goal' => $goal,
            'target_total' => isset($base['total']) ? $base['total'] * (1 - $goal / 100) : null,
            'achieved' => $achieved,
            'progress' => $achieved !== null && $goal > 0 ? max(0, min(100, $achieved / $goal * 100)) : null,
        ];
    }

    private function verification(Report $report): array
    {
        $v = $report->verification;
        $approved = $report->isVerified() || $v?->status === 'approved';

        return [
            'status' => $approved ? 'approved' : ($v?->status === 'rejected' ? 'rejected' : ($v ? 'in_review' : 'not_started')),
            'verifier' => $v?->verifier?->name,
            'assigned_at' => $v?->created_at,
            'verified_at' => $report->verified_at ?? ($approved ? $v?->updated_at : null),
            'type' => $v?->verification_type,
            'site_visit' => (bool) $v?->site_visit_required,
            'notes' => $v?->notes,
        ];
    }
}
