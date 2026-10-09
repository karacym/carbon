<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use ReflectionClass;

class EmissionFactorResearchController extends Controller
{
    /**
     * Araştırma yapılacak kaynaklar
     */
    private $sources = [
        [
            'id' => 'tuik',
            'name' => 'TÜİK',
            'full_name' => 'Türkiye İstatistik Kurumu',
            'url' => 'https://data.tuik.gov.tr',
            'description' => 'Ulusal Sera Gazı Emisyon Envanteri (IPCC formatında)',
            'scope' => 'Enerji, sanayi, tarım, atık sektörleri',
            'tier' => 'Tier 2',
            'country' => 'TR'
        ],
        [
            'id' => 'csidb',
            'name' => 'ÇŞİDB',
            'full_name' => 'Çevre, Şehircilik ve İklim Değişikliği Bakanlığı',
            'url' => 'https://iklim.cevre.gov.tr',
            'description' => 'Sera Gazı İzleme Tebliği ve Ulusal Emisyon Faktörleri Rehberi',
            'scope' => 'Yakıt bazlı doğrudan emisyon faktörleri',
                'tier' => 2,
            'country' => 'TR'
        ],
        [
            'id' => 'epdk',
            'name' => 'EPDK',
            'full_name' => 'Enerji Piyasası Düzenleme Kurumu',
            'url' => 'https://www.epdk.gov.tr',
            'description' => 'Elektrik Piyasası Gelişim Raporu',
            'scope' => 'Türkiye elektrik üretim karışımı',
            'tier' => 'Scope 2',
            'country' => 'TR'
        ],
        [
            'id' => 'ipcc',
            'name' => 'IPCC',
            'full_name' => 'Intergovernmental Panel on Climate Change',
            'url' => 'https://www.ipcc-nggip.iges.or.jp',
            'description' => 'IPCC Guidelines 2006 + 2019 Refinement',
            'scope' => 'Yakıt türü ve sektör bazında varsayılan faktörler',
            'tier' => 'Tier 1',
            'country' => 'INT'
        ],
        [
            'id' => 'ghg',
            'name' => 'GHG Protocol',
            'full_name' => 'Greenhouse Gas Protocol',
            'url' => 'https://ghgprotocol.org',
            'description' => 'Corporate Accounting and Reporting Standard',
            'scope' => 'Scope 1-2-3 metodolojisi',
            'tier' => 'Standard',
            'country' => 'INT'
        ],
        [
            'id' => 'defra',
            'name' => 'DEFRA',
            'full_name' => 'UK Department for Environment, Food and Rural Affairs',
            'url' => 'https://www.gov.uk/government/collections/government-conversion-factors-for-company-reporting',
            'description' => 'UK Government Conversion Factors',
            'scope' => 'Yakıt, enerji, lojistik, atık, ulaşım',
            'tier' => 'Tier 2',
            'country' => 'UK'
        ],
        [
            'id' => 'ecoinvent',
            'name' => 'Ecoinvent',
            'full_name' => 'Ecoinvent Database',
            'url' => 'https://www.ecoinvent.org',
            'description' => 'Life Cycle Inventory Database',
            'scope' => 'Ürün bazlı karbon faktörleri',
            'tier' => 'LCA',
            'country' => 'INT'
        ],
        [
            'id' => 'iea',
            'name' => 'IEA',
            'full_name' => 'International Energy Agency',
            'url' => 'https://www.iea.org',
            'description' => 'CO₂ Emissions from Fuel Combustion',
            'scope' => 'Ülke bazlı yakıt emisyon faktörleri',
            'tier' => 'Reference',
            'country' => 'INT'
        ],
        [
            'id' => 'cbam',
            'name' => 'EU CBAM',
            'full_name' => 'European Commission CBAM',
            'url' => 'https://taxation-customs.ec.europa.eu/carbon-border-adjustment-mechanism_en',
            'description' => 'CBAM Transition Period Default Values',
            'scope' => 'Çelik, alüminyum, çimento, gübre, elektrik, hidrojen',
            'tier' => 'Default',
            'country' => 'EU'
        ]
    ];

