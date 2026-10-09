<?php

namespace App\Services;

use App\Models\EmissionFactor;
use App\Models\EmissionFactorSource;
use Illuminate\Support\Facades\Log;

class EmissionFactorService
{
    /**
     * Belirli bir kategori için en uygun aktif faktörü getir
     * Öncelik sırası: Tier 1 (ülkeye özel) > Tier 2 (bölgesel) > Tier 3 (global)
     */
    public function getActiveFactorForCategory(string $category, ?string $subcategory = null, ?int $year = null)
    {
        $year = $year ?? date('Y');
        
        $query = EmissionFactor::active()
            ->forCategory($category)
            ->byPriority(); // Tier + Priority + Year sıralaması

        if ($subcategory) {
            $query->where('subcategory', $subcategory);
        }

        // Yıl kontrolü (valid_from ve valid_until aralığında veya en son faktör)
        $query->where(function($q) use ($year) {
            $q->whereYear('valid_from', '<=', $year)
              ->whereYear('valid_until', '>=', $year);
        });

        $factor = $query->first();

        // Eğer yıl için faktör bulunamazsa, YIL KONTROLÜ OLMADAN tekrar dene
        if (!$factor) {
            $fallbackQuery = EmissionFactor::where('is_active', true) // SADECE is_active kontrolü (tarih kontrolü YOK!)
                ->forCategory($category)
                ->byPriority(); // En güncel faktörü getirir

            if ($subcategory) {
                $fallbackQuery->where('subcategory', $subcategory);
            }

            $factor = $fallbackQuery->first();
            
            if ($factor) {
                Log::info("Belirtilen yıl için faktör bulunamadı, en son faktör kullanılıyor", [
                    'category' => $category,
                    'subcategory' => $subcategory,
                    'requested_year' => $year,
                    'factor_year' => $factor->source_year,
                    'factor_valid_from' => $factor->valid_from,
                    'factor_valid_until' => $factor->valid_until,
                ]);
            }
        }

        if (!$factor) {
            Log::warning("Aktif emisyon faktörü bulunamadı", [
                'category' => $category,
                'subcategory' => $subcategory,
                'year' => $year,
            ]);
        }

        return $factor;
    }

    /**
     * Kategori için mevcut tüm faktörleri listele (tier bazlı)
     */
    public function getAvailableFactors(string $category)
    {
        return EmissionFactor::active()
            ->forCategory($category)
            ->byPriority()
            ->get()
            ->groupBy('tier');
    }

    /**
     * Faktörün detaylı bilgilerini array olarak döndür
     */
    public function getFactorDetails(EmissionFactor $factor)
    {
        return [
            'id' => $factor->id,
            'category' => $factor->category,
            'subcategory' => $factor->subcategory,
            'unit' => $factor->unit,
            'factor' => $factor->factor,
            'source_name' => $factor->getSourceLabel(),
            'source_year' => $factor->source_year,
            'source_document' => $factor->source_document,
            'source_url' => $factor->source_url,
            'source_page' => $factor->source_page,
            'tier' => $factor->tier,
            'tier_label' => $factor->getTierLabel(),
            'description' => $factor->description,
            'calculation_method' => $factor->calculation_method,
            'valid_from' => $factor->valid_from?->format('d.m.Y'),
            'valid_until' => $factor->valid_until?->format('d.m.Y'),
        ];
    }

    /**
     * Hesaplama yap
     */
    public function calculateEmission(float $amount, EmissionFactor $factor)
    {
        // kg cinsinden hesapla
        $emissionKg = $amount * $factor->factor;
        
        // ton'a çevir
        $emissionTon = $emissionKg / 1000;
        
        return [
            'emission_kg' => round($emissionKg, 2),
            'emission_ton' => round($emissionTon, 2),
            'calculation' => "{$amount} {$factor->unit} × {$factor->factor} kg/{$factor->unit} = {$emissionKg} kg = {$emissionTon} ton CO₂e",
        ];
    }

    /**
     * Tüm kaynakları kontrol et ve süresi dolacak faktörleri tespit et
     */
    public function checkExpiringFactors($daysThreshold = 90)
    {
        return EmissionFactor::active()
            ->where('valid_until', '<=', now()->addDays($daysThreshold))
            ->where('valid_until', '>=', now())
            ->with('source')
            ->get();
    }

    /**
     * Kaynakların güncelleme gereksinimini kontrol et
     */
    public function getSourcesNeedingCheck()
    {
        $sources = EmissionFactorSource::active()->get();
        
        return $sources->filter(function ($source) {
            return $source->needsCheck();
        });
    }

    /**
     * Faktör istatistikleri
     */
    public function getStatistics()
    {
        return [
            'total_factors' => EmissionFactor::count(),
            'active_factors' => EmissionFactor::active()->count(),
            'by_tier' => EmissionFactor::active()
                ->selectRaw('tier, COUNT(*) as count')
                ->groupBy('tier')
                ->pluck('count', 'tier'),
            'by_source' => EmissionFactor::active()
                ->with('source')
                ->get()
                ->groupBy('source.source_name')
                ->map->count(),
            'expiring_soon' => $this->checkExpiringFactors()->count(),
        ];
    }
}

