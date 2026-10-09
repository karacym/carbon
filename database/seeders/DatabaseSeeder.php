<?php

namespace Database\Seeders;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Plan;
use App\Models\Company;
use App\Models\EmissionFactor;
use App\Models\EmissionSource;
use App\Models\Facility;
use App\Models\InventoryYear;
use App\Models\Lead;
use App\Models\User;
use App\Models\Verification;
use App\Services\ReportService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Throwable;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([SettingsSeeder::class, EmissionFactorSeeder::class, EmissionFactorLibrarySeeder::class]);

        User::create([
            'name' => 'Platform Yöneticisi',
            'email' => 'admin@carbonfp.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'job_title' => 'Sistem Yöneticisi',
            'email_verified_at' => now(),
        ]);

        $verifier = User::create([
            'name' => 'Ahmet Doğrulayıcı',
            'email' => 'verifier@carbonfp.com',
            'password' => Hash::make('verifier123'),
            'role' => 'verifier',
            'job_title' => 'Baş Doğrulayıcı (ISO 14064-3)',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Elif Denetçi',
            'email' => 'verifier2@carbonfp.com',
            'password' => Hash::make('verifier123'),
            'role' => 'verifier',
            'job_title' => 'Doğrulayıcı',
            'email_verified_at' => now(),
        ]);

        $demo = Company::create([
            'name' => 'Örnek Teknoloji A.Ş.',
            'legal_name' => 'Örnek Teknoloji Yazılım ve Danışmanlık Anonim Şirketi',
            'organization_type' => OrganizationType::Corporate,
            'sector' => 'Bilişim ve Teknoloji',
            'nace_code' => '62.01',
            'employee_count' => 150,
            'annual_revenue' => 185000000,
            'tax_number' => '1234567890',
            'tax_office' => 'Kozyatağı',
            'address' => 'Atatürk Bulvarı No:123 Kat:5',
            'city' => 'İstanbul',
            'district' => 'Ataşehir',
            'country' => 'Türkiye',
            'contact_email' => 'info@ornekteknoloji.com',
            'phone' => '0216 555 00 00',
            'website' => 'https://ornekteknoloji.com',
            'base_year' => now()->year - 3,
            'reduction_target_percent' => 42,
            'target_year' => 2030,
            'plan' => Plan::Professional,
            'status' => OrganizationStatus::Active,
            'subscription_ends_at' => now()->addYear(),
        ]);

        User::create([
            'name' => 'Mehmet Yönetici',
            'email' => 'company@carbonfp.com',
            'password' => Hash::make('company123'),
            'role' => 'company',
            'job_title' => 'Sürdürülebilirlik Müdürü',
            'company_id' => $demo->id,
            'email_verified_at' => now(),
        ]);

        $karabey = Company::create([
            'name' => 'KaraBey',
            'organization_type' => OrganizationType::Sme,
            'sector' => 'Tekstil',
            'employee_count' => 50,
            'address' => 'Sanayi Bölgesi',
            'city' => 'İstanbul',
            'country' => 'Türkiye',
            'contact_email' => 'karacym03@gmail.com',
            'plan' => Plan::Starter,
            'status' => OrganizationStatus::Active,
        ]);

        User::create([
            'name' => 'Savaş Kara',
            'email' => 'karacym03@gmail.com',
            'password' => Hash::make('admin123'),
            'role' => 'company',
            'company_id' => $karabey->id,
            'email_verified_at' => now(),
        ]);

        $others = [
            ['Yeşil Enerji Ltd. Şti.', OrganizationType::Sme, 'Enerji', 75, 'Ankara', 'info@yesilenerji.com', Plan::Starter, OrganizationStatus::Trial],
            ['Tekstil Sanayi A.Ş.', OrganizationType::Corporate, 'Tekstil', 300, 'İzmir', 'iletisim@tekstilsanayi.com', Plan::Professional, OrganizationStatus::Active],
            ['Örnekköy Belediyesi', OrganizationType::Municipality, 'Yerel Yönetim', 1200, 'Bursa', 'cevre@ornekkoy.bel.tr', Plan::PublicSector, OrganizationStatus::Active],
            ['Kuzey Teknik Üniversitesi', OrganizationType::University, 'Yükseköğretim', 2600, 'Trabzon', 'surdurulebilirlik@kuzeyteknik.edu.tr', Plan::PublicSector, OrganizationStatus::Trial],
        ];

        foreach ($others as $i => [$name, $type, $sector, $employees, $city, $email, $plan, $status]) {
            $company = Company::create([
                'name' => $name,
                'organization_type' => $type,
                'sector' => $sector,
                'employee_count' => $employees,
                'city' => $city,
                'country' => 'Türkiye',
                'address' => 'Merkez Mah. No:'.(10 + $i),
                'contact_email' => $email,
                'plan' => $plan,
                'status' => $status,
                'subscription_ends_at' => $status === OrganizationStatus::Trial ? now()->addDays(14) : now()->addYear(),
            ]);

            User::create([
                'name' => $name.' Sorumlusu',
                'email' => 'kullanici'.($i + 1).'@example.com',
                'password' => Hash::make('password123'),
                'role' => 'company',
                'company_id' => $company->id,
                'email_verified_at' => now(),
            ]);
        }

        $this->seedEmissions($demo);
        $this->seedReports($demo, $verifier);
        $this->seedLeads();

        $this->command?->info('Demo hesapları: admin@carbonfp.com / admin123 · verifier@carbonfp.com / verifier123 · company@carbonfp.com / company123');
    }

    private function seedEmissions(Company $company): void
    {
        $hq = Facility::create(['company_id' => $company->id, 'name' => 'Merkez Ofis ve Veri Merkezi', 'address' => 'Atatürk Bulvarı No:123', 'city' => 'İstanbul']);
        $depot = Facility::create(['company_id' => $company->id, 'name' => 'Gebze Lojistik Deposu', 'address' => 'GOSB 1600. Sokak No:4', 'city' => 'Kocaeli']);

        // [factor category, subcategory prefix, iso, facility, description, amount, data source, trend per year, calculation inputs]
        $profile = [
            ['Doğalgaz', 'Doğal Gaz', '1.1', $hq, 'Bina ısıtma kazanları', 15000, 'invoice', [1.0, 0.94, 0.86], null],
            ['Hareketli Yanma', 'Motorin (karayolu', '1.2', $hq, 'Şirket araç filosu (yakıt kartı)', 2500, 'records', [1.0, 0.95, 0.9], null],
            ['Hareketli Yanma', 'Motorin (iş makinesi', '1.2', $depot, 'Depo forkliftleri', 1800, 'records', [1.0, 1.0, 1.05], null],
            ['Soğutucu Gaz ve Kaçak Emisyonlar', 'R-410A', '1.4', $hq, 'VRF klima sistemi kaçak dolumu', 6.5, 'records', [1.0, 0.6, 0.8], ['method' => 'recharge', 'recharged_kg' => 6.5]],
            ['Soğutucu Gaz ve Kaçak Emisyonlar', 'R-404A', '1.4', $depot, 'Soğuk oda (charge 24 kg, kaçak oranı %15)', 3.6, 'estimate', [1.0, 1.0, 1.0], ['method' => 'leak_rate', 'charge_kg' => 24, 'leak_rate' => 15]],
            ['Elektrik', 'Türkiye Ulusal Şebeke', '2.1', $hq, 'Ofis ve veri merkezi elektrik tüketimi', 125000, 'invoice', [1.0, 0.94, 0.87], null],
            ['Elektrik', 'Türkiye Ulusal Şebeke', '2.1', $depot, 'Depo aydınlatma ve şarj istasyonları', 48000, 'invoice', [1.0, 1.0, 0.96], null],
            ['Yakıt ve Enerji Kaynaklı (WTT)', 'Doğal gaz WTT', '4.6', $hq, 'Doğal gazın yukarı akış emisyonları', 15000, 'invoice', [1.0, 0.94, 0.86], null],
            ['Yakıt ve Enerji Kaynaklı (WTT)', 'Motorin WTT', '4.6', null, 'Motorinin yukarı akış emisyonları', 4300, 'records', [1.0, 0.97, 0.97], null],
            ['Yük Taşımacılığı', 'Kamyon - ortalama', '3.1', $depot, 'Tedarikçiden depoya gelen sevkiyatlar', 210000, 'supplier', [1.0, 1.05, 1.38], null],
            ['Yolcu Taşımacılığı', 'Uçak - kısa mesafe', '3.5', null, 'Yurt dışı müşteri ziyaretleri', 180000, 'records', [1.0, 1.1, 0.9], null],
            ['Yolcu Taşımacılığı', 'Uçak - yurt içi', '3.5', null, 'Yurt içi iş seyahatleri', 95000, 'records', [1.0, 0.9, 0.85], null],
            ['Yolcu Taşımacılığı', 'Otobüs - şehir içi', '3.3', $hq, 'Çalışanların işe gidiş-gelişi (anket, 150 çalışan)', 420000, 'survey', [1.0, 0.8, 0.82], null],
            ['Satın Alınan Malzemeler', 'Kağıt ve karton', '4.1', $hq, 'Ofis kağıdı ve ambalaj kartonu', 6.8, 'supplier', [1.0, 0.9, 0.75], null],
            ['Satın Alınan Malzemeler', 'Plastik - ortalama', '4.1', $depot, 'Streç film ve plastik ambalaj', 2.1, 'supplier', [1.0, 1.0, 1.1], null],
            ['Atık Bertarafı', 'Karışık ticari atık', '4.3', null, 'Düzenli depolamaya giden karışık atık', 9.5, 'estimate', [1.0, 0.92, 0.8], null],
            ['Atık Bertarafı', 'Geri dönüşüm', '4.3', null, 'Ayrı toplanan geri dönüştürülebilir atık', 6.2, 'records', [1.0, 1.1, 1.2], null],
        ];

        $currentYear = now()->year;
        $years = [$currentYear - 3, $currentYear - 2, $currentYear - 1];

        foreach ($years as $i => $year) {
            foreach ($profile as [$category, $subcategory, $iso, $facility, $description, $amount, $dataSource, $trend, $inputs]) {
                $factor = EmissionFactor::where('category', $category)->where('subcategory', 'like', $subcategory.'%')->first();
                if (! $factor) {
                    continue;
                }

                EmissionSource::create([
                    'company_id' => $company->id,
                    'facility_id' => $facility?->id,
                    'year' => $year,
                    'period_type' => 'annual',
                    'iso_category' => $iso,
                    'scope3_category' => config('ghg.iso_categories')[$iso]['scope3'],
                    'category' => $factor->getFullName(),
                    'description' => $description,
                    'amount' => round($amount * $trend[$i], $amount < 100 ? 2 : 0),
                    'unit' => $factor->unit,
                    'emission_factor' => (float) $factor->factor,
                    'emission_factor_id' => $factor->id,
                    'gas_type' => $factor->gas_type,
                    'data_source' => $dataSource,
                    'calculation_inputs' => $inputs,
                    'status' => 'draft',
                ]);
            }

            $notes = [
                '1.3' => ['status' => 'not_applicable', 'reason' => 'Kuruluşta kimyasal dönüşüm içeren endüstriyel proses bulunmamaktadır.'],
                '1.5' => ['status' => 'not_applicable', 'reason' => 'Kuruluşun yönetiminde arazi veya orman varlığı yoktur.'],
                '2.2' => ['status' => 'not_applicable', 'reason' => 'Dışarıdan buhar, ısı veya soğutma satın alınmamaktadır.'],
                '3.2' => ['status' => 'not_applicable', 'reason' => 'Yazılım ürünleri dijital olarak teslim edilmektedir.'],
                '3.4' => ['status' => 'excluded', 'reason' => 'Yıllık ziyaretçi sayısı düşüktür; tarama analizine göre toplamın %0,5\'inden azdır.'],
                '4.2' => ['status' => 'excluded', 'reason' => 'Sermaye malı alımı (sunucu, mobilya) tarama analizinde toplamın %2\'sinin altında bulunmuştur.'],
                '4.4' => ['status' => 'not_applicable', 'reason' => 'Kiralanan varlıklar operasyonel kontrol kapsamında Kategori 1 ve 2\'de raporlanmaktadır.'],
                '4.5' => ['status' => 'no_data', 'reason' => 'Hizmet alımları için harcama verisi bir sonraki dönemde toplanacaktır.'],
                '5.1' => ['status' => 'not_applicable', 'reason' => 'Satılan yazılımların kullanım aşaması enerji tüketimi müşteri altyapısındadır.'],
                '5.2' => ['status' => 'not_applicable', 'reason' => 'Kiraya verilen varlık bulunmamaktadır.'],
                '5.3' => ['status' => 'not_applicable', 'reason' => 'Fiziksel ürün satışı bulunmamaktadır.'],
                '5.4' => ['status' => 'not_applicable', 'reason' => 'Finansal yatırım faaliyeti bulunmamaktadır.'],
                '6.1' => ['status' => 'not_applicable', 'reason' => 'Diğer dolaylı emisyon kaynağı tespit edilmemiştir.'],
            ];

            InventoryYear::create([
                'company_id' => $company->id,
                'year' => $year,
                'materiality_threshold' => 5,
                'category_notes' => $notes,
                'energy' => [
                    'solar_generated_kwh' => $i === 0 ? 0 : 38000,
                    'solar_self_consumed_kwh' => $i === 0 ? 0 : 36000,
                    'grid_export_kwh' => $i === 0 ? 0 : 2000,
                    'residual_mix_factor' => null,
                    'certificates' => $i === 2 ? [['type' => 'YEK-G', 'kwh' => 60000, 'reference' => 'EPİAŞ YEK-G '.$year.'-000184']] : [],
                ],
                'intensity_metrics' => [['name' => 'Kapalı alan başına', 'unit' => 'm²', 'value' => 4200]],
                'change_explanation' => $i === 2
                    ? 'Gebze deposundaki sevkiyat hacmi yeni müşteri sözleşmeleri nedeniyle %31 artmıştır. Merkez ofiste LED dönüşümü ve çatı GES\'i ile elektrik tüketimi azalmış, 60.000 kWh YEK-G belgesi temin edilmiştir.'
                    : null,
            ]);
        }
    }

    private function seedReports(Company $company, User $verifier): void
    {
        $service = app(ReportService::class);
        $currentYear = now()->year;

        try {
            $verified = $service->generateReport($company, $currentYear - 2);
            Verification::create(['report_id' => $verified->id, 'verifier_id' => $verifier->id, 'status' => 'pending']);
            $service->verifyReport($verified->fresh(), $verifier->id, 'approved', 'Veriler kanıt belgelerle tutarlı. Makul güvence seviyesinde doğrulanmıştır.');

            $pending = $service->generateReport($company, $currentYear - 1);
            Verification::create(['report_id' => $pending->id, 'verifier_id' => $verifier->id, 'status' => 'pending']);
        } catch (Throwable $e) {
            $this->command?->warn('Örnek raporlar oluşturulamadı: '.$e->getMessage());
        }
    }

    private function seedLeads(): void
    {
        $leads = [
            ['Zeynep Arslan', 'zeynep@marmaralojistik.com', 'Marmara Lojistik A.Ş.', OrganizationType::Corporate, 'demo', 'new', 'CBAM kapsamında Avrupa\'ya ihracat yapıyoruz, Kapsam 3 lojistik emisyonlarını raporlamamız gerekiyor.'],
            ['Kemal Öztürk', 'kemal.ozturk@egebelediyesi.bel.tr', 'Ege Belediyesi', OrganizationType::Municipality, 'public_sector', 'contacted', 'İklim eylem planımız için belediye hizmet binalarının karbon envanterini çıkarmak istiyoruz.'],
            ['Ayşe Yılmaz', 'ayse@yilmazgida.com', 'Yılmaz Gıda', OrganizationType::Sme, 'quote', 'qualified', '45 çalışanlı bir gıda üreticisiyiz; yıllık paket fiyatı hakkında bilgi almak istiyoruz.'],
        ];

        foreach ($leads as [$name, $email, $organization, $type, $interest, $status, $message]) {
            Lead::create([
                'name' => $name,
                'email' => $email,
                'organization' => $organization,
                'organization_type' => $type,
                'interest' => $interest,
                'status' => $status,
                'message' => $message,
                'ip_address' => '127.0.0.1',
            ]);
        }
    }
}
