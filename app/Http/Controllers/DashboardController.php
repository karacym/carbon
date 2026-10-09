<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationType;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\EmissionSource;
use App\Models\Lead;
use App\Models\Report;
use App\Models\User;
use App\Models\Verification;
use App\Services\EmissionCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(
        protected EmissionCalculatorService $calculator
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        if ($request->routeIs('dashboard')) {
            return redirect()->route(match ($user->role) {
                'admin' => 'admin.dashboard',
                'verifier' => 'verifier.dashboard',
                default => 'company.dashboard',
            });
        }

        return match ($user->role) {
            'admin' => $this->adminDashboard(),
            'company' => $this->companyDashboard($request),
            'verifier' => $this->verifierDashboard($user),
            default => redirect()->route('home'),
        };
    }

    protected function adminDashboard()
    {
        $stats = [
            'companies' => Company::count(),
            'companies_new' => Company::where('created_at', '>=', now()->subDays(30))->count(),
            'users' => User::count(),
            'active_users' => User::where('last_login_at', '>=', now()->subDays(30))->count(),
            'reports' => Report::count(),
            'verified_reports' => Report::whereNotNull('verified_at')->count(),
            'pending_verifications' => Verification::where('status', 'pending')->count(),
            'unassigned_reports' => Report::doesntHave('verification')->count(),
            'total_emissions' => (float) Report::sum('total_emission'),
            'new_leads' => Lead::where('status', 'new')->count(),
        ];

        // Son 12 ay: oluşturulan / doğrulanan rapor sayıları
        $months = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $since = $months->first();
        $created = Report::where('created_at', '>=', $since)->get(['created_at'])
            ->countBy(fn ($r) => $r->created_at->format('Y-m'));
        $verified = Report::where('verified_at', '>=', $since)->get(['verified_at'])
            ->countBy(fn ($r) => $r->verified_at->format('Y-m'));

        $reportChart = [
            'labels' => $months->map(fn (Carbon $m) => $m->translatedFormat('M y'))->values(),
            'created' => $months->map(fn (Carbon $m) => $created[$m->format('Y-m')] ?? 0)->values(),
            'verified' => $months->map(fn (Carbon $m) => $verified[$m->format('Y-m')] ?? 0)->values(),
        ];

        $typeCounts = Company::selectRaw('organization_type, count(*) as total')
            ->groupBy('organization_type')
            ->pluck('total', 'organization_type');

        $orgTypes = collect(OrganizationType::cases())
            ->map(fn ($t) => ['label' => $t->shortLabel(), 'value' => (int) ($typeCounts[$t->value] ?? 0)])
            ->filter(fn ($t) => $t['value'] > 0)
            ->values();

        $unassignedReports = Report::with('company')->doesntHave('verification')->latest()->limit(5)->get();
        $recentReports = Report::with(['company', 'verification'])->latest()->limit(6)->get();
        $recentLeads = Lead::latest()->limit(5)->get();
        $activities = ActivityLog::with(['user', 'company'])->latest('created_at')->limit(8)->get();

        return view('admin.dashboard', compact(
            'stats', 'reportChart', 'orgTypes', 'unassignedReports', 'recentReports', 'recentLeads', 'activities'
        ));
    }

    protected function companyDashboard(Request $request)
    {
        $company = $request->user()->company;

        if (! $company) {
            return redirect()->route('home')->with('error', 'Kurum bilgisi bulunamadı.');
        }

        $dataYears = EmissionSource::where('company_id', $company->id)
            ->distinct()->orderByDesc('year')->pluck('year')->map(fn ($y) => (int) $y);

        $years = $dataYears->concat([(int) date('Y')])->unique()->sortDesc()->values();

        $year = (int) $request->integer('year', $dataYears->max() ?? (int) date('Y'));

        $totals = $this->calculator->calculateTotalsByScope($company, $year);
        $previous = $this->calculator->calculateTotalsByScope($company, $year - 1);

        $change = $previous['total'] > 0 && $totals['total'] > 0
            ? ($totals['total'] - $previous['total']) / $previous['total'] * 100
            : null;

        // 5 yıllık trend (kapsam bazında, ton)
        $trendYears = collect(range($year - 4, $year));
        $trendRows = EmissionSource::where('company_id', $company->id)
            ->whereBetween('year', [$year - 4, $year])
            ->selectRaw('year, scope, sum(total_emission) as total')
            ->groupBy('year', 'scope')
            ->get();

        $trend = [
            'labels' => $trendYears->values(),
            'scopes' => collect(['1', '2', '3'])->mapWithKeys(fn ($s) => [
                $s => $trendYears->map(fn ($y) => round((float) $trendRows->where('year', $y)->where('scope', $s)->sum('total') / 1000, 2))->values(),
            ]),
        ];

        $sources = EmissionSource::where('company_id', $company->id)->where('year', $year)->get();

        $categories = $sources->groupBy('category')
            ->map(fn ($g, $name) => ['label' => $name, 'value' => round($g->sum('total_emission') / 1000, 2), 'scope' => $g->first()->scope])
            ->sortByDesc('value')->take(8)->values();

        $intensity = $company->employee_count > 0 ? $totals['total'] / 1000 / $company->employee_count : null;

        $target = null;
        if ($company->base_year && $company->reduction_target_percent) {
            $base = $this->calculator->calculateTotalsByScope($company, $company->base_year)['total'];
            if ($base > 0 && $totals['total'] > 0) {
                $achieved = ($base - $totals['total']) / $base * 100;
                $goal = (float) $company->reduction_target_percent;
                $target = [
                    'base_year' => $company->base_year,
                    'target_year' => $company->target_year,
                    'base' => $base,
                    'goal' => $goal,
                    'achieved' => $achieved,
                    'progress' => max(0, min(100, $goal > 0 ? $achieved / $goal * 100 : 0)),
                ];
            }
        }

        $documentRequests = $sources->filter(function ($s) {
            $hasRequest = $s->document_notes && str_contains($s->document_notes, 'BELGE TALEBİ');
            $current = $s->supporting_documents ? count($s->supporting_documents) : 0;

            return $hasRequest && $current <= ($s->document_request_count ?? 0);
        })->count();

        $recentReports = $company->reports()->with('verification')->latest()->limit(5)->get();

        $checklist = [
            ['label' => 'Kurum profilini tamamlayın', 'done' => $company->profileCompletion() >= 75, 'url' => route('company.organization.edit')],
            ['label' => 'İlk emisyon kaynağını ekleyin', 'done' => $company->emissionSources()->exists(), 'url' => route('company.emissions.create')],
            ['label' => 'Azaltım hedefi belirleyin', 'done' => (bool) $company->reduction_target_percent, 'url' => route('company.organization.edit').'#hedefler'],
            ['label' => 'İlk raporunuzu oluşturun', 'done' => $company->reports()->exists(), 'url' => route('company.reports.create')],
            ['label' => 'Raporunuzu doğrulatın', 'done' => $company->reports()->whereNotNull('verified_at')->exists(), 'url' => route('company.reports.index')],
        ];

        $stats = [
            'total' => $totals['total'],
            'scope1' => $totals['scope1'],
            'scope2' => $totals['scope2'],
            'scope3' => $totals['scope3'],
            'change' => $change,
            'sources' => $sources->count(),
            'draft_sources' => $sources->where('status', 'draft')->count(),
            'reports' => $company->reports()->count(),
            'verified_reports' => $company->reports()->whereNotNull('verified_at')->count(),
            'intensity' => $intensity,
            'document_requests' => $documentRequests,
        ];

        return view('company.dashboard', compact(
            'company', 'year', 'years', 'stats', 'trend', 'categories', 'target', 'recentReports', 'checklist'
        ));
    }

    protected function verifierDashboard(User $user)
    {
        $assigned = Verification::where('verifier_id', $user->id);

        $stats = [
            'pending' => (clone $assigned)->where('status', 'pending')->count(),
            'approved' => (clone $assigned)->where('status', 'approved')->count(),
            'rejected' => (clone $assigned)->where('status', 'rejected')->count(),
            'this_month' => (clone $assigned)->whereIn('status', ['approved', 'rejected'])->where('updated_at', '>=', now()->startOfMonth())->count(),
        ];

        $pendingVerifications = Verification::where('verifier_id', $user->id)
            ->where('status', 'pending')
            ->with(['report.company'])
            ->oldest()
            ->limit(10)
            ->get();

        $highRisk = $pendingVerifications->filter(fn ($v) => ($v->report?->risk_score ?? 0) > 50)->count();

        $recentDecisions = Verification::where('verifier_id', $user->id)
            ->whereIn('status', ['approved', 'rejected'])
            ->with('report.company')
            ->latest('updated_at')
            ->limit(5)
            ->get();

        return view('verifier.dashboard', compact('stats', 'pendingVerifications', 'highRisk', 'recentDecisions'));
    }
}
