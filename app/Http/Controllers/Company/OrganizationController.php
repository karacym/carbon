<?php

namespace App\Http\Controllers\Company;

use App\Enums\OrganizationSize;
use App\Enums\OrganizationType;
use App\Http\Controllers\Controller;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    public function edit(Request $request)
    {
        return view('company.organization.edit', ['company' => $request->user()->company]);
    }

    public function update(Request $request)
    {
        $company = $request->user()->company;
        $year = (int) date('Y');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'organization_type' => ['required', Rule::enum(OrganizationType::class)],
            'size_segment' => ['nullable', Rule::enum(OrganizationSize::class)],
            'sector' => ['nullable', 'string', 'max:255'],
            'employee_count' => ['nullable', 'integer', 'min:1', 'max:10000000'],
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
            'base_year' => ['nullable', 'integer', 'min:2000', 'max:'.$year],
            'reduction_target_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'target_year' => ['nullable', 'integer', 'min:'.$year, 'max:2070', 'required_with:reduction_target_percent'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            if ($company->logo) {
                Storage::disk('public')->delete($company->logo);
            }
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $company->update($validated);

        Activity::log('company.updated', 'Kurum profili güncellendi', $company, [], $company->id);

        return redirect()->route('company.organization.edit')->with('success', 'Kurum bilgileri güncellendi.');
    }
}
