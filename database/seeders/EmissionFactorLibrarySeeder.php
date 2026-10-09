<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Extended emission factor library (idempotent). Values are kg CO₂e per unit.
 */
class EmissionFactorLibrarySeeder extends Seeder
{
    private const SOURCES = [
        'DEFRA' => [
            'url' => 'https://www.gov.uk/government/publications/greenhouse-gas-reporting-conversion-factors-2024',
            'document' => 'UK Government GHG Conversion Factors for Company Reporting 2024 (DESNZ/DEFRA)',
            'description' => 'UK Department for Environment, Food & Rural Affairs - Kapsamlı global faktörler',
        ],
        'IPCC' => [
            'url' => 'https://www.ipcc-nggip.iges.or.jp/public/2006gl/',
            'document' => '2006 IPCC Guidelines for National Greenhouse Gas Inventories, Vol. 2',
            'description' => 'Intergovernmental Panel on Climate Change - Küresel emisyon faktörleri',
        ],
        'IPCC AR6' => [
            'url' => 'https://www.ipcc.ch/report/ar6/wg1/chapter/chapter-7/',
            'document' => 'IPCC AR6 WG1 Chapter 7 Supplementary Material, Table 7.SM.7 (GWP100)',
            'description' => 'IPCC Altıncı Değerlendirme Raporu küresel ısınma potansiyelleri',
        ],
    ];

