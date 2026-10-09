<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EmissionFactor;
use App\Models\EmissionSource;
use App\Services\EmissionFactorService;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

class EmissionImportController extends Controller
{
    private const MAX_ROWS = 2000;

    /** Template columns: key => [header, aliases]. */
    private const COLUMNS = [
        'year' => ['yil', ['year', 'yil']],
        'period_type' => ['donem_tipi', ['period_type', 'donem_tipi', 'donem_turu']],
        'period' => ['donem', ['period', 'donem', 'ceyrek', 'ay']],
        'facility' => ['tesis', ['facility', 'tesis', 'lokasyon']],
        'iso' => ['iso_kategori', ['iso', 'iso_kategori', 'iso_kategorisi', 'iso_kodu']],
        'category' => ['faktor_kategorisi', ['category', 'kategori', 'faktor_kategorisi']],
        'subcategory' => ['alt_kategori', ['subcategory', 'alt_kategori']],
        'amount' => ['miktar', ['amount', 'miktar', 'tuketim', 'faaliyet_verisi']],
        'data_source' => ['veri_kaynagi', ['data_source', 'veri_kaynagi']],
        'description' => ['aciklama', ['description', 'aciklama']],
        'custom_factor' => ['ozel_faktor', ['custom_factor', 'ozel_faktor']],
        'custom_unit' => ['ozel_birim', ['custom_unit', 'ozel_birim', 'birim']],
        'custom_source' => ['ozel_faktor_kaynagi', ['custom_factor_source', 'ozel_faktor_kaynagi', 'faktor_kaynagi']],
    ];

    private const DATA_SOURCE_ALIASES = [
        'invoice' => ['invoice', 'fatura', 'sayac', 'fatura_sayac'],
        'measurement' => ['measurement', 'olcum', 'dogrudan_olcum'],
        'records' => ['records', 'kayit', 'isletme_kayitlari', 'erp'],
        'supplier' => ['supplier', 'tedarikci', 'tedarikci_verisi'],
        'estimate' => ['estimate', 'tahmin', 'hesaplama', 'muhendislik_tahmini'],
        'survey' => ['survey', 'anket'],
        'spend' => ['spend', 'harcama', 'harcama_bazli'],
    ];

    public function __construct(protected EmissionFactorService $factorService)
    {
    }

    public function create(Request $request)
    {
        return view('company.emissions.import', ['company' => $request->user()->company]);
    }

    public function template(Request $request)
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $bold = (new Style())->withFontBold(true)->withBackgroundColor('E2E8F0');
        $year = (int) date('Y') - 1;

        $writer = new XlsxWriter();
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Veri');
        $writer->addRow(Row::fromValuesWithStyle(array_column(self::COLUMNS, 0), $bold));

