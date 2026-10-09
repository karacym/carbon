<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Genel Ayarlar
            [
                'key' => 'site_name',
                'value' => 'CarbonFP',
                'type' => 'text',
                'group' => 'general',
                'label' => 'Site Adı',
                'description' => 'Uygulamanın adı',
            ],
            [
                'key' => 'site_tagline',
                'value' => 'Karbon Ayak İzi Yönetim Sistemi',
                'type' => 'text',
                'group' => 'general',
                'label' => 'Site Sloganı',
                'description' => 'Site açıklama metni',
            ],
            [
                'key' => 'site_logo',
                'value' => '',
                'type' => 'image',
                'group' => 'general',
                'label' => 'Site Logosu',
                'description' => 'Navigation logosu (resim dosyası)',
            ],
            
            // Şirket Bilgileri
            [
                'key' => 'company_email',
                'value' => 'info@carbonfp.com',
                'type' => 'email',
                'group' => 'company',
                'label' => 'İletişim E-posta',
                'description' => 'Şirket iletişim e-posta adresi',
            ],
            [
                'key' => 'company_phone',
                'value' => '+90 XXX XXX XX XX',
                'type' => 'phone',
                'group' => 'company',
                'label' => 'İletişim Telefon',
                'description' => 'Şirket iletişim telefonu',
            ],
            [
                'key' => 'company_address',
                'value' => 'İstanbul, Türkiye',
                'type' => 'textarea',
                'group' => 'company',
                'label' => 'Adres',
                'description' => 'Şirket adresi',
            ],
            [
                'key' => 'company_website',
                'value' => 'https://carbonfp.com',
                'type' => 'text',
                'group' => 'company',
                'label' => 'Web Sitesi',
                'description' => 'Şirket web sitesi URL',
            ],
            
            // Sistem Ayarları
            [
                'key' => 'pdf_footer_text',
                'value' => '© 2025 CarbonFP. Tüm hakları saklıdır.',
                'type' => 'text',
                'group' => 'system',
                'label' => 'PDF Footer Metni',
                'description' => 'PDF raporlarında footer metni',
            ],
            [
                'key' => 'verification_url',
                'value' => 'https://carbonfp.com/verify',
                'type' => 'text',
                'group' => 'system',
                'label' => 'Doğrulama URL',
                'description' => 'Belge doğrulama URL prefix',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}

