<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmissionFactor;
use App\Models\EmissionFactorImport;
use App\Models\EmissionFactorSource;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class EmissionFactorController extends Controller
{
    public const IMPORT_COLUMNS = ['category', 'subcategory', 'unit', 'co2_factor', 'ch4_factor', 'n2o_factor'];

    public function index(Request $request)
    {
        $query = EmissionFactor::with('source');

        if ($request->filled('q')) {
            $term = '%'.$request->q.'%';
            $query->where(fn ($q) => $q->where('category', 'like', $term)->orWhere('subcategory', 'like', $term));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        if ($request->filled('source_id')) {
            $query->where('source_id', $request->source_id);
        }

        $factors = $query->orderBy('year', 'desc')
            ->orderBy('category')
            ->paginate(20)
            ->withQueryString();

        $years = EmissionFactor::distinct()->pluck('year')->sort()->reverse();
        $categories = EmissionFactor::distinct()->pluck('category')->sort();
        $sources = EmissionFactorSource::orderBy('source_name')->get();

        return view('admin.emission-factors.index', compact('factors', 'years', 'categories', 'sources'));
    }

    public function create()
    {
        $existingCategories = EmissionFactor::distinct()->pluck('category')->sort();
        $latestYear = EmissionFactor::max('year') ?? date('Y');
        $sources = EmissionFactorSource::orderBy('source_name')->get();

        return view('admin.emission-factors.create', compact('existingCategories', 'latestYear', 'sources'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $factor = EmissionFactor::create($validated);

        Activity::log('settings.factor_created', "Emisyon faktörü eklendi: {$factor->getFullName()} ({$factor->year})", $factor);

        return redirect()->route('admin.emission-factors.index')
            ->with('success', 'Emisyon faktörü eklendi.');
    }

    public function edit(EmissionFactor $emissionFactor)
    {
        $existingCategories = EmissionFactor::distinct()->pluck('category')->sort();
        $sources = EmissionFactorSource::orderBy('source_name')->get();

        return view('admin.emission-factors.edit', compact('emissionFactor', 'existingCategories', 'sources'));
    }

    public function update(Request $request, EmissionFactor $emissionFactor)
    {
        $emissionFactor->update($this->validated($request));

        Activity::log('settings.factor_updated', "Emisyon faktörü güncellendi: {$emissionFactor->getFullName()} ({$emissionFactor->year})", $emissionFactor);

        return redirect()->route('admin.emission-factors.index')
            ->with('success', 'Emisyon faktörü güncellendi.');
    }

    public function destroy(EmissionFactor $emissionFactor)
    {
        if ($emissionFactor->emissionSources()->exists()) {
            return back()->with('error', 'Bu faktör emisyon kayıtlarında kullanıldığı için silinemez.');
        }

        Activity::log('settings.factor_deleted', "Emisyon faktörü silindi: {$emissionFactor->getFullName()} ({$emissionFactor->year})");
        $emissionFactor->delete();

        return redirect()->route('admin.emission-factors.index')
            ->with('success', 'Emisyon faktörü silindi.');
    }

    public function autoUpdate()
    {
        $sources = EmissionFactorSource::orderBy('source_name')->get();
        $imports = EmissionFactorImport::with('source')->latest()->limit(10)->get();

        return view('admin.emission-factors.auto-update', [
            'sources' => $sources,
            'imports' => $imports,
            'columns' => self::IMPORT_COLUMNS,
        ]);
    }

    public function processAutoUpdate(Request $request)
    {
        $request->validate([
            'source_id' => 'nullable|exists:emission_factor_sources,id',
            'year' => 'required|integer|min:2000|max:2100',
            'file' => 'required|file|mimes:csv,txt,json|max:10240',
            'notes' => 'nullable|string|max:2000',
        ]);

        try {
            $factors = $this->parseUploadedFile($request->file('file'), (int) $request->input('year'));
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        session([
            'parsed_factors' => $factors,
            'upload_data' => $request->only(['source_id', 'year', 'notes']),
        ]);

        return redirect()->route('admin.emission-factors.preview')
            ->with('success', count($factors).' emisyon faktörü okundu. Kontrol edip onaylayın.');
    }

    public function preview()
    {
        $factors = session('parsed_factors', []);
        $uploadData = session('upload_data', []);

        if (empty($factors)) {
            return redirect()->route('admin.emission-factors.auto-update')
                ->with('error', 'Önizlenecek veri bulunamadı.');
        }

        $existing = EmissionFactor::query()
            ->where('year', $uploadData['year'] ?? null)
            ->get()
            ->keyBy(fn ($f) => $this->factorKey($f->category, $f->subcategory, $f->unit));

        $factors = collect($factors)->map(function ($f) use ($existing) {
            $current = $existing[$this->factorKey($f['category'], $f['subcategory'], $f['unit'])] ?? null;
            $f['current'] = $current ? (float) $current->factor : null;

            return $f;
        })->all();

        $source = isset($uploadData['source_id']) ? EmissionFactorSource::find($uploadData['source_id']) : null;

        return view('admin.emission-factors.preview', compact('factors', 'uploadData', 'source'));
    }

    public function approveImport(Request $request)
    {
        $factors = session('parsed_factors', []);
        $uploadData = session('upload_data', []);

        if (empty($factors)) {
            return redirect()->route('admin.emission-factors.auto-update')
                ->with('error', 'Onaylanacak veri bulunamadı.');
        }

        $import = EmissionFactorImport::create([
            'source_id' => $uploadData['source_id'] ?? null,
            'status' => 'approved',
            'total_factors' => count($factors),
            'new_factors' => 0,
            'updated_factors' => 0,
            'admin_id' => auth()->id(),
            'approved_at' => now(),
            'notes' => $uploadData['notes'] ?? null,
        ]);

        $newCount = 0;
        $updatedCount = 0;

        foreach ($factors as $factorData) {
            $factorData['source_id'] = $uploadData['source_id'] ?? null;

            $existing = EmissionFactor::where('category', $factorData['category'])
                ->where('subcategory', $factorData['subcategory'])
                ->where('unit', $factorData['unit'])
                ->where('year', $factorData['year'])
                ->first();

            if ($existing) {
                $existing->update($factorData);
                $updatedCount++;
            } else {
                EmissionFactor::create($factorData);
                $newCount++;
            }
        }

        $import->update([
            'new_factors' => $newCount,
            'updated_factors' => $updatedCount,
        ]);

        session()->forget(['parsed_factors', 'upload_data']);

        Activity::log('settings.factors_imported', "Emisyon faktörleri içe aktarıldı: {$newCount} yeni, {$updatedCount} güncelleme");

        return redirect()->route('admin.emission-factors.index')
            ->with('success', "{$newCount} yeni, {$updatedCount} güncellenen emisyon faktörü içe aktarıldı.");
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'category' => 'required|string|max:255',
            'subcategory' => 'required|string|max:255',
            'unit' => 'required|string|max:50',
            'co2_factor' => 'required|numeric|min:0',
            'ch4_factor' => 'nullable|numeric|min:0',
            'n2o_factor' => 'nullable|numeric|min:0',
            'source' => 'nullable|string|max:255',
            'source_id' => 'nullable|exists:emission_factor_sources,id',
            'year' => 'required|integer|min:2000|max:2100',
        ]);

        $validated['ch4_factor'] ??= 0;
        $validated['n2o_factor'] ??= 0;
        $validated['factor'] = $validated['co2_factor'] + $validated['ch4_factor'] + $validated['n2o_factor'];

        return $validated;
    }

    private function factorKey(?string $category, ?string $subcategory, ?string $unit): string
    {
        return mb_strtolower(trim((string) $category).'|'.trim((string) $subcategory).'|'.trim((string) $unit));
    }

    /**
     * CSV: ilk satır başlık; ayraç virgül veya noktalı virgül; ondalık nokta veya virgül.
     * JSON: [{"category": "...", "subcategory": "...", "unit": "...", "co2_factor": 0.4, ...}]
     *
     * @return array<int, array<string, mixed>>
     */
    private function parseUploadedFile(UploadedFile $file, int $year): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $rows = $extension === 'json' ? $this->readJson($file) : $this->readCsv($file);

        $factors = [];
        foreach ($rows as $i => $row) {
            $row = array_change_key_case(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row));
            $line = $i + 2;

            foreach (['category', 'subcategory', 'unit', 'co2_factor'] as $required) {
                if (! isset($row[$required]) || $row[$required] === '') {
                    throw new RuntimeException("Satır {$line}: \"{$required}\" alanı boş.");
                }
            }

            $values = [];
            foreach (['co2_factor', 'ch4_factor', 'n2o_factor'] as $key) {
                $raw = str_replace(',', '.', (string) ($row[$key] ?? '0'));
                if ($raw === '') {
                    $raw = '0';
                }
                if (! is_numeric($raw) || $raw < 0) {
                    throw new RuntimeException("Satır {$line}: \"{$key}\" geçerli bir sayı değil.");
                }
                $values[$key] = (float) $raw;
            }

            $factors[] = [
                'category' => mb_substr($row['category'], 0, 255),
                'subcategory' => mb_substr($row['subcategory'], 0, 255),
                'unit' => mb_substr($row['unit'], 0, 50),
                ...$values,
                'factor' => array_sum($values),
                'year' => $year,
            ];
        }

        if (! $factors) {
            throw new RuntimeException('Dosyada içe aktarılacak satır bulunamadı.');
        }

        return $factors;
    }

    private function readCsv(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\n|\r/', trim($content));

        $delimiter = substr_count($lines[0] ?? '', ';') > substr_count($lines[0] ?? '', ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(array_shift($lines) ?? '', $delimiter));

        if (array_diff(['category', 'subcategory', 'unit', 'co2_factor'], $header)) {
            throw new RuntimeException('CSV başlığı geçersiz. Gerekli sütunlar: '.implode(', ', self::IMPORT_COLUMNS));
        }

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, $delimiter);
            $rows[] = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), ''));
        }

        return $rows;
    }

    private function readJson(UploadedFile $file): array
    {
        $data = json_decode(file_get_contents($file->getRealPath()), true);

        if (! is_array($data) || ! array_is_list($data)) {
            throw new RuntimeException('JSON dosyası bir faktör dizisi içermelidir.');
        }

        return array_map(fn ($row) => is_array($row) ? $row : [], $data);
    }
}