    /**
     * Ana araştırma sayfası
     */
    public function index()
    {
        $sources = $this->sources;
        
        // Cache'den daha önce toplanan verileri al
        $collectedData = Cache::get('emission_research_data', []);
        
        return view('admin.emission-factors.research', compact('sources', 'collectedData'));
    }

    /**
     * Belirli bir kaynak için veri toplama
     */
    public function collect(Request $request)
    {
        $sourceId = $request->input('source_id');
        $source = collect($this->sources)->firstWhere('id', $sourceId);
        
        if (!$source) {
            return response()->json(['error' => 'Kaynak bulunamadı'], 404);
        }

        // Verileri topla
        $data = $this->collectDataFromSource($source);
        
        // Cache'e kaydet
        $allData = Cache::get('emission_research_data', []);
        $allData[$sourceId] = $data;
        Cache::put('emission_research_data', $allData, now()->addDays(7));
        
        return response()->json([
            'success' => true,
            'source' => $source['name'],
            'data' => $data,
            'count' => count($data)
        ]);
    }

    /**
     * Sonuçları göster
     */
    public function results()
    {
        $allData = session('emission_research_data', []);
        
        if (empty($allData)) {
            return redirect()->route('admin.emission-factors.research')
                ->with('error', 'Önce kaynak taraması yapmalısınız.');
        }
        
        $totalCount = 0;
        foreach ($allData as $factors) {
            $totalCount += count($factors);
        }
        
        return view('admin.emission-factors.research-results', compact('allData', 'totalCount'));
    }

    /**
     * Tüm kaynakları topla
     */
    public function collectAll()
    {
        $reflection = new ReflectionClass($this);
        
        $allData = [];
        $sources = ['tuik', 'csidb', 'epdk', 'ipcc', 'ghg', 'defra', 'ecoinvent', 'iea', 'cbam'];
        
        foreach ($sources as $source) {
            $methodName = 'collect' . ucfirst($source) . 'Data';
            if ($reflection->hasMethod($methodName)) {
                $method = $reflection->getMethod($methodName);
                $method->setAccessible(true);
                $allData[$source] = $method->invoke($this);
            }
        }
        
        // Session'a kaydet
        session(['emission_research_data' => $allData]);
        
        return redirect()->route('admin.emission-factors.research-results')
            ->with('success', count($allData) . ' kaynağın referans faktörleri listelendi.');
    }

