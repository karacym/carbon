<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Support\Activity;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    public function index(Request $request)
    {
        $company = $request->user()->company;
        $facilities = $company->facilities()
            ->withCount('emissionSources')
            ->withSum('emissionSources as total_kg', 'total_emission')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('company.facilities.index', compact('company', 'facilities'));
    }

    public function store(Request $request)
    {
        $facility = $request->user()->company->facilities()->create($this->validated($request));

        Activity::log('facility.created', "Tesis eklendi: {$facility->name}", $facility);

        return back()->with('success', "{$facility->name} eklendi.");
    }

    public function update(Request $request, Facility $facility)
    {
        $this->authorizeFacility($request, $facility);

        $facility->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);

        Activity::log('facility.updated', "Tesis güncellendi: {$facility->name}", $facility);

        return back()->with('success', "{$facility->name} güncellendi.");
    }

    public function destroy(Request $request, Facility $facility)
    {
        $this->authorizeFacility($request, $facility);

        if ($facility->emissionSources()->exists()) {
            return back()->with('error', 'Bu tesise bağlı emisyon kaynakları var. Silmek yerine pasif hale getirebilirsiniz.');
        }

        $facility->delete();

        Activity::log('facility.deleted', "Tesis silindi: {$facility->name}", null, [], $facility->company_id);

        return back()->with('success', 'Tesis silindi.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'legal_entity' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
        ]);
    }

    private function authorizeFacility(Request $request, Facility $facility): void
    {
        abort_unless((int) $facility->company_id === (int) $request->user()->company_id, 403);
    }
}
