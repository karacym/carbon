<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('company')
            ->search($request->q)
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->when($request->filled('company'), fn ($q) => $q->where('company_id', $request->integer('company')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $roleCounts = User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('admin.users.index', compact('users', 'roleCounts'));
    }

    public function create(Request $request)
    {
        $user = new User([
            'role' => $request->filled('company_id') ? 'company' : null,
            'company_id' => $request->integer('company_id') ?: null,
            'is_active' => true,
        ]);

        return view('admin.users.create', [
            'user' => $user,
            'companies' => Company::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $user = User::create($validated);
        $user->forceFill(['email_verified_at' => now()])->save();

        Activity::log('user.created', "Kullanıcı oluşturuldu: {$user->name} ({$user->roleLabel()})", $user, [], $user->company_id);

        return redirect()->route('admin.users.show', $user)->with('success', 'Kullanıcı oluşturuldu.');
    }

    public function show(User $user)
    {
        $user->load('company');

        $activities = ActivityLog::with('company')->where('user_id', $user->id)->latest('created_at')->limit(15)->get();
        $verifications = $user->isVerifier()
            ? $user->verifications()->with('report.company')->latest()->limit(10)->get()
            : collect();

        return view('admin.users.show', compact('user', 'activities', 'verifications'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'user' => $user,
            'companies' => Company::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $this->validated($request, $user);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($user->is($request->user())) {
            $validated['is_active'] = true;
            $validated['role'] = $user->role;
        }

        $user->update($validated);

        Activity::log('user.updated', "Kullanıcı güncellendi: {$user->name}", $user, [], $user->company_id);

        return redirect()->route('admin.users.show', $user)->with('success', 'Kullanıcı güncellendi.');
    }

    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'Kendi hesabınızı silemezsiniz.');
        }

        Activity::log('user.deleted', "Kullanıcı silindi: {$user->name} ({$user->email})", null, [], $user->company_id);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Kullanıcı silindi.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:191', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:32'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'company_id' => ['nullable', 'required_if:role,company', 'exists:companies,id'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['role'] !== 'company') {
            $validated['company_id'] = null;
        }

        return $validated;
    }
}
