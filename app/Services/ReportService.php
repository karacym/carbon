<?php

namespace App\Services;

use App\Mail\ReportVerified;
use App\Models\Company;
use App\Models\EmissionSource;
use App\Models\Report;
use App\Models\ReportEmissionSource;
use App\Models\Setting;
use App\Models\Verification;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    public function __construct(
        protected EmissionCalculatorService $calculator,
        protected RiskScoreService $riskScoreService,
        protected ReportDocumentBuilder $documentBuilder
    ) {
    }

    /**
     * Generate a new report for a company.
     * 
     * @param Company $company
     * @param int $year
     * @param string $reportType 'annual', 'quarterly', 'monthly'
     * @param string|null $reportPeriod NULL for annual, 'Q1'-'Q4' for quarterly, '1'-'12' for monthly
     * @return Report
     */
    public function generateReport(Company $company, int $year, string $reportType = 'annual', ?string $reportPeriod = null): Report
    {
        // Periyot tarihlerini hesapla
        [$periodStart, $periodEnd] = $this->calculatePeriodDates($year, $reportType, $reportPeriod);

        // Calculate emissions (periyot bazlı)
        $totals = $this->calculator->calculateTotalsByScopeForPeriod($company, $year, $reportType, $reportPeriod);

        // Rapor kodu oluştur (periyot bilgisiyle)
        $reportCode = Report::generateReportCodeWithPeriod($reportType, $reportPeriod);

        // Create report record with version info
        $report = Report::create([
            'company_id' => $company->id,
            'report_code' => $reportCode,
            'year' => $year,
            'report_type' => $reportType,
            'report_period' => $reportPeriod,
            'total_scope1' => $totals['scope1'],
            'total_scope2' => $totals['scope2'],
            'total_scope3' => $totals['scope3'],
            'total_emission' => $totals['total'],
            'version_number' => 'v1.0',
            'is_current_version' => true,
            'data_period_start' => $periodStart,
            'data_period_end' => $periodEnd,
            'snapshot_at' => now(),
        ]);

        // SNAPSHOT: Emisyon kaynaklarının kopyasını al (periyot bazlı)
        $this->createEmissionSnapshot($report, $company, $year, $reportType, $reportPeriod);

        // 🎯 OTOMATİK RİSK SKORU HESAPLA
        $riskAssessment = $this->riskScoreService->calculateReportRiskScore($report);
        
        // Risk skorunu verification kaydında sakla (verification oluşturulduğunda)
        // Şimdilik rapor ile ilişkilendiriyoruz
        $report->update([
            'risk_score' => $riskAssessment['score'],
            'risk_level' => $riskAssessment['level'],
            'risk_details' => json_encode($riskAssessment['details']),
        ]);

        // Generate PDF
        $this->generatePdf($report);

        // Verification will be created when admin assigns a verifier

        return $report->fresh();
    }

    /**
     * Calculate period start and end dates.
     */
    protected function calculatePeriodDates(int $year, string $reportType, ?string $reportPeriod): array
    {
        if ($reportType === 'annual') {
            return ["{$year}-01-01", "{$year}-12-31"];
        }

        if ($reportType === 'quarterly' && $reportPeriod) {
            $quarters = [
                'Q1' => ['01-01', '03-31'],
                'Q2' => ['04-01', '06-30'],
                'Q3' => ['07-01', '09-30'],
                'Q4' => ['10-01', '12-31'],
            ];
            [$start, $end] = $quarters[$reportPeriod] ?? ['01-01', '12-31'];
            return ["{$year}-{$start}", "{$year}-{$end}"];
        }

        if ($reportType === 'monthly' && $reportPeriod) {
            $month = str_pad($reportPeriod, 2, '0', STR_PAD_LEFT);
            $lastDay = date('t', strtotime("{$year}-{$month}-01"));
            return ["{$year}-{$month}-01", "{$year}-{$month}-{$lastDay}"];
        }

        return ["{$year}-01-01", "{$year}-12-31"];
    }

    /**
     * Emisyon kaynaklarının snapshot'ını oluştur (DONDURULAN VERİLER)
     * PERİYOT BAZLI HİYERARŞİK MANTIKLA
     */
    protected function createEmissionSnapshot(Report $report, Company $company, int $year, string $reportType = 'annual', ?string $reportPeriod = null): void
    {
        // Periyot bazlı hiyerarşik filtreleme kullan
        $emissionSources = EmissionSource::where('company_id', $company->id)
            ->forReportPeriod($year, $reportType, $reportPeriod)
            ->with(['emissionFactor', 'facility'])
            ->get();

        $report->update(['inventory_snapshot' => \App\Models\InventoryYear::for($company, $year)->toSnapshot()]);

        DB::transaction(function () use ($report, $emissionSources) {
            foreach ($emissionSources as $source) {
                $factor = $source->emissionFactor;

                ReportEmissionSource::create([
                    'report_id' => $report->id,
                    'emission_source_id' => $source->id,
                    'emission_factor_id' => $source->emission_factor_id,
                    'category' => $source->name,
                    'facility_name' => $source->facility?->name,
                    'iso_category' => $source->iso_category ?? $factor?->isoCategory(),
                    'scope3_category' => $source->scope3_category,
                    'data_source' => $source->data_source,
                    'activity_uncertainty' => $source->activityUncertainty(),
                    'factor_uncertainty' => $source->factorUncertainty(),
                    'gas_type' => $source->gas_type,
                    'gas_split' => $source->gasSplit(),
                    'amount' => $source->amount,
                    'unit' => $source->unit,
                    'emission_factor' => $source->emission_factor,
                    'emission_factor_source' => $factor
                        ? $factor->getSourceLabel()
                        : ($source->custom_factor_source ?: 'Manuel Giriş'),
                    'emission_factor_year' => $source->emissionFactor 
                        ? ($source->emissionFactor->source_year ?? $source->emissionFactor->year)
                        : null,
                    'source_document' => $source->emissionFactor 
                        ? $source->emissionFactor->source_document 
                        : null, // 📚 Referans belgesi
                    'tier' => $source->emissionFactor 
                        ? $source->emissionFactor->tier 
                        : 3, // 🎯 Tier seviyesi
                    'total_emission' => $source->total_emission,
                    'scope' => $source->scope,
                    'calculation_method' => $source->emissionFactor 
                        ? $source->emissionFactor->calculation_method 
                        : null,
                    // 📄 BELGE BİLGİLERİNİ DE SNAPSHOT'A EKLE
                    'supporting_documents' => $source->supporting_documents, // JSON array
                    'primary_document_type' => $source->primary_document_type,
                    'document_notes' => $source->document_notes,
                    'document_request_count' => $source->document_request_count ?? 0, // ⚠️ Verifier talep sayısı
                    'documents_verified' => $source->documents_verified,
                    'documents_verified_at' => $source->documents_verified_at,
                    'documents_verified_by' => $source->documents_verified_by,
                ]);

                // Orijinal kaydı kilitle ve status güncelle
                $source->lockForReport($report->id);
            }
        });
    }

    /**
     * Generate the Turkish and English PDF documents for a report.
     */
    public function generatePdf(Report $report): string
    {
        $report->load(['company', 'verification.verifier', 'snapshotEmissions.emissionFactor']);
        $company = $report->company;

        $doc = $this->documentBuilder->build($report);
        $verifyUrl = config('app.qr_base_url')
            ? rtrim(config('app.qr_base_url'), '/').'/'.$report->report_code
            : route('public.verify.code', $report->report_code);

        $viewData = [
            'report' => $report,
            'company' => $company,
            'doc' => $doc,
            'verifyUrl' => $verifyUrl,
            'qrCode' => $this->qrDataUri($verifyUrl),
            'brand' => $this->branding(),
            'companyLogo' => $this->imageDataUri($company->logo ? Storage::disk('public')->path($company->logo) : null),
        ];

        $directory = "reports/{$company->id}";
        $paths = [];
        $outputs = [];

        foreach (['tr', 'en'] as $lang) {
            $outputs[$lang] = $this->renderPdf($viewData + ['lang' => $lang, 'chart' => $this->doughnutDataUri($doc['totals'], $lang)], $report, $viewData['brand']['name']);
            $paths[$lang] = "{$directory}/{$report->year}_{$report->report_code}_{$lang}.pdf";
            Storage::disk('public')->put($paths[$lang], $outputs[$lang]);
        }

        $report->update([
            'pdf_path' => $paths['tr'],
            'pdf_path_en' => $paths['en'],
            'hash_value' => hash('sha256', $outputs['tr']),
        ]);

        return $paths['tr'];
    }

    protected function renderPdf(array $data, Report $report, string $brandName): string
    {
        $fontCache = storage_path('fonts');
        if (! is_dir($fontCache)) {
            @mkdir($fontCache, 0755, true);
        }

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('fontCache', $fontCache);
        $options->set('dpi', 96);

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4');
        $dompdf->loadHtml(view('pdf.report', $data)->render());
        $dompdf->render();

        $lang = $data['lang'];
        $header = $data['company']->name.'  ·  '.__('report.doc_title', [], $lang);
        $code = $report->report_code;
        $footerLeft = $brandName.'  ·  '.$data['brand']['host'];
        $pageWord = __('report.page', [], $lang);

        $dompdf->getCanvas()->page_script(function (int $page, int $count, $canvas, $fontMetrics) use ($header, $code, $footerLeft, $pageWord) {
            if ($page === 1) {
                return;
            }

            $font = $fontMetrics->getFont('DejaVu Sans');
            $bold = $fontMetrics->getFont('DejaVu Sans', 'bold');
            $muted = [0.39, 0.45, 0.55];
            $width = $canvas->get_width();
            $height = $canvas->get_height();
            $left = 42.5;
            $right = $width - 42.5;

            $canvas->text($left, 28, $header, $font, 7, $muted);
            $canvas->text($right - $fontMetrics->getTextWidth($code, $bold, 7), 28, $code, $bold, 7, [0.06, 0.09, 0.16]);
            $canvas->line($left, 40, $right, 40, [0.89, 0.91, 0.94], 0.6);

            $pageText = "{$pageWord} {$page} / {$count}";
            $canvas->line($left, $height - 40, $right, $height - 40, [0.89, 0.91, 0.94], 0.6);
            $canvas->text($left, $height - 30, $footerLeft, $font, 7, $muted);
            $canvas->text($right - $fontMetrics->getTextWidth($pageText, $font, 7), $height - 30, $pageText, $font, 7, $muted);
        });

        return $dompdf->output();
    }

    protected function branding(): array
    {
        $name = Setting::get('site_name', config('app.name', 'CarbonFP'));
        $logo = Setting::get('site_logo');

        return [
            'name' => $name,
            'host' => parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url'),
            'logo' => $this->imageDataUri($logo ? Storage::disk('public')->path($logo) : null),
        ];
    }

    protected function imageDataUri(?string $path): ?string
    {
        if (! $path || ! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';
        if (! str_starts_with($mime, 'image/')) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }

    protected function qrDataUri(string $url): ?string
    {
        try {
            $renderer = new ImageRenderer(new RendererStyle(240, 1), new SvgImageBackEnd());
            $svg = (new Writer($renderer))->writeString($url);

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        } catch (\Throwable $e) {
            Log::warning('QR kod oluşturulamadı: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Verify a report.
     */
    public function verifyReport(Report $report, int $verifierId, string $status, ?string $notes = null): void
    {
        $verification = $report->verification;

        if (!$verification) {
            $verification = Verification::create([
                'report_id' => $report->id,
                'verifier_id' => $verifierId,
                'status' => $status,
                'notes' => $notes,
            ]);
        } else {
            $verification->update([
                'verifier_id' => $verifierId,
                'status' => $status,
                'notes' => $notes,
            ]);
        }

        if ($status === 'approved') {
            $report->update([
                'verified_by' => $verifierId,
                'verified_at' => now(),
            ]);
        }

        if ($status === 'rejected') {
            $report->lockedEmissionSources()->update([
                'is_locked' => false,
                'locked_at' => null,
                'locked_by_report_id' => null,
            ]);
        }

        // Report'u yenile (güncel verification bilgisiyle)
        $report->refresh();
        $report->load('verification.verifier');

        // PDF'i yeniden oluştur (durum güncellenmiş olarak)
        $this->generatePdf($report);
        
        // Rapor onaylandıysa, şirkete mail gönder
        if ($status === 'approved' && $report->company->contact_email) {
            try {
                Mail::to($report->company->contact_email)->send(new ReportVerified($report));
            } catch (\Exception $e) {
                \Log::warning('Mail gönderilemedi: ' . $e->getMessage());
            }
        }
    }

    /**
     * Get report statistics for dashboard.
     */
    public function getReportStatistics(): array
    {
        return [
            'total_reports' => Report::count(),
            'verified_reports' => Report::whereNotNull('verified_at')->count(),
            'pending_verifications' => Verification::where('status', 'pending')->count(),
            'total_emissions' => Report::sum('total_emission'),
        ];
    }

    /**
     * Verify report by hash.
     */
    public function verifyReportByHash(string $hash): ?Report
    {
        return Report::where('hash_value', $hash)->first();
    }

    /**
     * Verify report by code.
     */
    public function verifyReportByCode(string $code): ?Report
    {
        return Report::where('report_code', $code)->first();
    }

    /**
     * Doughnut chart of scope totals (tonnes) as an SVG data URI.
     */
    protected function doughnutDataUri(array $totals, string $lang = 'tr'): ?string
    {
        $sum = array_sum($totals);
        if ($sum <= 0) {
            return null;
        }

        [$dec, $thou] = $lang === 'tr' ? [',', '.'] : ['.', ','];
        $colors = [1 => '#EA580C', 2 => '#0284C7', 3 => '#7C3AED'];
        $size = 240;
        $c = $size / 2;
        $outer = 114;
        $inner = 70;
        $angle = -90.0;
        $paths = '';
        $labels = '';

        foreach ($totals as $scope => $value) {
            if ($value <= 0) {
                continue;
            }
            $share = $value / $sum * 100;
            $sweep = $share * 3.6;
            if ($sweep >= 359.99) {
                $paths .= sprintf('<circle cx="%1$s" cy="%1$s" r="%2$s" fill="none" stroke="%3$s" stroke-width="%4$s"/>', $c, ($outer + $inner) / 2, $colors[$scope], $outer - $inner);
            } else {
                $paths .= $this->arcPath($c, $outer, $inner, $angle, $angle + $sweep, $colors[$scope]);
            }
            if ($share >= 6) {
                $mid = deg2rad($angle + $sweep / 2);
                $r = ($outer + $inner) / 2;
                $text = ($lang === 'tr' ? '%' : '').number_format($share, $share >= 10 ? 0 : 1, $dec, $thou).($lang === 'tr' ? '' : '%');
                $labels .= sprintf(
                    '<text x="%.2f" y="%.2f" text-anchor="middle" font-family="DejaVu Sans" font-size="15" font-weight="bold" fill="#ffffff">%s</text>',
                    $c + $r * cos($mid), $c + $r * sin($mid) + 5, $text
                );
            }
            $angle += $sweep;
        }

        $totalText = number_format($sum, $sum >= 1000 ? 0 : 2, $dec, $thou);
        $center = sprintf(
            '<text x="%1$s" y="%2$s" text-anchor="middle" font-family="DejaVu Sans" font-size="11" fill="#64748b">%3$s</text>'
            .'<text x="%1$s" y="%4$s" text-anchor="middle" font-family="DejaVu Sans" font-size="26" font-weight="bold" fill="#0f172a">%5$s</text>'
            .'<text x="%1$s" y="%6$s" text-anchor="middle" font-family="DejaVu Sans" font-size="12" fill="#64748b">tCO2e</text>',
            $c, $c - 22, $lang === 'tr' ? 'TOPLAM' : 'TOTAL', $c + 9, $totalText, $c + 28
        );

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 '.$size.' '.$size.'">'
            .'<circle cx="'.$c.'" cy="'.$c.'" r="'.($inner - 1).'" fill="#f8fafc"/>'.$paths.$labels.$center.'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    protected function arcPath(float $c, float $outer, float $inner, float $start, float $end, string $color): string
    {
        $s = deg2rad($start);
        $e = deg2rad($end);
        $large = ($end - $start) > 180 ? 1 : 0;

        return sprintf(
            '<path d="M %.2f %.2f A %.2f %.2f 0 %d 1 %.2f %.2f L %.2f %.2f A %.2f %.2f 0 %d 0 %.2f %.2f Z" fill="%s" stroke="#ffffff" stroke-width="2"/>',
            $c + $outer * cos($s), $c + $outer * sin($s),
            $outer, $outer, $large,
            $c + $outer * cos($e), $c + $outer * sin($e),
            $c + $inner * cos($e), $c + $inner * sin($e),
            $inner, $inner, $large,
            $c + $inner * cos($s), $c + $inner * sin($s),
            $color
        );
    }
}