    public function run(): void
    {
        $sourceIds = [];
        foreach (self::SOURCES as $name => $meta) {
            $sourceIds[$name] = DB::table('emission_factor_sources')->where('source_name', $name)->value('id')
                ?? DB::table('emission_factor_sources')->insertGetId([
                    'source_name' => $name,
                    'source_url' => $meta['url'],
                    'check_frequency' => 'yearly',
                    'last_checked' => now(),
                    'is_active' => true,
                    'priority' => 2,
                    'description' => $meta['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        $this->classifyExisting();

        foreach ($this->factors() as $f) {
            [$category, $sub, $unit, $factor, $co2, $ch4, $n2o, $source, $year, $iso, $scope3, $tier, $unc, $gas, $desc, $table] = $f;

            $values = [
                'fuel_type' => $category,
                'gas_type' => $gas,
                'factor' => $factor,
                'co2_factor' => $co2,
                'ch4_factor' => $ch4,
                'n2o_factor' => $n2o,
                'iso_category' => $iso,
                'scope3_category' => $scope3,
                'source_id' => $sourceIds[$source],
                'source_year' => $year,
                'year' => $year,
                'source_document' => self::SOURCES[$source]['document'],
                'source_url' => self::SOURCES[$source]['url'],
                'source_table' => $table,
                'priority' => 2,
                'tier' => $tier,
                'uncertainty' => $unc,
                'valid_from' => "{$year}-01-01",
                'valid_until' => ($year + 3).'-12-31',
                'is_active' => true,
                'description' => $desc,
                'calculation_method' => "CO₂e (kg) = Faaliyet verisi ({$unit}) × {$factor} kg CO₂e/{$unit}",
                'updated_at' => now(),
            ];

            $key = ['category' => $category, 'subcategory' => $sub, 'unit' => $unit, 'source_year' => $year];

            if (DB::table('emission_factors')->where($key)->exists()) {
                DB::table('emission_factors')->where($key)->update($values);
            } else {
                DB::table('emission_factors')->insert($key + $values + ['created_at' => now()]);
            }
        }
    }

    /** Assign ISO subcategory and uncertainty to the base factor set. */
    private function classifyExisting(): void
    {
        $rules = [
            ['Elektrik', null, '2.1', null, 5],
            ['Doğalgaz', null, '1.1', null, 5],
            ['Yakıt', null, '1.2', null, 5],
            ['Lojistik', null, '3.1', 4, 15],
            ['Hammadde', 'Su Tüketimi', '4.1', 1, 30],
            ['Hammadde', null, '4.1', 1, 30],
        ];

        foreach ($rules as [$category, $sub, $iso, $scope3, $unc]) {
            DB::table('emission_factors')
                ->where('category', $category)
                ->when($sub, fn ($q) => $q->where('subcategory', $sub))
                ->whereNull('iso_category')
                ->update(['iso_category' => $iso, 'scope3_category' => $scope3, 'uncertainty' => $unc]);
        }
    }

    /**
     * [category, subcategory, unit, factor, co2, ch4, n2o, source, year, iso, scope3, tier, uncertainty %, gas, description, table]
     */
    private function factors(): array
    {
        $refrigerants = [];
        foreach (config('ghg.refrigerants') as $gas => $meta) {
            $refrigerants[] = [
                'Soğutucu Gaz ve Kaçak Emisyonlar', $gas, 'kg', $meta['gwp'], null, null, null, 'IPCC AR6', 2021,
                '1.4', null, 1, 10, $gas,
                "{$gas} ({$meta['composition']}) kaçağı. Faaliyet verisi: dönem içinde kaçan / yeniden doldurulan gaz miktarı (kg). Faktör, gazın AR6 GWP100 değeridir.",
                'Table 7.SM.7',
            ];
        }

        return array_merge([
            // Kategori 1.1 · Sabit yanma
            ['Sabit Yanma', 'Doğal gaz (kWh, üst ısıl değer)', 'kWh', 0.1829, 0.1826, 0.00027, 0.00010, 'DEFRA', 2024, '1.1', null, 3, 5, null, 'Kazan, brülör ve proses ısıtıcılarında doğal gaz yanması; fatura kWh değeri ile.', 'Fuels · Gaseous fuels'],
            ['Sabit Yanma', 'Motorin (jeneratör, kazan, yangın pompası)', 'litre', 2.6616, 2.6402, 0.00287, 0.01853, 'DEFRA', 2024, '1.1', null, 3, 5, null, 'Sabit ekipmanlarda motorin yanması (%100 mineral motorin).', 'Fuels · Liquid fuels'],
            ['Sabit Yanma', 'LPG (tüp, kazan)', 'kg', 2.9396, 2.9339, 0.00186, 0.00384, 'DEFRA', 2024, '1.1', null, 3, 5, null, 'LPG tüpleri ve LPG yakıtlı kazanlar; tüketim kg cinsinden.', 'Fuels · Gaseous fuels'],
            ['Sabit Yanma', 'Fuel oil', 'litre', 3.1752, 3.1636, 0.00405, 0.00755, 'DEFRA', 2024, '1.1', null, 3, 5, null, 'Fuel oil yakıtlı kazan ve fırınlar.', 'Fuels · Liquid fuels'],
            ['Sabit Yanma', 'Kömür (endüstriyel)', 'kg', 2.4030, 2.3803, 0.00062, 0.02209, 'DEFRA', 2024, '1.1', null, 3, 7, null, 'Endüstriyel kömür yakma; tesis bazlı ısıl değer varsa özel faktör tercih edilmelidir.', 'Fuels · Solid fuels'],

            // Kategori 1.2 · Hareketli yanma
            ['Hareketli Yanma', 'Motorin (karayolu taşıtları)', 'litre', 2.6616, 2.6402, 0.00009, 0.02131, 'DEFRA', 2024, '1.2', null, 3, 5, null, 'Şirket araçlarında motorin tüketimi (yakıt kartı / fatura).', 'Fuels · Liquid fuels'],
            ['Hareketli Yanma', 'Benzin (karayolu taşıtları)', 'litre', 2.3403, 2.3307, 0.00669, 0.00291, 'DEFRA', 2024, '1.2', null, 3, 5, null, 'Şirket araçlarında benzin tüketimi.', 'Fuels · Liquid fuels'],
            ['Hareketli Yanma', 'LPG (otogaz)', 'litre', 1.5571, 1.5539, 0.00122, 0.00198, 'DEFRA', 2024, '1.2', null, 3, 5, null, 'LPG yakıtlı araçlar.', 'Fuels · Gaseous fuels'],
            ['Hareketli Yanma', 'Motorin (iş makinesi, forklift, off-road)', 'litre', 2.6616, 2.6402, 0.00287, 0.01853, 'DEFRA', 2024, '1.2', null, 3, 5, null, 'Forklift, iş makinesi ve jeneratör dışı off-road ekipmanlar.', 'Fuels · Liquid fuels'],

            // Kategori 1.4 · Diğer kaçaklar
            ['Soğutucu Gaz ve Kaçak Emisyonlar', 'CO₂ yangın söndürücü', 'kg', 1, 1, 0, 0, 'IPCC AR6', 2021, '1.4', null, 1, 5, 'R-744', 'Dönem içinde boşaltılan / yeniden doldurulan CO₂ söndürücü miktarı.', 'Table 7.SM.7'],

            // Kategori 4.6 · Yakıt ve enerji ile ilgili (WTT)
            ['Yakıt ve Enerji Kaynaklı (WTT)', 'Doğal gaz WTT', 'm³', 0.3083, null, null, null, 'DEFRA', 2024, '4.6', 3, 3, 15, null, 'Doğal gazın çıkarılması, işlenmesi ve taşınmasından kaynaklanan yukarı akış emisyonları.', 'WTT · Fuels'],
            ['Yakıt ve Enerji Kaynaklı (WTT)', 'Motorin WTT', 'litre', 0.6200, null, null, null, 'DEFRA', 2024, '4.6', 3, 3, 15, null, 'Motorinin üretim ve dağıtımından kaynaklanan yukarı akış emisyonları.', 'WTT · Fuels'],
            ['Yakıt ve Enerji Kaynaklı (WTT)', 'Benzin WTT', 'litre', 0.6008, null, null, null, 'DEFRA', 2024, '4.6', 3, 3, 15, null, 'Benzinin üretim ve dağıtımından kaynaklanan yukarı akış emisyonları.', 'WTT · Fuels'],
            ['Yakıt ve Enerji Kaynaklı (WTT)', 'LPG WTT', 'litre', 0.1853, null, null, null, 'DEFRA', 2024, '4.6', 3, 3, 15, null, 'LPG\'nin üretim ve dağıtımından kaynaklanan yukarı akış emisyonları.', 'WTT · Fuels'],

            // Kategori 3.1 / 3.2 · Yük taşımacılığı (ton.km)
            ['Yük Taşımacılığı', 'Kamyon - ortalama (tüm HGV, ortalama doluluk)', 'ton-km', 0.1073, 0.1059, 0.00002, 0.00138, 'DEFRA', 2024, '3.1', 4, 3, 15, null, 'Karayolu yük taşımacılığı. Faaliyet verisi: taşınan ton × km. Çıkış lojistiği için ISO 3.2 seçiniz.', 'Freighting goods · HGV'],
            ['Yük Taşımacılığı', 'TIR (çekici, >33 t, ortalama doluluk)', 'ton-km', 0.0806, 0.0796, 0.00001, 0.00103, 'DEFRA', 2024, '3.1', 4, 3, 15, null, 'Uzun mesafe tır taşımacılığı.', 'Freighting goods · HGV articulated'],
            ['Yük Taşımacılığı', 'Kamyonet / van (≤3,5 t)', 'ton-km', 0.5865, 0.5800, 0.00003, 0.00647, 'DEFRA', 2024, '3.1', 4, 3, 20, null, 'Hafif ticari araçla dağıtım.', 'Freighting goods · Vans'],
            ['Yük Taşımacılığı', 'Deniz - dökme yük gemisi', 'ton-km', 0.0035, 0.0035, 0, 0.00004, 'DEFRA', 2024, '3.1', 4, 3, 20, null, 'Dökme yük (bulk carrier) deniz taşımacılığı.', 'Freighting goods · Cargo ship'],
            ['Yük Taşımacılığı', 'Deniz - Ro-Ro feribot', 'ton-km', 0.0517, 0.0511, 0.00001, 0.00058, 'DEFRA', 2024, '3.1', 4, 3, 20, null, 'Ro-Ro gemileri ile araç üstü taşımacılık.', 'Freighting goods · Cargo ship'],
            ['Yük Taşımacılığı', 'Demiryolu', 'ton-km', 0.0278, 0.0275, 0, 0.00030, 'DEFRA', 2024, '3.1', 4, 3, 20, null, 'Demiryolu yük taşımacılığı.', 'Freighting goods · Rail'],
            ['Yük Taşımacılığı', 'Hava kargo (uluslararası, RF hariç)', 'ton-km', 0.6040, 0.5980, 0.00003, 0.00597, 'DEFRA', 2024, '3.1', 4, 3, 20, null, 'Uluslararası hava kargo; ışınımsal zorlama (RF) etkisi hariç.', 'Freighting goods · Freight flights'],

            // Kategori 3.3 / 3.5 · Yolcu taşımacılığı
            ['Yolcu Taşımacılığı', 'Uçak - yurt içi (RF dahil)', 'yolcu-km', 0.2459, null, null, null, 'DEFRA', 2024, '3.5', 6, 3, 15, null, 'Yurt içi uçuşlar, ortalama yolcu; ışınımsal zorlama dahil.', 'Business travel · Air'],
            ['Yolcu Taşımacılığı', 'Uçak - kısa mesafe uluslararası, ekonomi (RF dahil)', 'yolcu-km', 0.1510, null, null, null, 'DEFRA', 2024, '3.5', 6, 3, 15, null, '3.700 km\'ye kadar uluslararası uçuşlar, ekonomi sınıfı.', 'Business travel · Air'],
            ['Yolcu Taşımacılığı', 'Uçak - uzun mesafe, ekonomi (RF dahil)', 'yolcu-km', 0.1479, null, null, null, 'DEFRA', 2024, '3.5', 6, 3, 15, null, '3.700 km üzeri uçuşlar, ekonomi sınıfı.', 'Business travel · Air'],
            ['Yolcu Taşımacılığı', 'Uçak - uzun mesafe, business (RF dahil)', 'yolcu-km', 0.4287, null, null, null, 'DEFRA', 2024, '3.5', 6, 3, 15, null, '3.700 km üzeri uçuşlar, business sınıfı.', 'Business travel · Air'],
            ['Yolcu Taşımacılığı', 'Otomobil - ortalama (yakıt bilinmiyor)', 'km', 0.1684, null, null, null, 'DEFRA', 2024, '3.5', 6, 3, 15, null, 'Özel/kiralık otomobil ile seyahat veya işe gidiş-geliş (3.3).', 'Business travel · Land'],
            ['Yolcu Taşımacılığı', 'Otobüs - şehir içi', 'yolcu-km', 0.1021, null, null, null, 'DEFRA', 2024, '3.3', 7, 3, 20, null, 'Toplu taşıma ile işe gidiş-geliş.', 'Business travel · Land'],
            ['Yolcu Taşımacılığı', 'Otobüs - şehirlerarası', 'yolcu-km', 0.0271, null, null, null, 'DEFRA', 2024, '3.5', 6, 3, 20, null, 'Şehirlerarası otobüs seyahati.', 'Business travel · Land'],
            ['Yolcu Taşımacılığı', 'Tren', 'yolcu-km', 0.0355, null, null, null, 'DEFRA', 2024, '3.5', 6, 3, 20, null, 'Ulusal demiryolu yolcu taşımacılığı.', 'Business travel · Land'],

            // Kategori 4.1 · Satın alınan malzemeler (birincil üretim, beşikten kapıya)
            ['Satın Alınan Malzemeler', 'Alüminyum (birincil)', 'ton', 9106.8, null, null, null, 'DEFRA', 2024, '4.1', 1, 3, 30, null, 'Birincil alüminyum (kutu ve folyo dahil) üretimi; beşikten kapıya.', 'Material use · Metal'],
            ['Satın Alınan Malzemeler', 'Çelik (birincil)', 'ton', 2862.6, null, null, null, 'DEFRA', 2024, '4.1', 1, 3, 30, null, 'Birincil çelik üretimi; beşikten kapıya.', 'Material use · Metal'],
            ['Satın Alınan Malzemeler', 'Plastik - ortalama', 'ton', 3116.3, null, null, null, 'DEFRA', 2024, '4.1', 1, 3, 30, null, 'Ortalama plastik hammadde (birincil üretim).', 'Material use · Plastics'],
            ['Satın Alınan Malzemeler', 'Kağıt ve karton (karışık)', 'ton', 919.4, null, null, null, 'DEFRA', 2024, '4.1', 1, 3, 30, null, 'Ambalaj, ofis kağıdı ve karton.', 'Material use · Paper'],
            ['Satın Alınan Malzemeler', 'Cam', 'ton', 1402.8, null, null, null, 'DEFRA', 2024, '4.1', 1, 3, 30, null, 'Cam ambalaj ve düz cam.', 'Material use · Glass'],
            ['Satın Alınan Malzemeler', 'Beton', 'ton', 131.8, null, null, null, 'DEFRA', 2024, '4.1', 1, 3, 30, null, 'Hazır beton; inşaat ve sermaye malları için 4.2 seçilebilir.', 'Material use · Construction'],

            // Kategori 4.3 / 5.3 · Atık
            ['Atık Bertarafı', 'Karışık ticari atık - düzenli depolama', 'ton', 467.0, null, null, null, 'DEFRA', 2024, '4.3', 5, 3, 30, null, 'Düzenli depolama sahasına gönderilen karışık ticari/endüstriyel atık. Satılan ürünlerin ömür sonu için 5.3 seçiniz.', 'Waste disposal'],
            ['Atık Bertarafı', 'Geri dönüşüm (ortalama)', 'ton', 21.3, null, null, null, 'DEFRA', 2024, '4.3', 5, 3, 30, null, 'Geri dönüşüme gönderilen atıklar (toplama ve taşıma).', 'Waste disposal'],
            ['Atık Bertarafı', 'Yakma (enerji geri kazanımlı)', 'ton', 21.3, null, null, null, 'DEFRA', 2024, '4.3', 5, 3, 30, null, 'Enerji geri kazanımlı yakma tesisine gönderilen atık.', 'Waste disposal'],
            ['Atık Bertarafı', 'Kompost', 'ton', 8.9, null, null, null, 'DEFRA', 2024, '4.3', 5, 3, 30, null, 'Organik atıkların kompostlanması.', 'Waste disposal'],
        ], $refrigerants);
    }
}