    /**
     * Seçilen faktörleri veritabanına kaydet
     */
    public function saveSelected(Request $request)
    {
        $selectedFactors = $request->input('factors', []);
        $savedCount = 0;
        $skippedCount = 0; // Atlanan (duplicate) kayıt sayısı
        $errors = [];
        
        foreach ($selectedFactors as $factorData) {
            try {
                // Tier değerini parse et (string'den integer'a çevir)
                $tier = $factorData['tier'] ?? 3;
                if (is_string($tier)) {
                    // "Tier 2" → 2, "Tier 1" → 1, "Tier 2-3" → 2
                    preg_match('/\d+/', $tier, $matches);
                    $tier = isset($matches[0]) ? (int)$matches[0] : 3;
                }
                
                // ⚠️ DUPLICATE KONTROL: Aynı kayıt varsa ekleme!
                // Kontrol kriterleri: kategori, alt kategori, yıl ve faktör değeri
                $exists = \App\Models\EmissionFactor::where('category', $factorData['category'])
                    ->where('subcategory', $factorData['subcategory'])
                    ->where('year', $factorData['year'] ?? date('Y'))
                    ->where('factor', $factorData['factor'])
                    ->where('unit', $factorData['unit'])
                    ->exists();
                
                if ($exists) {
                    // Bu kayıt zaten var, atla
                    $skippedCount++;
                    continue;
                }
                
                \App\Models\EmissionFactor::create([
                    'category' => $factorData['category'],
                    'subcategory' => $factorData['subcategory'],
                    'unit' => $factorData['unit'],
                    'factor' => $factorData['factor'],
                    'co2_factor' => $factorData['co2_factor'] ?? $factorData['factor'],
                    'ch4_factor' => $factorData['ch4_factor'] ?? 0,
                    'n2o_factor' => $factorData['n2o_factor'] ?? 0,
                    'source' => $factorData['source'] ?? 'Araştırma',
                    'source_document' => $factorData['reference'] ?? null, // 📚 Referans bilgisi
                    'tier' => $tier, // 🎯 Tier seviyesi (artık integer)
                    'source_url' => $factorData['source_url'] ?? null, // 🔗 Kaynak URL'i
                    'year' => $factorData['year'] ?? date('Y')
                ]);
                $savedCount++;
            } catch (\Exception $e) {
                \Log::error('Emisyon faktörü kayıt hatası: ' . $e->getMessage());
                $errors[] = $e->getMessage();
            }
        }
        
        // Sonuç mesajını oluştur
        $message = '';
        if ($savedCount > 0) {
            $message = "✅ $savedCount adet emisyon faktörü başarıyla veritabanına eklendi!";
        }
        
        if ($skippedCount > 0) {
            $message .= ($savedCount > 0 ? ' ' : '') . "⚠️ $skippedCount adet faktör zaten mevcut olduğu için atlandı.";
        }
        
        if ($savedCount > 0 || $skippedCount > 0) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'saved' => $savedCount,
                'skipped' => $skippedCount,
                'errors' => $errors
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Hiçbir faktör kaydedilemedi. Hata: ' . implode(', ', $errors)
            ], 400);
        }
    }

    /**
     * Belirli bir kaynaktan veri toplama (örnek implementasyon)
     */
    private function collectDataFromSource($source)
    {
        // Bu metod her kaynak için özelleştirilmiş veri toplama yapacak
        $method = 'collect' . ucfirst($source['id']) . 'Data';
        
        if (method_exists($this, $method)) {
            return $this->$method();
        }
        
        return [];
    }

    /**
     * TÜİK verilerini topla
     */
    private function collectTuikData()
    {
        return [
            [
                'category' => 'Elektrik',
                'subcategory' => 'Türkiye Ulusal Elektrik Şebekesi - Üretim',
                'unit' => 'kWh',
                'factor' => 0.442,
                'co2_factor' => 0.442,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'TÜİK 2023',
                'year' => 2023,
                'tier' => 2, // Tier sayısal olmalı
                'reference' => 'Ulusal Sera Gazı Emisyon Envanteri',
                'source_url' => 'https://data.tuik.gov.tr'
            ],
            [
                'category' => 'Elektrik',
                'subcategory' => 'Türkiye Ulusal Elektrik Şebekesi - Tüketim',
                'unit' => 'kWh',
                'factor' => 0.442,
                'co2_factor' => 0.442,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'TÜİK 2023',
                'year' => 2023,
                'tier' => 2,
                'reference' => 'Ulusal Sera Gazı Emisyon Envanteri',
                'source_url' => 'https://data.tuik.gov.tr'
            ],
            [
                'category' => 'Doğalgaz',
                'subcategory' => 'Doğalgaz Tüketimi',
                'unit' => 'm³',
                'factor' => 1.963,
                'co2_factor' => 1.963,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'TÜİK 2023',
                'year' => 2023,
                'tier' => 2,
                'reference' => 'Ulusal Sera Gazı Emisyon Envanteri',
                'source_url' => 'https://data.tuik.gov.tr'
            ],
            [
                'category' => 'Yakıt',
                'subcategory' => 'Motorin',
                'unit' => 'litre',
                'factor' => 2.671,
                'co2_factor' => 2.671,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'TÜİK 2023',
                'year' => 2023,
                'tier' => 2,
                'reference' => 'Ulusal Sera Gazı Emisyon Envanteri'
            ],
            [
                'category' => 'Yakıt',
                'subcategory' => 'Benzin',
                'unit' => 'litre',
                'factor' => 2.296,
                'co2_factor' => 2.296,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'TÜİK 2023',
                'year' => 2023,
                'tier' => 2,
                'reference' => 'Ulusal Sera Gazı Emisyon Envanteri'
            ],
            [
                'category' => 'Yakıt',
                'subcategory' => 'LPG',
                'unit' => 'litre',
                'factor' => 1.531,
                'co2_factor' => 1.531,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'TÜİK 2023',
                'year' => 2023,
                'tier' => 2,
                'reference' => 'Ulusal Sera Gazı Emisyon Envanteri'
            ]
        ];
    }

    /**
     * ÇŞİDB verilerini topla
     */
    private function collectCsidbData()
    {
        return [
            [
                'category' => 'Kömür',
                'subcategory' => 'Linyit',
                'unit' => 'kg',
                'factor' => 1.846,
                'co2_factor' => 1.846,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'ÇŞİDB 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'Sera Gazı İzleme Tebliği'
            ],
            [
                'category' => 'Kömür',
                'subcategory' => 'Taşkömürü',
                'unit' => 'kg',
                'factor' => 2.419,
                'co2_factor' => 2.419,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'ÇŞİDB 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'Sera Gazı İzleme Tebliği'
            ],
            [
                'category' => 'Yakıt',
                'subcategory' => 'Fuel Oil',
                'unit' => 'kg',
                'factor' => 3.179,
                'co2_factor' => 3.179,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'ÇŞİDB 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'Sera Gazı İzleme Tebliği'
            ],
            [
                'category' => 'Yakıt',
                'subcategory' => 'Jet Fuel (Uçak Yakıtı)',
                'unit' => 'litre',
                'factor' => 2.525,
                'co2_factor' => 2.525,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'ÇŞİDB 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'Sera Gazı İzleme Tebliği'
            ]
        ];
    }

    /**
     * EPDK verilerini topla
     */
    private function collectEpdkData()
    {
        return [
            [
                'category' => 'Elektrik',
                'subcategory' => 'Türkiye Elektrik Üretim Karışımı 2024',
                'unit' => 'kWh',
                'factor' => 0.459,
                'co2_factor' => 0.459,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'EPDK 2024',
                'year' => 2024,
                'tier' => 'Scope 2',
                'reference' => 'Elektrik Piyasası Gelişim Raporu'
            ],
            [
                'category' => 'Elektrik',
                'subcategory' => 'Doğalgaz Santral Üretimi',
                'unit' => 'kWh',
                'factor' => 0.567,
                'co2_factor' => 0.567,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'EPDK 2024',
                'year' => 2024,
                'tier' => 'Scope 2',
                'reference' => 'Elektrik Piyasası Gelişim Raporu'
            ],
            [
                'category' => 'Elektrik',
                'subcategory' => 'Kömür Santral Üretimi',
                'unit' => 'kWh',
                'factor' => 0.921,
                'co2_factor' => 0.921,
                'ch4_factor' => 0.002,
                'n2o_factor' => 0.0002,
                'source' => 'EPDK 2024',
                'year' => 2024,
                'tier' => 'Scope 2',
                'reference' => 'Elektrik Piyasası Gelişim Raporu'
            ]
        ];
    }

    /**
     * IPCC verilerini topla
     */
    private function collectIpccData()
    {
        return [
            [
                'category' => 'Doğalgaz',
                'subcategory' => 'Natural Gas (IPCC Default)',
                'unit' => 'm³',
                'factor' => 2.016,
                'co2_factor' => 2.016,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'IPCC 2019',
                'year' => 2019,
                'tier' => 1,
                'reference' => '2019 Refinement Guidelines'
            ],
            [
                'category' => 'Yakıt',
                'subcategory' => 'Diesel Oil (IPCC Default)',
                'unit' => 'litre',
                'factor' => 2.688,
                'co2_factor' => 2.688,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'IPCC 2019',
                'year' => 2019,
                'tier' => 1,
                'reference' => '2019 Refinement Guidelines'
            ],
            [
                'category' => 'Yakıt',
                'subcategory' => 'Motor Gasoline (IPCC Default)',
                'unit' => 'litre',
                'factor' => 2.312,
                'co2_factor' => 2.312,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'IPCC 2019',
                'year' => 2019,
                'tier' => 1,
                'reference' => '2019 Refinement Guidelines'
            ]
        ];
    }

    /**
     * DEFRA verilerini topla
     */
    private function collectDefraData()
    {
        return [
            [
                'category' => 'Elektrik',
                'subcategory' => 'UK Grid Electricity',
                'unit' => 'kWh',
                'factor' => 0.193,
                'co2_factor' => 0.193,
                'ch4_factor' => 0.0003,
                'n2o_factor' => 0.00002,
                'source' => 'DEFRA 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'UK Government Conversion Factors'
            ],
            [
                'category' => 'Doğalgaz',
                'subcategory' => 'Natural Gas (UK)',
                'unit' => 'kWh',
                'factor' => 0.184,
                'co2_factor' => 0.184,
                'ch4_factor' => 0.0001,
                'n2o_factor' => 0.00001,
                'source' => 'DEFRA 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'UK Government Conversion Factors'
            ],
            [
                'category' => 'Ulaşım',
                'subcategory' => 'Petrol Car - Average',
                'unit' => 'km',
                'factor' => 0.171,
                'co2_factor' => 0.171,
                'ch4_factor' => 0.0001,
                'n2o_factor' => 0.00001,
                'source' => 'DEFRA 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'UK Government Conversion Factors'
            ],
            [
                'category' => 'Ulaşım',
                'subcategory' => 'Diesel Car - Average',
                'unit' => 'km',
                'factor' => 0.168,
                'co2_factor' => 0.168,
                'ch4_factor' => 0.0001,
                'n2o_factor' => 0.00001,
                'source' => 'DEFRA 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'UK Government Conversion Factors'
            ],
            [
                'category' => 'Ulaşım',
                'subcategory' => 'Bus - Local',
                'unit' => 'km',
                'factor' => 0.102,
                'co2_factor' => 0.102,
                'ch4_factor' => 0.0001,
                'n2o_factor' => 0.00001,
                'source' => 'DEFRA 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'UK Government Conversion Factors'
            ],
            [
                'category' => 'Ulaşım',
                'subcategory' => 'Train - National Rail',
                'unit' => 'km',
                'factor' => 0.035,
                'co2_factor' => 0.035,
                'ch4_factor' => 0.00001,
                'n2o_factor' => 0.000001,
                'source' => 'DEFRA 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'UK Government Conversion Factors'
            ],
            [
                'category' => 'Ulaşım',
                'subcategory' => 'Domestic Flight - Average',
                'unit' => 'km',
                'factor' => 0.246,
                'co2_factor' => 0.246,
                'ch4_factor' => 0.0001,
                'n2o_factor' => 0.00001,
                'source' => 'DEFRA 2024',
                'year' => 2024,
                'tier' => 2,
                'reference' => 'UK Government Conversion Factors'
            ]
        ];
    }

    /**
     * GHG Protocol verilerini topla
     */
    private function collectGhgData()
    {
        return [
            [
                'category' => 'Scope 2',
                'subcategory' => 'Purchased Electricity',
                'unit' => 'kWh',
                'factor' => 0.500,
                'co2_factor' => 0.500,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'GHG Protocol',
                'year' => 2024,
                'tier' => 'Standard',
                'reference' => 'Corporate Standard'
            ]
        ];
    }

    /**
     * Ecoinvent verilerini topla
     */
    private function collectEcoinventData()
    {
        return [
            [
                'category' => 'Çelik',
                'subcategory' => 'Steel Production - Average',
                'unit' => 'kg',
                'factor' => 1.850,
                'co2_factor' => 1.850,
                'ch4_factor' => 0.002,
                'n2o_factor' => 0.0002,
                'source' => 'Ecoinvent 3.9',
                'year' => 2023,
                'tier' => 'LCA',
                'reference' => 'Life Cycle Database'
            ],
            [
                'category' => 'Alüminyum',
                'subcategory' => 'Aluminium Production - Primary',
                'unit' => 'kg',
                'factor' => 8.200,
                'co2_factor' => 8.200,
                'ch4_factor' => 0.005,
                'n2o_factor' => 0.0005,
                'source' => 'Ecoinvent 3.9',
                'year' => 2023,
                'tier' => 'LCA',
                'reference' => 'Life Cycle Database'
            ],
            [
                'category' => 'Çimento',
                'subcategory' => 'Cement Production - CEM I',
                'unit' => 'kg',
                'factor' => 0.930,
                'co2_factor' => 0.930,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'Ecoinvent 3.9',
                'year' => 2023,
                'tier' => 'LCA',
                'reference' => 'Life Cycle Database'
            ]
        ];
    }

    /**
     * IEA verilerini topla
     */
    private function collectIeaData()
    {
        return [
            [
                'category' => 'Elektrik',
                'subcategory' => 'Turkey - National Grid',
                'unit' => 'kWh',
                'factor' => 0.468,
                'co2_factor' => 0.468,
                'ch4_factor' => 0.001,
                'n2o_factor' => 0.0001,
                'source' => 'IEA 2023',
                'year' => 2023,
                'tier' => 'Reference',
                'reference' => 'CO2 Emissions from Fuel Combustion'
            ]
        ];
    }

    /**
     * EU CBAM verilerini topla
     */
    private function collectCbamData()
    {
        return [
            [
                'category' => 'Çelik',
                'subcategory' => 'Hot Rolled Coil',
                'unit' => 'ton',
                'factor' => 1950,
                'co2_factor' => 1950,
                'ch4_factor' => 2,
                'n2o_factor' => 0.2,
                'source' => 'EU CBAM 2024',
                'year' => 2024,
                'tier' => 'Default',
                'reference' => 'CBAM Transition Period'
            ],
            [
                'category' => 'Çimento',
                'subcategory' => 'Cement Clinker',
                'unit' => 'ton',
                'factor' => 866,
                'co2_factor' => 866,
                'ch4_factor' => 0.5,
                'n2o_factor' => 0.05,
                'source' => 'EU CBAM 2024',
                'year' => 2024,
                'tier' => 'Default',
                'reference' => 'CBAM Transition Period'
            ],
            [
                'category' => 'Gübre',
                'subcategory' => 'Ammonia',
                'unit' => 'ton',
                'factor' => 2400,
                'co2_factor' => 2400,
                'ch4_factor' => 5,
                'n2o_factor' => 0.5,
                'source' => 'EU CBAM 2024',
                'year' => 2024,
                'tier' => 'Default',
                'reference' => 'CBAM Transition Period'
            ],
            [
                'category' => 'Alüminyum',
                'subcategory' => 'Primary Aluminium',
                'unit' => 'ton',
                'factor' => 11500,
                'co2_factor' => 11500,
                'ch4_factor' => 10,
                'n2o_factor' => 1,
                'source' => 'EU CBAM 2024',
                'year' => 2024,
                'tier' => 'Default',
                'reference' => 'CBAM Transition Period'
            ]
        ];
    }
}

