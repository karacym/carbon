<?php

namespace App\Http\Controllers\Verifier;

use App\Http\Controllers\Controller;
use App\Models\EmissionSource;
use App\Models\Report;
use App\Models\Verification;
use App\Services\ReportService;
use App\Services\RiskScoreService;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VerificationController extends Controller
{
    public const STATUSES = [
        'pending' => 'Bekleyen',
        'approved' => 'Onaylanan',
        'rejected' => 'Reddedilen',
    ];

    public function __construct(
        protected ReportService $reportService,
        protected RiskScoreService $riskScoreService
    ) {
    }

    public function index(Request $request)
    {
        $status = array_key_exists($request->get('status'), self::STATUSES) ? $request->get('status') : 'pending';

        $base = Verification::where('verifier_id', $request->user()->id);

        $verifications = (clone $base)
            ->where('status', $status)
            ->with(['report.company'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('report', fn ($r) => $r
                ->where('report_code', 'like', '%'.$request->q.'%')
                ->orWhereHas('company', fn ($c) => $c->where('name', 'like', '%'.$request->q.'%'))))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('verifier.verifications.index', compact('verifications', 'status', 'counts'));
    }

    public function show(Request $request, Verification $verification)
    {
        $this->authorizeVerification($request, $verification);

        $verification->load(['report.company', 'verifier']);
        $report = $verification->report;

        $sources = $report->snapshotEmissions
            ->sortBy('scope')
            ->groupBy('scope');

        if ($verification->status === 'pending' || $verification->report_risk_details === null) {
            $riskAssessment = $this->riskScoreService->calculateReportRiskScore($report);
            $verification->update([
                'report_risk_score' => $riskAssessment['score'],
                'report_risk_details' => $riskAssessment['details'],
            ]);
            $report->update([
                'risk_score' => $riskAssessment['score'],
                'risk_level' => $riskAssessment['level'],
                'risk_details' => $riskAssessment['details'],
            ]);
        }

        return view('verifier.verifications.show', compact('verification', 'report', 'sources'));
    }

    public function edit(Request $request, Verification $verification)
    {
        $this->authorizeVerification($request, $verification);

        return redirect()->to(route('verifier.verifications.show', $verification).'#karar');
    }

    public function update(Request $request, Verification $verification)
    {
        $this->authorizeVerification($request, $verification);

        if ($verification->status !== 'pending') {
            return redirect()->route('verifier.verifications.show', $verification)
                ->with('error', 'Bu doğrulama zaten sonuçlandırılmış.');
        }

        $validated = $request->validate([
            'status' => 'required|in:approved,rejected,pending',
            'verification_type' => 'required|in:desktop_review,site_visit,additional_docs_required,rejected',
            'notes' => 'nullable|required_if:status,rejected|string|max:2000',
            'site_visit_required' => 'nullable|boolean',
            'site_visit_date' => 'nullable|date|after_or_equal:today',
            'additional_documents' => 'nullable|required_if:verification_type,additional_docs_required|string|max:2000',
            'additional_docs_deadline' => 'nullable|date|after:today',
        ], [
            'notes.required_if' => 'Ret gerekçesi zorunludur.',
            'additional_documents.required_if' => 'Talep edilen belgeleri belirtin.',
        ]);

        $updateData = [
            'status' => $validated['status'],
            'verification_type' => $validated['verification_type'],
            'notes' => $validated['notes'] ?? null,
        ];

        if ($validated['verification_type'] === 'site_visit' || $request->boolean('site_visit_required')) {
            $updateData['site_visit_required'] = true;
            $updateData['site_visit_status'] = $request->filled('site_visit_date') ? 'scheduled' : 'requested';
            $updateData['site_visit_requested_by'] = 'verifier';
            $updateData['site_visit_scheduled_date'] = $validated['site_visit_date'] ?? null;
            $updateData['status'] = 'pending';
        }

        if ($validated['verification_type'] === 'additional_docs_required') {
            $updateData['additional_documents_requested'] = $validated['additional_documents'];
            $updateData['additional_documents_deadline'] = $validated['additional_docs_deadline'] ?? now()->addDays(7);
            $updateData['status'] = 'pending';
        }

        if ($validated['verification_type'] === 'desktop_review' && $validated['status'] === 'approved') {
            $updateData['desktop_review_completed_at'] = now();
        }

        $verification->update($updateData);
        $report = $verification->report;

        if (in_array($updateData['status'], ['approved', 'rejected'], true)) {
            $this->reportService->verifyReport($report, $request->user()->id, $updateData['status'], $validated['notes'] ?? null);

            if ($updateData['status'] === 'approved') {
                $sourceIds = $report->snapshotEmissions()->pluck('emission_source_id')->filter();

                EmissionSource::whereIn('id', $sourceIds)
                    ->whereNotNull('supporting_documents')
                    ->update([
                        'documents_verified' => true,
                        'documents_verified_at' => now(),
                        'documents_verified_by' => $request->user()->id,
                    ]);
            }

            Activity::log(
                'verification.'.$updateData['status'],
                ($updateData['status'] === 'approved' ? 'Rapor doğrulandı: ' : 'Rapor reddedildi: ').$report->report_code,
                $report,
                [],
                $report->company_id,
            );

            return redirect()->route('verifier.verifications.index', ['status' => $updateData['status']])
                ->with('success', $updateData['status'] === 'approved' ? 'Rapor onaylandı.' : 'Rapor reddedildi.');
        }

        Activity::log(
            'verification.updated',
            match ($validated['verification_type']) {
                'site_visit' => "Yerinde denetim planlandı: {$report->report_code}",
                'additional_docs_required' => "Ek belge talep edildi: {$report->report_code}",
                default => "Doğrulama güncellendi: {$report->report_code}",
            },
            $report,
            [],
            $report->company_id,
        );

        return redirect()->route('verifier.verifications.show', $verification)
            ->with('success', 'Doğrulama güncellendi.');
    }

    public function download(Request $request, Report $report)
    {
        $this->authorizeReport($request, $report);

        if (! $report->pdf_path || ! Storage::disk('public')->exists($report->pdf_path)) {
            return back()->with('error', 'PDF dosyası bulunamadı.');
        }

        return Storage::disk('public')->download(
            $report->pdf_path,
            "CarbonFP_Report_{$report->year}_{$report->report_code}.pdf"
        );
    }

    public function downloadEn(Request $request, Report $report)
    {
        $this->authorizeReport($request, $report);

        if (! $report->pdf_path_en || ! Storage::disk('public')->exists($report->pdf_path_en)) {
            return back()->with('error', 'İngilizce PDF dosyası bulunamadı.');
        }

        return Storage::disk('public')->download(
            $report->pdf_path_en,
            "CarbonFP_Report_{$report->year}_{$report->report_code}_EN.pdf"
        );
    }

    private function authorizeVerification(Request $request, Verification $verification): void
    {
        abort_unless((int) $verification->verifier_id === (int) $request->user()->id, 403, 'Bu doğrulama size atanmamış.');
    }

    private function authorizeReport(Request $request, Report $report): void
    {
        abort_unless((int) $report->verification?->verifier_id === (int) $request->user()->id, 403, 'Bu rapor size atanmamış.');
    }
}
