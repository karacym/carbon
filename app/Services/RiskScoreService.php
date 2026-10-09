<?php

namespace App\Services;

use App\Models\Report;
use App\Models\EmissionSource;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

/**
 * Risk Skoru Hesaplama Servisi
 * 
 * ISO 14064-3 standartlarına uygun risk değerlendirmesi yapar.
 * Risk Skoru: 0-100 (0: Düşük Risk, 100: Kritik Risk)
 */
class RiskScoreService
{
    /**
     * Raporun genel risk skorunu hesapla
     */
    public function calculateReportRiskScore(Report $report): array
    {
        $riskScore = 0;
        $details = [];
        
        // 1. BELGE KONTROLÜ (0-30 puan)
        $documentRisk = $this->assessDocumentRisk($report);
        $riskScore += $documentRisk['score'];
        $details['document_risk'] = $documentRisk;
        
        // 2. VERİ TUTARLILIĞI (0-25 puan)
        $dataConsistencyRisk = $this->assessDataConsistency($report);
        $riskScore += $dataConsistencyRisk['score'];
        $details['data_consistency'] = $dataConsistencyRisk;
        
        // 3. YIL BAZLI KARŞILAŞTIRMA (0-20 puan)
        $yearOverYearRisk = $this->assessYearOverYear($report);
        $riskScore += $yearOverYearRisk['score'];
        $details['year_over_year'] = $yearOverYearRisk;
        
        // 4. SEKTÖR KARŞILAŞTIRMASI (0-25 puan)
        $sectorRisk = $this->assessSectorComparison($report);
        $riskScore += $sectorRisk['score'];
        $details['sector_comparison'] = $sectorRisk;
        
        return [
            'score' => min($riskScore, 100), // Maksimum 100
            'level' => $this->getRiskLevel($riskScore),
            'recommendation' => $this->getRecommendation($riskScore),
            'details' => $details,
        ];
    }
    
    /**
     * Belge risk değerlendirmesi
     */
    private function assessDocumentRisk(Report $report): array
    {
        $score = 0;
        $issues = [];
        
        $sources = $report->company->emissionSources()
            ->where('year', $report->year)
            ->get();
        
        $totalSources = $sources->count();
        $sourcesWithDocuments = 0;
        $sourcesWithVerifiedDocuments = 0;
        
        foreach ($sources as $source) {
            $documents = $source->supporting_documents ?? [];

            if (empty($documents)) {
                $score += 5; // Her belgesiz kaynak +5 puan
                $issues[] = "{$source->category} için belge eksik";
            } else {
                $sourcesWithDocuments++;
                
                if ($source->documents_verified) {
                    $sourcesWithVerifiedDocuments++;
                }
            }
        }
        
        // Belge oranı
        $documentRatio = $totalSources > 0 ? ($sourcesWithDocuments / $totalSources) * 100 : 0;
        
        if ($documentRatio < 50) {
            $score += 15; // %50'den az belgeli kaynak
            $issues[] = "Belge oranı çok düşük: %" . round($documentRatio);
        } elseif ($documentRatio < 80) {
            $score += 8; // %80'den az belgeli kaynak
            $issues[] = "Belge oranı düşük: %" . round($documentRatio);
        }
        
        return [
            'score' => min($score, 30), // Maksimum 30
            'document_ratio' => round($documentRatio, 1),
            'total_sources' => $totalSources,
            'sources_with_documents' => $sourcesWithDocuments,
            'sources_verified' => $sourcesWithVerifiedDocuments,
            'issues' => $issues,
        ];
    }
    
    /**
     * Veri tutarlılığı değerlendirmesi
     */
    private function assessDataConsistency(Report $report): array
    {
        $score = 0;
        $issues = [];
        
        $sources = $report->company->emissionSources()
            ->where('year', $report->year)
            ->get();
        
        foreach ($sources as $source) {
            // Negatif değer kontrolü
            if ($source->amount < 0) {
                $score += 10;
                $issues[] = "{$source->category}: Negatif miktar ({$source->amount})";
            }
            
            // Sıfır emisyon kontrolü
            if ($source->total_emission == 0 && $source->amount > 0) {
                $score += 5;
                $issues[] = "{$source->category}: Sıfır emisyon hesaplanmış";
            }
            
            // Anormal yüksek değer kontrolü (10x normal)
            if ($source->amount > 1000000) {
                $score += 5;
                $issues[] = "{$source->category}: Anormal yüksek tüketim";
            }
        }
        
        return [
            'score' => min($score, 25),
            'issues' => $issues,
        ];
    }
    
