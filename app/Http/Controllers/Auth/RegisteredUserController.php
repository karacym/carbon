<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OrganizationSize;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Plan;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'organization_type' => ['required', Rule::enum(OrganizationType::class)],
            'size_segment' => ['required', Rule::enum(OrganizationSize::class)],
            'sector' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:191', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Devam etmek için kullanım koşullarını ve KVKK metnini kabul etmelisiniz.',
        ]);

        $type = OrganizationType::from($validated['organization_type']);

        $user = DB::transaction(function () use ($validated, $type) {
            $company = Company::create([
                'name' => $validated['company_name'],
                'organization_type' => $type,
                'size_segment' => $validated['size_segment'],
                'sector' => $validated['sector'] ?? null,
                'city' => $validated['city'] ?? null,
                'country' => 'Türkiye',
                'contact_email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'plan' => $type->isPublicSector() ? Plan::PublicSector : Plan::Starter,
                'status' => OrganizationStatus::Trial,
                'subscription_ends_at' => now()->addDays(14),
            ]);

            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'job_title' => $validated['job_title'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => 'company',
                'company_id' => $company->id,
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        Activity::log('company.registered', "Yeni kurum kaydı: {$validated['company_name']}", $user->company);

        return redirect(route('dashboard', absolute: false));
    }
}
