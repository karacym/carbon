<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Report;
use App\Models\User;
use App\Models\Verification;
use App\Services\ReportService;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {
    }

    public function index(Request $request)
    {
        $reports = Report::with(['company', 'verification.verifier'])
            ->when($request->status === 'unassigned', fn ($q) => $q->doesntHave('verification'))
            ->when($request->status === 'in_review', fn ($q) => $q->whereNull('verified_at')->whereHas('verification', fn ($v) => $v->where('status', 'pending')))
            ->when($request->status === 'approved', fn ($q) => $q->where(fn ($w) => $w->whereNotNull('verified_at')->orWhereHas('verification', fn ($v) => $v->where('status', 'approved'))))
            ->when($request->status === 'rejected', fn ($q) => $q->whereHas('verification', fn ($v) => $v->where('status', 'rejected')))
            ->when($request->filled('company'), fn ($q) => $q->where('company_id', $request->integer('company')))
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->integer('year')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('report_code', 'like', '%'.$request->q.'%')
                ->orWhereHas('company', fn ($c) => $c->where('name', 'like', '%'.$request->q.'%'))))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'unassigned' => Report::doesntHave('verification')->count(),
            'in_review' => Report::whereNull('verified_at')->whereHas('verification', fn ($v) => $v->where('status', 'pending'))->count(),
        ];

        $companies = Company::orderBy('name')->pluck('name', 'id');
        $years = Report::query()->distinct()->orderByDesc('year')->pluck('year');

        return view('admin.reports.index', compact('reports', 'counts', 'companies', 'years'));
    }

    public function show(Report $report)
    {
        $report->load(['company', 'verification.verifier']);

        $sources = $report->snapshotEmissions
            ->sortBy('scope')
            ->groupBy('scope');

        $verifiers = User::where('role', 'verifier')
            ->where('is_active', true)
            ->withCount(['verifications as open_count' => fn ($q) => $q->where('status', 'pending')])
            ->orderBy('name')
            ->get();

        $verificationStats = [
            'count' => $report->verificationLogs()->count(),
            'last' => $report->verificationLogs()->latest('created_at')->value('created_at'),
        ];

        return view('admin.reports.show', compact('report', 'sources', 'verifiers', 'verificationStats'));
    }

    public function download(Report $report)
    {
        if (! $report->pdf_path || ! Storage::disk('public')->exists($report->pdf_path)) {
            return back()->with('error', 'PDF dosyası bulunamadı.');
        }

        return response()->file(Storage::disk('public')->path($report->pdf_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="CarbonFP_Report_'.$report->year.'_'.$report->report_code.'.pdf"',
        ]);
    }

    public function downloadEn(Report $report)
    {
        if (! $report->pdf_path_en || ! Storage::disk('public')->exists($report->pdf_path_en)) {
            return back()->with('error', 'İngilizce PDF dosyası bulunamadı.');
        }

        return response()->file(Storage::disk('public')->path($report->pdf_path_en), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="CarbonFP_Report_'.$report->year.'_'.$report->report_code.'_EN.pdf"',
        ]);
    }

    public function assignVerifier(Request $request, Report $report)
    {
        $validated = $request->validate([
            'verifier_id' => ['required', Rule::exists('users', 'id')->where('role', 'verifier')->where('is_active', true)],
        ]);

        $verification = $report->verification;

        if ($verification && $verification->status !== 'pending') {
            return back()->with('error', 'Sonuçlanmış bir doğrulamanın doğrulayıcısı değiştirilemez.');
        }

        if ($verification) {
            $verification->update(['verifier_id' => $validated['verifier_id']]);
        } else {
            Verification::create([
                'report_id' => $report->id,
                'verifier_id' => $validated['verifier_id'],
                'status' => 'pending',
            ]);
        }

        $report->refresh()->load('verification.verifier');
        $this->reportService->generatePdf($report);

        Activity::log(
            'verification.assigned',
            "{$report->report_code} raporuna doğrulayıcı atandı: {$report->verification->verifier->name}",
            $report,
            [],
            $report->company_id,
        );

        return back()->with('success', 'Doğrulayıcı atandı.');
    }

    public function destroy(Report $report)
    {
        foreach ([$report->pdf_path, $report->pdf_path_en] as $path) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $report->lockedEmissionSources()->update(['is_locked' => false, 'locked_at' => null, 'locked_by_report_id' => null]);

        Activity::log('report.deleted', "Rapor silindi: {$report->report_code}", null, [], $report->company_id);
        $report->delete();

        return redirect()->route('admin.reports.index')->with('success', 'Rapor silindi.');
    }
}
