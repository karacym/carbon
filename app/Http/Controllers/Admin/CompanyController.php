<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrganizationSize;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Plan;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::withCount(['users', 'reports', 'emissionSources'])
            ->withSum('reports', 'total_emission')
            ->search($request->q)
            ->when($request->filled('type'), fn ($q) => $q->where('organization_type', $request->type))
            ->when($request->filled('size'), fn ($q) => $q->where('size_segment', $request->size))
            ->when($request->filled('plan'), fn ($q) => $q->where('plan', $request->plan))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.companies.index', compact('companies'));
    }

    public function create()
    {
        return view('admin.companies.create', ['company' => new Company([
            'organization_type' => OrganizationType::Corporate,
            'plan' => Plan::Starter,
            'status' => OrganizationStatus::Active,
            'country' => 'Türkiye',
        ])]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $company = Company::create($validated);

        Activity::log('company.created', "Kurum oluşturuldu: {$company->name}", $company, [], $company->id);

        return redirect()->route('admin.companies.show', $company)->with('success', 'Kurum oluşturuldu.');
    }

    public function show(Company $company)
    {
        $company->loadCount(['users', 'reports', 'emissionSources']);

        $users = $company->users()->orderBy('name')->get();
        $reports = $company->reports()->with('verification.verifier')->latest()->limit(10)->get();
        $emissionsByYear = $company->emissionSources()
            ->selectRaw('year, scope, sum(total_emission) as total')
            ->groupBy('year', 'scope')
            ->orderByDesc('year')
            ->get()
            ->groupBy('year')
            ->take(5);
        $activities = ActivityLog::with('user')->where('company_id', $company->id)->latest('created_at')->limit(10)->get();

        return view('admin.companies.show', compact('company', 'users', 'reports', 'emissionsByYear', 'activities'));
    }

    public function edit(Company $company)
    {
        return view('admin.companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company)
    {
        $validated = $this->validated($request);

        if ($request->hasFile('logo')) {
            if ($company->logo) {
                Storage::disk('public')->delete($company->logo);
            }
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $previousStatus = $company->status;
        $company->update($validated);

        Activity::log('company.updated', "Kurum güncellendi: {$company->name}", $company, [], $company->id);
        if ($previousStatus !== $company->status) {
            Activity::log('company.status_changed', "Kurum durumu değişti: {$company->name} → {$company->status->label()}", $company, [], $company->id);
        }

        return redirect()->route('admin.companies.show', $company)->with('success', 'Kurum güncellendi.');
    }

    public function destroy(Company $company)
    {
        if ($company->reports()->exists()) {
            return back()->with('error', 'Raporu bulunan kurumlar silinemez. Bunun yerine hesabı askıya alabilirsiniz.');
        }

        if ($company->logo) {
            Storage::disk('public')->delete($company->logo);
        }

        Activity::log('company.deleted', "Kurum silindi: {$company->name}");
        $company->delete();

        return redirect()->route('admin.companies.index')->with('success', 'Kurum silindi.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'organization_type' => ['required', Rule::enum(OrganizationType::class)],
            'size_segment' => ['nullable', Rule::enum(OrganizationSize::class)],
            'sector' => ['nullable', 'string', 'max:255'],
            'employee_count' => ['nullable', 'integer', 'min:1'],
            'nace_code' => ['nullable', 'string', 'max:16', 'regex:/^[A-Z]?\d{2}(\.\d{1,2}){0,2}$/'],
            'annual_revenue' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            'tax_number' => ['nullable', 'string', 'max:32'],
            'tax_office' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:32'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'plan' => ['required', Rule::enum(Plan::class)],
            'status' => ['required', Rule::enum(OrganizationStatus::class)],
            'subscription_ends_at' => ['nullable', 'date'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);
    }
}
