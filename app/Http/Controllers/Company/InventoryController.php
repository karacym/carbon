<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\InventoryYear;
use App\Services\InventoryAnalyzer;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function __construct(protected InventoryAnalyzer $analyzer)
    {
    }

    public function edit(Request $request)
    {
        $company = $request->user()->company;
        $years = $company->emissionSources()->distinct()->orderByDesc('year')->pluck('year')
            ->push((int) date('Y'))->unique()->sortDesc()->values();
        $year = (int) $request->integer('year', $years->first());

        $settings = InventoryYear::for($company, $year);
        $snapshot = $settings->toSnapshot();

        $rows = $company->emissionSources()->where('year', $year)->with(['emissionFactor', 'facility'])->get()
            ->map(fn ($s) => $this->analyzer->fromSource($s));
        $totals = $this->analyzer->totals($rows);

        $preview = [
            'totals' => $totals,
            'materiality' => $this->analyzer->materiality($rows, (float) $settings->materiality_threshold),
            'uncertainty' => $this->analyzer->uncertainty($rows),
            'energy' => $this->analyzer->energy($rows, $snapshot['energy'] ?? []),
            'status' => $this->analyzer->categoryStatus($rows, $snapshot['category_notes'] ?? []),
            'intensity' => $this->analyzer->intensity($totals['total'], $snapshot['intensity_metrics'] ?? []),
        ];

        return view('company.inventory.edit', compact('company', 'year', 'years', 'settings', 'preview'));
    }

    public function update(Request $request, int $year)
    {
        $company = $request->user()->company;
        abort_unless($year >= 2010 && $year <= (int) date('Y') + 1, 404);

        $codes = array_keys(config('ghg.iso_categories'));
        $v = $request->validate([
            'materiality_threshold' => 'required|numeric|min:0|max:50',
            'category_notes' => 'nullable|array',
            'category_notes.*.status' => ['nullable', Rule::in(InventoryYear::EXCLUSION_STATUSES)],
            'category_notes.*.reason' => 'nullable|string|max:500',
            'energy.solar_generated_kwh' => 'nullable|numeric|min:0',
            'energy.solar_self_consumed_kwh' => 'nullable|numeric|min:0|lte:energy.solar_generated_kwh',
            'energy.grid_export_kwh' => 'nullable|numeric|min:0',
            'energy.residual_mix_factor' => 'nullable|numeric|min:0|max:5',
            'energy.certificates' => 'nullable|array|max:20',
            'energy.certificates.*.type' => ['required_with:energy.certificates.*.kwh', 'nullable', Rule::in(array_keys(config('ghg.certificate_types')))],
            'energy.certificates.*.kwh' => 'nullable|numeric|min:0',
            'energy.certificates.*.reference' => 'nullable|string|max:255',
            'intensity_metrics' => 'nullable|array|max:10',
            'intensity_metrics.*.name' => 'nullable|string|max:120',
            'intensity_metrics.*.unit' => 'nullable|string|max:40',
            'intensity_metrics.*.value' => 'nullable|numeric|min:0',
            'change_explanation' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:5000',
        ], [
            'energy.solar_self_consumed_kwh.lte' => 'Öz tüketim, toplam üretimden büyük olamaz.',
        ]);

        $notes = collect($v['category_notes'] ?? [])
            ->only($codes)
            ->filter(fn ($n) => filled($n['status'] ?? null) || filled($n['reason'] ?? null))
            ->map(fn ($n) => ['status' => $n['status'] ?? null, 'reason' => $n['reason'] ?? null])
            ->all();

        $energy = $v['energy'] ?? [];
        $energy['certificates'] = collect($energy['certificates'] ?? [])
            ->filter(fn ($c) => (float) ($c['kwh'] ?? 0) > 0)
            ->map(fn ($c) => ['type' => $c['type'], 'kwh' => (float) $c['kwh'], 'reference' => $c['reference'] ?? null])
            ->values()->all();

        $settings = InventoryYear::for($company, $year);
        $settings->fill([
            'materiality_threshold' => $v['materiality_threshold'],
            'category_notes' => $notes,
            'energy' => $energy,
            'intensity_metrics' => collect($v['intensity_metrics'] ?? [])->filter(fn ($m) => filled($m['name'] ?? null))->values()->all(),
            'change_explanation' => $v['change_explanation'] ?? null,
            'notes' => $v['notes'] ?? null,
        ])->save();

        Activity::log('inventory.updated', "{$year} envanter ayarları güncellendi", $settings);

        return redirect()->route('company.inventory.edit', ['year' => $year])->with('success', "{$year} envanter ayarları kaydedildi.");
    }
}
