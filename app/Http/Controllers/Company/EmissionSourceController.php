<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EmissionFactor;
use App\Models\EmissionSource;
use App\Services\EmissionFactorService;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmissionSourceController extends Controller
{
    public function __construct(
        protected EmissionFactorService $factorService
    ) {
    }

    /**
     * Display a listing of emission sources.
     */
    public function index(Request $request)
    {
        $company = $request->user()->company;

        if (! $company) {
            return redirect()->route('dashboard')->with('error', 'Şirket bilgisi bulunamadı.');
        }

        $year = (int) $request->integer('year', (int) date('Y'));

        $base = $company->emissionSources()->where('year', $year);

        $sources = (clone $base)
            ->with('facility')
            ->when($request->filled('scope'), fn ($q) => $q->where('scope', $request->get('scope')))
            ->when($request->filled('iso'), fn ($q) => $q->where('iso_category', 'like', $request->get('iso').'%'))
            ->when($request->filled('facility'), fn ($q) => $q->where('facility_id', $request->integer('facility')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->get('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('category', 'like', '%'.$request->get('q').'%')
                ->orWhere('description', 'like', '%'.$request->get('q').'%')))
            ->orderBy('iso_category')
            ->orderBy('scope')
            ->orderByDesc('total_emission')
            ->paginate(25)
            ->withQueryString();

        $all = (clone $base)->get(['id', 'scope', 'total_emission', 'category', 'document_notes', 'supporting_documents', 'document_request_count']);

        $summary = [
            'total' => $all->sum('total_emission'),
            'scope1' => $all->where('scope', '1')->sum('total_emission'),
            'scope2' => $all->where('scope', '2')->sum('total_emission'),
            'scope3' => $all->where('scope', '3')->sum('total_emission'),
            'count' => $all->count(),
        ];

        $sourcesWithRequests = $all->filter(function ($s) {
            $hasRequest = $s->document_notes && str_contains($s->document_notes, 'BELGE TALEBİ');
            $current = $s->supporting_documents ? count($s->supporting_documents) : 0;

            return $hasRequest && $current <= ($s->document_request_count ?? 0);
        });

        $years = $company->emissionSources()->distinct()->orderByDesc('year')->pluck('year')
            ->push((int) date('Y'))->unique()->sortDesc()->values();

        $facilities = $company->facilities()->orderBy('name')->get(['id', 'name']);

        return view('company.emissions.index', compact('sources', 'company', 'year', 'years', 'summary', 'sourcesWithRequests', 'facilities'));
    }

    /**
     * Show the form for creating a new emission source.
     */
    public function create(Request $request)
    {
        return view('company.emissions.create', $this->formData($request));
    }

    /**
     * API: Get subcategories for a category (JSON)
     */
    public function getSubcategories(Request $request, string $category)
    {
        $subcategories = EmissionFactor::where('is_active', true)
            ->where('category', $category)
            ->select('subcategory')
            ->distinct()
            ->whereNotNull('subcategory')
            ->orderBy('subcategory')
            ->pluck('subcategory');

        return response()->json([
            'success' => true,
            'subcategories' => $subcategories,
        ]);
    }

    /**
     * API: Get emission factor details (JSON)
     */
    public function getFactorDetails(Request $request)
    {
        $category = $request->get('category');

        if (! $category) {
            return response()->json(['success' => false, 'message' => 'Kategori gereklidir'], 400);
        }

        $factor = $this->factorService->getActiveFactorForCategory($category, $request->get('subcategory'), (int) $request->get('year', date('Y')));

        if (! $factor) {
            return response()->json(['success' => false, 'message' => 'Bu kategori için emisyon faktörü bulunamadı'], 404);
        }

        return response()->json(['success' => true, 'factor' => self::factorPayload($factor)]);
    }

    public static function factorPayload(EmissionFactor $factor): array
    {
        return [
            'id' => $factor->id,
            'factor' => (float) $factor->factor,
            'unit' => $factor->unit,
            'scope' => $factor->getScope(),
            'iso_category' => $factor->isoCategory(),
            'scope3_category' => $factor->scope3_category,
            'uncertainty' => $factor->uncertainty !== null ? (float) $factor->uncertainty : null,
            'gas_type' => $factor->gas_type,
            'source' => $factor->getSourceLabel(),
            'source_year' => $factor->source_year ?? $factor->year,
            'description' => $factor->description,
            'tier' => $factor->tier,
            'calculation_method' => $factor->calculation_method,
        ];
    }

    /**
     * Store a newly created emission source.
     */
    public function store(Request $request)
    {
        $company = $request->user()->company;

        $data = $this->validatedSource($request, $company);
        $data['company_id'] = $company->id;
        $data['status'] = 'draft';

        $source = EmissionSource::create($data);

        Activity::log('emission.created', "Emisyon kaynağı eklendi: {$source->name}", $source);

        return redirect()->route('company.emissions.index', ['year' => $source->year])
            ->with('success', 'Emisyon kaynağı başarıyla eklendi.');
    }

    /**
     * Show the form for editing the specified emission source.
     */
    public function edit(Request $request, EmissionSource $emission)
    {
        if ($emission->company_id !== $request->user()->company_id) {
            abort(403, 'Bu emisyon kaynağı size ait değil.');
        }

        return view('company.emissions.edit', $this->formData($request) + ['emission' => $emission]);
    }

    /**
     * Update the specified emission source.
     */
    public function update(Request $request, EmissionSource $emission)
    {
        if ($emission->company_id !== $request->user()->company_id) {
            abort(403);
        }

        if (! $emission->isEditable()) {
            return redirect()->back()
                ->with('error', 'Bu emisyon kaynağı bir raporda kullanıldığı için düzenlenemez. Durum: '.$emission->status_display);
        }

        $emission->update($this->validatedSource($request, $request->user()->company));

        Activity::log('emission.updated', "Emisyon kaynağı güncellendi: {$emission->name}", $emission);

        return redirect()->route('company.emissions.index', ['year' => $emission->year])
            ->with('success', 'Emisyon kaynağı başarıyla güncellendi.');
    }

    /**
     * Remove the specified emission source.
     */
    public function destroy(Request $request, EmissionSource $emission)
    {
        if ($emission->company_id !== $request->user()->company_id) {
            abort(403);
        }

        if (! $emission->isEditable()) {
            return redirect()->back()
                ->with('error', 'Bu emisyon kaynağı bir raporda kullanıldığı için silinemez. Durum: '.$emission->status_display);
        }

        $emission->delete();

        Activity::log('emission.deleted', "Emisyon kaynağı silindi: {$emission->name}", null, [], $emission->company_id);

        return redirect()->route('company.emissions.index', ['year' => $emission->year])
            ->with('success', 'Emisyon kaynağı başarıyla silindi.');
    }

    private function formData(Request $request): array
    {
        $company = $request->user()->company;

        return [
            'company' => $company,
            'categories' => EmissionFactor::where('is_active', true)->select('category')->distinct()->orderBy('category')->pluck('category'),
            'facilities' => $company->facilities()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function validatedSource(Request $request, Company $company): array
    {
        $v = $request->validate([
            'year' => 'required|integer|min:2010|max:'.(date('Y') + 1),
            'period_type' => 'required|in:annual,quarterly,monthly',
            'period_value' => 'nullable|string|max:10',
            'category' => 'required|string|max:255',
            'subcategory' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'amount' => 'required|numeric|min:0',
            'emission_factor_id' => 'nullable|exists:emission_factors,id',
            'facility_id' => ['nullable', Rule::exists('facilities', 'id')->where('company_id', $company->id)],
            'iso_category' => ['required', Rule::in(array_keys(config('ghg.iso_categories')))],
            'scope3_category' => 'nullable|integer|between:1,15',
            'data_source' => ['nullable', Rule::in(array_keys(config('ghg.data_sources')))],
            'activity_uncertainty' => 'nullable|numeric|min:0|max:500',
            'factor_uncertainty' => 'nullable|numeric|min:0|max:500',
            'use_custom_factor' => 'nullable|boolean',
            'custom_factor' => 'nullable|required_if:use_custom_factor,1|numeric|min:0',
            'custom_unit' => 'nullable|required_if:use_custom_factor,1|string|max:50',
            'custom_factor_source' => 'nullable|required_if:use_custom_factor,1|string|max:255',
            'refrigerant_method' => 'nullable|in:recharge,leak_rate',
            'charge_kg' => 'nullable|required_if:refrigerant_method,leak_rate|numeric|min:0',
            'leak_rate' => 'nullable|required_if:refrigerant_method,leak_rate|numeric|min:0|max:100',
            'recharged_kg' => 'nullable|required_if:refrigerant_method,recharge|numeric|min:0',
        ], [], [
            'iso_category' => 'ISO 14064-1 kategorisi',
            'custom_factor' => 'emisyon faktörü',
            'custom_unit' => 'birim',
            'custom_factor_source' => 'faktör kaynağı',
            'charge_kg' => 'ekipman kapasitesi',
            'leak_rate' => 'kaçak oranı',
            'recharged_kg' => 'doldurulan miktar',
        ]);

        $data = collect($v)->only([
            'year', 'period_type', 'period_value', 'category', 'subcategory', 'description', 'amount',
            'facility_id', 'iso_category', 'scope3_category', 'data_source', 'activity_uncertainty', 'factor_uncertainty',
        ])->all();

        $data['period_value'] = match ($v['period_type']) {
            'annual' => null,
            'quarterly' => in_array($v['period_value'] ?? null, ['Q1', 'Q2', 'Q3', 'Q4'], true)
                ? $v['period_value']
                : throw ValidationException::withMessages(['period_value' => 'Geçersiz çeyrek değeri']),
            'monthly' => is_numeric($v['period_value'] ?? null) && $v['period_value'] >= 1 && $v['period_value'] <= 12
                ? (string) (int) $v['period_value']
                : throw ValidationException::withMessages(['period_value' => 'Geçersiz ay değeri']),
        };
        $data['month'] = $v['period_type'] === 'monthly' ? (int) $data['period_value'] : null;

        if ($request->boolean('use_custom_factor')) {
            $data['emission_factor_id'] = null;
            $data['emission_factor'] = (float) $v['custom_factor'];
            $data['unit'] = $v['custom_unit'];
            $data['custom_factor_source'] = $v['custom_factor_source'];
            $data['gas_type'] = null;
        } else {
            $factor = isset($v['emission_factor_id']) ? EmissionFactor::find($v['emission_factor_id']) : null;
            if (! $factor) {
                throw ValidationException::withMessages(['category' => 'Bu kategori için emisyon faktörü bulunamadı; özel faktör girebilirsiniz.']);
            }
            $data['emission_factor_id'] = $factor->id;
            $data['emission_factor'] = (float) $factor->factor;
            $data['unit'] = $factor->unit;
            $data['custom_factor_source'] = null;
            $data['gas_type'] = $factor->gas_type;
        }

        $data['calculation_inputs'] = match ($data['gas_type'] ? ($v['refrigerant_method'] ?? null) : null) {
            'leak_rate' => ['method' => 'leak_rate', 'charge_kg' => (float) $v['charge_kg'], 'leak_rate' => (float) $v['leak_rate']],
            'recharge' => ['method' => 'recharge', 'recharged_kg' => (float) $v['recharged_kg']],
            default => null,
        };
        if ($data['calculation_inputs']) {
            $data['amount'] = $data['calculation_inputs']['method'] === 'leak_rate'
                ? round($data['calculation_inputs']['charge_kg'] * $data['calculation_inputs']['leak_rate'] / 100, 3)
                : $data['calculation_inputs']['recharged_kg'];
        }

        $iso = config('ghg.iso_categories')[$data['iso_category']];
        $data['scope'] = (string) $iso['scope'];
        $data['scope3_category'] = $iso['scope'] === 3 ? ($data['scope3_category'] ?? $iso['scope3']) : null;

        return $data;
    }
}