        $facility = $request->user()->company->facilities()->value('name') ?? '';
        $examples = [
            [$year, 'yillik', '', $facility, '1.1', 'Sabit Yanma', 'Doğal gaz (kWh, üst ısıl değer)', 152000, 'fatura', 'Kazan dairesi', '', '', ''],
            [$year, 'yillik', '', $facility, '2.1', 'Elektrik', '', 125000, 'fatura', 'Ofis elektrik', '', '', ''],
            [$year, 'aylik', 3, $facility, '1.2', 'Hareketli Yanma', 'Motorin (karayolu taşıtları)', 420.5, 'kayit', 'Araç filosu - Mart', '', '', ''],
            [$year, 'yillik', '', '', '1.4', 'Soğutucu Gaz ve Kaçak Emisyonlar', 'R-410A', 6.5, 'kayit', 'Klima servis formu', '', '', ''],
            [$year, 'yillik', '', '', '4.1', 'Ambalaj kartonu', '', 12.4, 'tedarikci', 'Tedarikçi EPD faktörü', 0.82, 'kg', 'Tedarikçi EPD 2024'],
        ];
        foreach ($examples as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Faktörler');
        $writer->addRow(Row::fromValuesWithStyle(['faktor_kategorisi', 'alt_kategori', 'birim', 'faktor (kgCO2e/birim)', 'iso_kategori', 'kaynak'], $bold));
        EmissionFactor::where('is_active', true)->with('source')->orderBy('category')->orderBy('subcategory')->get()
            ->unique(fn ($f) => $f->category.'|'.$f->subcategory)
            ->each(fn ($f) => $writer->addRow(Row::fromValues([$f->category, (string) $f->subcategory, $f->unit, (float) $f->factor, $f->isoCategory(), $f->getSourceLabel()])));

        $writer->addNewSheetAndMakeItCurrent()->setName('Kodlar');
        $writer->addRow(Row::fromValuesWithStyle(['iso_kategori', 'açıklama', 'kapsam'], $bold));
        foreach (config('ghg.iso_categories') as $code => $meta) {
            $writer->addRow(Row::fromValues([$code, $meta['tr'], 'Kapsam '.$meta['scope']]));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['veri_kaynagi', 'açıklama', 'varsayılan belirsizlik (±%)'], $bold));
        foreach (config('ghg.data_sources') as $key => $meta) {
            $writer->addRow(Row::fromValues([self::DATA_SOURCE_ALIASES[$key][1] ?? $key, $meta['tr'], $meta['uncertainty']]));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['donem_tipi', 'donem'], $bold));
        $writer->addRow(Row::fromValues(['yillik', 'boş']));
        $writer->addRow(Row::fromValues(['ceyreklik', 'Q1, Q2, Q3, Q4']));
        $writer->addRow(Row::fromValues(['aylik', '1 – 12']));
        $writer->close();

        return response()->download($path, 'emisyon-ice-aktarma-sablonu.xlsx')->deleteFileAfterSend();
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:5120|mimes:xlsx,csv,txt',
        ], [], ['file' => 'dosya']);

        $company = $request->user()->company;

        try {
            $rows = $this->readRows($request->file('file')->getRealPath(), strtolower($request->file('file')->getClientOriginalExtension()));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Dosya okunamadı. Lütfen şablondaki biçimde bir .xlsx veya .csv dosyası yükleyin.');
        }

        if (count($rows) < 2) {
            return back()->with('error', 'Dosyada başlık satırı dışında veri bulunamadı.');
        }
        if (count($rows) - 1 > self::MAX_ROWS) {
            return back()->with('error', 'Tek seferde en fazla '.self::MAX_ROWS.' satır aktarılabilir.');
        }

        $map = $this->mapHeader(array_shift($rows));
        if (! isset($map['year'], $map['amount']) || (! isset($map['category']) && ! isset($map['custom_factor']))) {
            return back()->with('error', 'Başlık satırı tanınmadı. En az "yil", "faktor_kategorisi" ve "miktar" sütunları bulunmalıdır.');
        }

        $facilities = $company->facilities()->get()->keyBy(fn ($f) => $this->norm($f->name));
        $records = [];
        $errors = [];
        $newFacilities = [];

        foreach ($rows as $i => $raw) {
            $line = $i + 2;
            $row = [];
            foreach ($map as $key => $index) {
                $row[$key] = isset($raw[$index]) ? trim((string) $raw[$index]) : '';
            }
            if (collect($row)->filter(fn ($v) => $v !== '')->isEmpty()) {
                continue;
            }

            $result = $this->buildRecord($row, $company, $facilities, $request->boolean('create_facilities'), $newFacilities);
            if (is_string($result)) {
                $errors[] = ['line' => $line, 'message' => $result];
            } else {
                $records[] = $result;
            }
        }

        if ($errors) {
            return back()->with('import_errors', array_slice($errors, 0, 100))
                ->with('error', count($errors).' satırda hata bulundu; hiçbir kayıt eklenmedi. Hataları düzeltip dosyayı tekrar yükleyin.');
        }
        if (! $records) {
            return back()->with('error', 'Aktarılacak geçerli satır bulunamadı.');
        }

        DB::transaction(function () use ($records, $company, $newFacilities) {
            $created = [];
            foreach ($newFacilities as $key => $name) {
                $created[$key] = $company->facilities()->create(['name' => $name])->id;
            }
            foreach ($records as $record) {
                if (isset($record['_new_facility'])) {
                    $record['facility_id'] = $created[$record['_new_facility']];
                }
                unset($record['_new_facility']);
                EmissionSource::create($record + ['company_id' => $company->id, 'status' => 'draft']);
            }
        });

        $years = collect($records)->pluck('year')->unique()->sort()->implode(', ');
        Activity::log('emission.imported', count($records)." emisyon kaynağı dosyadan içe aktarıldı ({$years})", null, [], $company->id);

        return redirect()->route('company.emissions.index', ['year' => collect($records)->max('year')])
            ->with('success', count($records).' emisyon kaynağı içe aktarıldı'.($newFacilities ? ' ve '.count($newFacilities).' yeni tesis oluşturuldu' : '').'.');
    }

    /**
     * @return array|string record attributes, or an error message
     */
    private function buildRecord(array $row, Company $company, $facilities, bool $createFacilities, array &$newFacilities): array|string
    {
        $year = (int) $this->number($row['year'] ?? '');
        if ($year < 2010 || $year > (int) date('Y') + 1) {
            return 'Geçersiz yıl: "'.($row['year'] ?? '').'"';
        }

        $periodType = match ($this->norm($row['period_type'] ?? '')) {
            '', 'yillik', 'annual', 'yil' => 'annual',
            'ceyreklik', 'quarterly', 'ceyrek' => 'quarterly',
            'aylik', 'monthly', 'ay' => 'monthly',
            default => null,
        };
        if (! $periodType) {
            return 'Dönem tipi "yillik", "ceyreklik" veya "aylik" olmalıdır.';
        }
        $period = strtoupper(trim($row['period'] ?? ''));
        if ($periodType === 'quarterly') {
            $period = str_starts_with($period, 'Q') ? $period : 'Q'.$period;
            if (! in_array($period, ['Q1', 'Q2', 'Q3', 'Q4'], true)) {
                return 'Çeyrek değeri Q1–Q4 olmalıdır.';
            }
        } elseif ($periodType === 'monthly') {
            $month = (int) $this->number($period);
            if ($month < 1 || $month > 12) {
                return 'Ay değeri 1–12 arasında olmalıdır.';
            }
            $period = (string) $month;
        } else {
            $period = null;
        }

        $amount = $this->number($row['amount'] ?? '');
        if ($amount === null || $amount < 0) {
            return 'Miktar sayısal ve sıfırdan büyük ya da eşit olmalıdır.';
        }

        $iso = trim(str_replace(',', '.', $row['iso'] ?? ''));
        $categories = config('ghg.iso_categories');
        if ($iso !== '' && ! isset($categories[$iso])) {
            return "Geçersiz ISO kategorisi: \"{$iso}\" (örn. 1.1, 2.1, 3.5).";
        }

        $record = [
            'year' => $year,
            'period_type' => $periodType,
            'period_value' => $period,
            'month' => $periodType === 'monthly' ? (int) $period : null,
            'amount' => $amount,
            'description' => Str::limit($row['description'] ?? '', 2000, '') ?: null,
        ];

        $customFactor = $this->number($row['custom_factor'] ?? '');
        if ($customFactor !== null) {
            if (blank($row['custom_unit'] ?? null) || blank($row['custom_source'] ?? null)) {
                return 'Özel faktör kullanıldığında "ozel_birim" ve "ozel_faktor_kaynagi" doldurulmalıdır.';
            }
            if ($iso === '') {
                return 'Özel faktör kullanıldığında "iso_kategori" belirtilmelidir.';
            }
            $record += [
                'category' => Str::limit($row['category'] ?: ($row['description'] ?: 'Özel kaynak'), 250, ''),
                'subcategory' => $row['subcategory'] ?: null,
                'emission_factor_id' => null,
                'emission_factor' => $customFactor,
                'unit' => Str::limit($row['custom_unit'], 50, ''),
                'custom_factor_source' => Str::limit($row['custom_source'], 250, ''),
            ];
        } else {
            if (blank($row['category'] ?? null)) {
                return '"faktor_kategorisi" boş olamaz (veya "ozel_faktor" girin).';
            }
            $factor = $this->factorService->getActiveFactorForCategory($row['category'], $row['subcategory'] ?: null, $year);
            if (! $factor) {
                return "Faktör bulunamadı: \"{$row['category']}\"".($row['subcategory'] ? " / \"{$row['subcategory']}\"" : '').'. Şablondaki "Faktörler" sayfasındaki adları kullanın.';
            }
            $record += [
                'category' => $factor->category,
                'subcategory' => $factor->subcategory,
                'emission_factor_id' => $factor->id,
                'emission_factor' => (float) $factor->factor,
                'unit' => $factor->unit,
                'gas_type' => $factor->gas_type,
            ];
            $iso = $iso !== '' ? $iso : $factor->isoCategory();
        }

        $record['iso_category'] = $iso;
        $record['scope'] = (string) $categories[$iso]['scope'];
        $record['scope3_category'] = $categories[$iso]['scope'] === 3 ? $categories[$iso]['scope3'] : null;

        $ds = $this->norm($row['data_source'] ?? '');
        if ($ds !== '') {
            $match = collect(self::DATA_SOURCE_ALIASES)->search(fn ($aliases) => in_array($ds, $aliases, true));
            if ($match === false) {
                return "Tanınmayan veri kaynağı: \"{$row['data_source']}\" (fatura, olcum, kayit, tedarikci, tahmin, anket, harcama).";
            }
            $record['data_source'] = $match;
        }

        $facilityName = trim($row['facility'] ?? '');
        if ($facilityName !== '') {
            $key = $this->norm($facilityName);
            if ($facility = $facilities->get($key)) {
                $record['facility_id'] = $facility->id;
            } elseif ($createFacilities) {
                $newFacilities[$key] ??= Str::limit($facilityName, 250, '');
                $record['_new_facility'] = $key;
            } else {
                return "Tesis bulunamadı: \"{$facilityName}\". Önce Tesisler sayfasından ekleyin veya otomatik oluşturmayı seçin.";
            }
        }

        return $record;
    }

    private function readRows(string $path, string $extension): array
    {
        if ($extension === 'xlsx') {
            $reader = new XlsxReader();
            $reader->open($path);
            $rows = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v, $row->toArray());
                    if (count($rows) > self::MAX_ROWS + 1) {
                        break;
                    }
                }
                break;
            }
            $reader->close();

            return $rows;
        }

        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1254');
        }
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        $first = $lines[0] ?? '';
        $delimiter = collect([';' => substr_count($first, ';'), "\t" => substr_count($first, "\t"), ',' => substr_count($first, ',')])
            ->sortDesc()->keys()->first();

        return array_map(fn ($line) => str_getcsv($line, $delimiter, '"', ''), $lines);
    }

    private function mapHeader(array $header): array
    {
        $map = [];
        foreach ($header as $index => $title) {
            $normalized = $this->norm((string) $title);
            foreach (self::COLUMNS as $key => [, $aliases]) {
                if (! isset($map[$key]) && in_array($normalized, $aliases, true)) {
                    $map[$key] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    private function norm(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii(trim($value), 'tr'))), '_');
    }

    private function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        $value = str_replace([' ', "\u{00A0}"], '', (string) $value);
        if ($value === '') {
            return null;
        }
        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = strrpos($value, ',') > strrpos($value, '.')
                ? str_replace(['.', ','], ['', '.'], $value)
                : str_replace(',', '', $value);
        } elseif (str_contains($value, ',')) {
            $value = str_replace(',', '.', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
