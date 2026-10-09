<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationSize;
use App\Enums\OrganizationType;
use App\Models\Lead;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function store(Request $request)
    {
        // Honeypot: botlar gizli alanı doldurur
        if ($request->filled('website')) {
            return redirect()->to(route('home').'#demo')->with('lead_submitted', true);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:32'],
            'organization' => ['required', 'string', 'max:191'],
            'organization_type' => ['required', Rule::enum(OrganizationType::class)],
            'size_segment' => ['nullable', Rule::enum(OrganizationSize::class)],
            'interest' => ['required', Rule::in(array_keys(Lead::INTERESTS))],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'Devam etmek için KVKK onayı gereklidir.',
        ]);

        unset($validated['consent']);

        $lead = Lead::create($validated + ['ip_address' => $request->ip()]);

        Activity::log('lead.created', "Yeni satış talebi: {$lead->organization}", $lead);

        return redirect()->to(route('home').'#demo')->with('lead_submitted', true);
    }
}
