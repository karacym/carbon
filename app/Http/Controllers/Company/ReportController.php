<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {
    }

    /**
     * Display a listing of reports.
     */
    public function index(Request $request)
    {
        $company = $request->user()->company;

        if (!$company) {
            return redirect()->route('dashboard')->with('error', 'Şirket bilgisi bulunamadı.');
        }

        $reports = $company->reports()
            ->with(['verification'])
            ->latest()
            ->paginate(10);

        return view('company.reports.index', compact('reports', 'company'));
    }

    /**
     * Show the form for creating a new report.
     */
    public function create(Request $request)
    {
        $company = $request->user()->company;
        $currentYear = (int) date('Y');
        $years = range($currentYear, $currentYear - 8);

        return view('company.reports.create', compact('company', 'years'));
    }

    /**
     * Store a newly created report.
     */
    public function store(Request $request)
    {
        $company = $request->user()->company;

        $validated = $request->validate([
            'year' => 'required|integer|min:2000|max:' . (date('Y') + 1),
            'report_type' => 'required|in:annual,quarterly,monthly',
            'report_period' => 'nullable|string|max:10',
        ]);

        // period_type'a göre period_value kontrolü
        if ($validated['report_type'] === 'annual') {
            $validated['report_period'] = null;
        } elseif ($validated['report_type'] === 'quarterly') {
            if (!in_array($validated['report_period'] ?? '', ['Q1', 'Q2', 'Q3', 'Q4'])) {
                return back()->withErrors(['report_period' => 'Lütfen geçerli bir çeyrek seçin'])->withInput();
            }
        } elseif ($validated['report_type'] === 'monthly') {
            if (!is_numeric($validated['report_period']) || $validated['report_period'] < 1 || $validated['report_period'] > 12) {
                return back()->withErrors(['report_period' => 'Lütfen geçerli bir ay seçin'])->withInput();
            }
        }

        // AYNI PERİYOT için rapor var mı kontrol et
        $existingReport = $company->reports()
            ->where('year', $validated['year'])
            ->where('report_type', $validated['report_type'])
            ->where('report_period', $validated['report_period'])
            ->first();

        if ($existingReport) {
            $periodName = $existingReport->report_type_display;
            return back()->with('error', "Bu periyot için rapor zaten mevcut: {$periodName}");
        }

        // Seçilen periyot için emisyon kaynağı var mı kontrol et
        $sources = \App\Models\EmissionSource::where('company_id', $company->id)
            ->forReportPeriod($validated['year'], $validated['report_type'], $validated['report_period'])
            ->count();

        if ($sources === 0) {
            $periodName = $validated['report_type'] === 'annual' ? 'Bu yıl' : ($validated['report_type'] === 'quarterly' ? $validated['report_period'] : 'Bu ay');
            return back()->with('error', "{$periodName} için hiç emisyon kaynağı bulunamadı. Lütfen önce emisyon kaynağı ekleyin.");
        }

        try {
            $report = $this->reportService->generateReport(
                $company,
                $validated['year'],
                $validated['report_type'],
                $validated['report_period']
            );

            \App\Support\Activity::log('report.created', "Rapor oluşturuldu: {$report->report_code}", $report);

            return redirect()->route('company.reports.show', $report)
                ->with('success', 'Rapor başarıyla oluşturuldu: ' . $report->report_type_display);
        } catch (\Exception $e) {
            return back()->with('error', 'Rapor oluşturulurken hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified report.
     */
    public function show(Request $request, $id)
    {
        $report = \App\Models\Report::with(['company', 'verification.verifier'])->findOrFail($id);

        // Check ownership
        if ($report->company_id !== $request->user()->company_id) {
            abort(403);
        }

        // ÖNEMLİ: SNAPSHOT verilerini kullan (canlı verileri değil!)
        $sources = $report->snapshotEmissions()
            ->orderBy('scope')
            ->get()
            ->groupBy('scope');

        return view('company.reports.show', compact('report', 'sources'));
    }

    /**
     * Download the PDF report.
     */
    public function download(Request $request, $id)
    {
        $report = \App\Models\Report::findOrFail($id);

        // Check ownership
        if ($report->company_id !== $request->user()->company_id) {
            abort(403);
        }

        if (!$report->pdf_path || !Storage::disk('public')->exists($report->pdf_path)) {
            return back()->with('error', 'PDF dosyası bulunamadı.');
        }

        return Storage::disk('public')->download(
            $report->pdf_path,
            "CarbonFP_Report_{$report->year}_{$report->report_code}.pdf"
        );
    }

    /**
     * Download English PDF version of the report.
     */
    public function downloadEn(Request $request, $id)
    {
        $report = \App\Models\Report::findOrFail($id);

        // Check ownership
        if ($report->company_id !== $request->user()->company_id) {
            abort(403);
        }

        if (!$report->pdf_path_en || !Storage::disk('public')->exists($report->pdf_path_en)) {
            return back()->with('error', 'İngilizce PDF dosyası bulunamadı.');
        }

        return Storage::disk('public')->download(
            $report->pdf_path_en,
            "CarbonFP_Report_{$report->year}_{$report->report_code}_EN.pdf"
        );
    }
}