    /**
     * Yıl bazlı karşılaştırma
     */
    private function assessYearOverYear(Report $report): array
    {
        $score = 0;
        $issues = [];
        
        // Önceki yılın raporunu bul
        $previousReport = Report::where('company_id', $report->company_id)
            ->where('year', $report->year - 1)
            ->whereHas('verification', function($query) {
                $query->where('status', 'approved'); // Sadece onaylı raporlarla karşılaştır
            })
            ->with('verification')
            ->first();
        
        if (!$previousReport) {
            // İlk rapor - ekstra dikkatli olunmalı
            $score += 5;
            $issues[] = "İlk yıl raporu - önceki veri yok";
            
            return [
                'score' => $score,
                'is_first_year' => true,
                'issues' => $issues,
            ];
        }
        
        // Toplam emisyon karşılaştırması
        $currentTotal = $report->total_emission;
        $previousTotal = $previousReport->total_emission;
        
        if ($previousTotal > 0) {
            $changePercent = (($currentTotal - $previousTotal) / $previousTotal) * 100;
            
            // Anormal düşüş
            if ($changePercent < -70) {
                $score += 20;
                $issues[] = "%" . round(abs($changePercent)) . " düşüş (anormal!)";
            } elseif ($changePercent < -40) {
                $score += 10;
                $issues[] = "%" . round(abs($changePercent)) . " düşüş (yüksek)";
            }
            
            // Anormal artış
            if ($changePercent > 300) {
                $score += 15;
                $issues[] = "%" . round($changePercent) . " artış (anormal!)";
            } elseif ($changePercent > 150) {
                $score += 8;
                $issues[] = "%" . round($changePercent) . " artış (yüksek)";
            }
            
            return [
                'score' => min($score, 20),
                'change_percent' => round($changePercent, 1),
                'current_total' => $currentTotal,
                'previous_total' => $previousTotal,
                'issues' => $issues,
            ];
        }
        
        return [
            'score' => 0,
            'issues' => [],
        ];
    }
    
    /**
     * Sektör karşılaştırması (otomatik)
     */
    private function assessSectorComparison(Report $report): array
    {
        $score = 0;
        $issues = [];
        
        $company = $report->company;
        
        // Aynı sektördeki firmaların ortalama emisyonunu hesapla
        $sectorAverage = $this->calculateSectorAverage(
            $company->sector,
            $company->employee_count,
            $report->year
        );
        
        if (!$sectorAverage) {
            // Sektör verisi yok - ılımlı risk
            $score += 5;
            $issues[] = "Sektör verisi yetersiz - karşılaştırma yapılamadı";
            
            return [
                'score' => $score,
                'sector_average' => null,
                'issues' => $issues,
            ];
        }
        
        // Şirket başına düşen emisyon (çalışan sayısına normalize)
        $normalizedEmission = $company->employee_count > 0 
            ? ($report->total_emission / $company->employee_count) * 100 
            : 0;
        
        if ($sectorAverage['avg_per_100_employees'] > 0) {
            $diff = (($normalizedEmission - $sectorAverage['avg_per_100_employees']) / $sectorAverage['avg_per_100_employees']) * 100;
            
            // Sektör ortalamasının çok altında (şüpheli)
            if ($diff < -70) {
                $score += 25;
                $issues[] = "Sektör ortalamasının %" . round(abs($diff)) . " altında (çok şüpheli!)";
            } elseif ($diff < -40) {
                $score += 15;
                $issues[] = "Sektör ortalamasının %" . round(abs($diff)) . " altında (şüpheli)";
            } elseif ($diff < -20) {
                $score += 5;
                $issues[] = "Sektör ortalamasının %" . round(abs($diff)) . " altında";
            }
            
            return [
                'score' => min($score, 25),
                'normalized_emission' => round($normalizedEmission, 2),
                'sector_average' => round($sectorAverage['avg_per_100_employees'], 2),
                'difference_percent' => round($diff, 1),
                'sample_size' => $sectorAverage['sample_size'],
                'issues' => $issues,
            ];
        }
        
        return [
            'score' => 5,
            'issues' => ['Sektör karşılaştırması yapılamadı'],
        ];
    }
    
