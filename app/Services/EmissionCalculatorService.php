<?php

namespace App\Services;

use App\Models\Company;
use App\Models\EmissionSource;
use Illuminate\Support\Collection;

class EmissionCalculatorService
{
    /**
     * Calculate total emissions for a company by scope.
     */
    public function calculateTotalsByScope(Company $company, ?int $year = null): array
    {
        $query = $company->emissionSources();

        if ($year) {
            $query->where('year', $year);
        }

        $sources = $query->get();

        return [
            'scope1' => $sources->where('scope', '1')->sum('total_emission'),
            'scope2' => $sources->where('scope', '2')->sum('total_emission'),
            'scope3' => $sources->where('scope', '3')->sum('total_emission'),
            'total' => $sources->sum('total_emission'),
        ];
    }

    /**
     * Calculate emissions by scope for a specific period (PERIYOT BAZLI HİYERARŞİK).
     * 
     * @param Company $company
     * @param int $year
     * @param string $reportType 'annual', 'quarterly', 'monthly'
     * @param string|null $reportPeriod NULL, 'Q1'-'Q4', '1'-'12'
     * @return array
     */
    public function calculateTotalsByScopeForPeriod(Company $company, int $year, string $reportType = 'annual', ?string $reportPeriod = null): array
    {
        // Periyot bazlı hiyerarşik filtreleme ile emission source'ları al
        $sources = \App\Models\EmissionSource::where('company_id', $company->id)
            ->forReportPeriod($year, $reportType, $reportPeriod)
            ->get();

        return [
            'scope1' => $sources->where('scope', '1')->sum('total_emission'),
            'scope2' => $sources->where('scope', '2')->sum('total_emission'),
            'scope3' => $sources->where('scope', '3')->sum('total_emission'),
            'total' => $sources->sum('total_emission'),
        ];
    }

    /**
     * Calculate emission for a single source.
     */
    public function calculateEmission(float $amount, float $emissionFactor): float
    {
        return round($amount * $emissionFactor, 2);
    }

    /**
     * Get emission sources grouped by scope.
     */
    public function getSourcesByScope(Company $company, ?int $year = null): Collection
    {
        $query = $company->emissionSources();

        if ($year) {
            $query->where('year', $year);
        }

        return $query->get()->groupBy('scope');
    }

    /**
     * Get default emission factors (example data).
     */
    public function getDefaultEmissionFactors(): array
    {
        return [
            'electricity' => [
                'unit' => 'kWh',
                'factor' => 0.475, // kg CO2e per kWh (Türkiye grid mix)
                'category' => 'Elektrik Tüketimi',
                'scope' => '2',
            ],
            'natural_gas' => [
                'unit' => 'm³',
                'factor' => 2.03, // kg CO2e per m³
                'category' => 'Doğalgaz Tüketimi',
                'scope' => '1',
            ],
            'diesel' => [
                'unit' => 'L',
                'factor' => 2.68, // kg CO2e per liter
                'category' => 'Dizel Yakıt',
                'scope' => '1',
            ],
            'gasoline' => [
                'unit' => 'L',
                'factor' => 2.31, // kg CO2e per liter
                'category' => 'Benzin',
                'scope' => '1',
            ],
            'lpg' => [
                'unit' => 'L',
                'factor' => 1.51, // kg CO2e per liter
                'category' => 'LPG',
                'scope' => '1',
            ],
            'business_travel' => [
                'unit' => 'km',
                'factor' => 0.255, // kg CO2e per km
                'category' => 'İş Seyahatleri',
                'scope' => '3',
            ],
            'waste' => [
                'unit' => 'kg',
                'factor' => 0.021, // kg CO2e per kg waste
                'category' => 'Atık',
                'scope' => '3',
            ],
            'water' => [
                'unit' => 'm³',
                'factor' => 0.344, // kg CO2e per m³
                'category' => 'Su Tüketimi',
                'scope' => '3',
            ],
        ];
    }

    /**
     * Format emission value with unit.
     */
    public function formatEmission(float $emission, string $unit = 'ton CO₂e'): string
    {
        if ($emission >= 1000) {
            return number_format($emission / 1000, 2, ',', '.') . ' ' . $unit;
        }

        return number_format($emission, 2, ',', '.') . ' kg CO₂e';
    }
}