    /**
     * Sektör ortalamasını hesapla (otomatik - sistemdeki verilerden)
     */
    private function calculateSectorAverage(string $sector, ?int $employeeCount, int $year): ?array
    {
        // Eğer çalışan sayısı yoksa karşılaştırma yapılamaz
        if ($employeeCount === null || $employeeCount <= 0) {
            return null;
        }
        
        // Aynı sektördeki onaylı raporları al
        $sectorReports = DB::table('reports')
            ->join('companies', 'reports.company_id', '=', 'companies.id')
            ->join('verifications', 'reports.id', '=', 'verifications.report_id')
            ->where('companies.sector', $sector)
            ->where('reports.year', $year)
            ->where('verifications.status', 'approved') // Sadece onaylı raporlar
            ->where('companies.employee_count', '>', 0)
            ->select(
                'reports.total_emission',
                'companies.employee_count'
            )
            ->get();
        
        if ($sectorReports->count() < 3) {
            // En az 3 firma olmalı (istatistiksel anlam için)
            return null;
        }
        
        // Çalışan başına emisyon hesapla
        $totalNormalized = 0;
        foreach ($sectorReports as $rep) {
            $totalNormalized += ($rep->total_emission / $rep->employee_count) * 100;
        }
        
        $average = $totalNormalized / $sectorReports->count();
        
        return [
            'avg_per_100_employees' => $average,
            'sample_size' => $sectorReports->count(),
            'sector' => $sector,
            'year' => $year,
        ];
    }
    
    /**
     * Risk seviyesini belirle
     */
    private function getRiskLevel(int $score): string
    {
        if ($score >= 76) return 'critical'; // Kritik
        if ($score >= 51) return 'high'; // Yüksek
        if ($score >= 21) return 'medium'; // Orta
        return 'low'; // Düşük
    }
    
    /**
     * Risk skoruna göre öneri
     */
    private function getRecommendation(int $score): string
    {
        if ($score >= 76) {
            return 'Kritik Risk: Yerinde denetim ZORUNLU! Belgeler yetersiz veya veri tutarsız.';
        }
        
        if ($score >= 51) {
            return 'Yüksek Risk: Yerinde denetim önerilir. Detaylı belge incelemesi gerekli.';
        }
        
        if ($score >= 21) {
            return 'Orta Risk: Belgelerin detaylı incelenmesi gerekli. Ek belgeler istenebilir.';
        }
        
        return 'Düşük Risk: Desktop review (uzaktan belge incelemesi) yeterli.';
    }
    
    /**
     * Emisyon kaynağının risk skorunu hesapla
     */
    public function calculateSourceRiskScore(EmissionSource $source): array
    {
        $score = 0;
        $details = [];
        
        // 1. Belge kontrolü (0-40 puan)
        $documents = $source->supporting_documents ? json_decode($source->supporting_documents, true) : [];
        
        if (empty($documents)) {
            $score += 30;
            $details[] = 'Belge yok';
        } elseif (count($documents) < 2 && $source->amount > 5000) {
            $score += 10;
            $details[] = 'Yüksek tüketim için belge az';
        }
        
        if (!$source->documents_verified) {
            $score += 10;
            $details[] = 'Belgeler henüz doğrulanmadı';
        }
        
        // 2. Veri kontrolü (0-30 puan)
        if ($source->amount < 0) {
            $score += 30;
            $details[] = 'Negatif değer!';
        }
        
        if ($source->total_emission == 0 && $source->amount > 0) {
            $score += 20;
            $details[] = 'Sıfır emisyon hesaplanmış';
        }
        
        // 3. Büyüklük kontrolü (0-30 puan)
        if ($source->amount > 1000000) {
            $score += 15;
            $details[] = 'Anormal yüksek tüketim';
        }
        
        if ($source->total_emission > 100000) {
            $score += 15;
            $details[] = 'Anormal yüksek emisyon';
        }
        
        return [
            'score' => min($score, 100),
            'level' => $this->getRiskLevel($score),
            'details' => $details,
        ];
    }
}

