<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $company = $request->user()->company;
        $members = $company->users()->orderByDesc('is_active')->orderBy('name')->get();

        return view('company.team.index', compact('company', 'members'));
    }

    public function store(Request $request)
    {
        $company = $request->user()->company;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:191', 'unique:users,email'],
            'job_title' => ['nullable', 'string', 'max:255'],
        ]);

        $member = User::create($validated + [
            'password' => Hash::make(Str::password(24)),
            'role' => 'company',
            'company_id' => $company->id,
        ]);
        $member->forceFill(['email_verified_at' => now()])->save();

        try {
            Password::broker()->sendResetLink(['email' => $member->email]);
            $message = "{$member->name} ekibe eklendi. Şifre belirleme bağlantısı {$member->email} adresine gönderildi.";
        } catch (Throwable $e) {
            report($e);
            $message = "{$member->name} ekibe eklendi. E-posta gönderilemedi; kullanıcı giriş ekranındaki \"Şifremi unuttum\" ile şifre belirleyebilir.";
        }

        Activity::log('user.invited', "Ekibe yeni üye eklendi: {$member->name}", $member);

        return redirect()->route('company.team.index')->with('success', $message);
    }

    public function toggle(Request $request, User $user)
    {
        abort_unless((int) $user->company_id === (int) $request->user()->company_id, 403);

        if ($user->is($request->user())) {
            return back()->with('error', 'Kendi hesabınızı devre dışı bırakamazsınız.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        Activity::log('user.status_changed', ($user->is_active ? 'Kullanıcı etkinleştirildi: ' : 'Kullanıcı devre dışı bırakıldı: ').$user->name, $user);

        return back()->with('success', $user->is_active ? 'Kullanıcı etkinleştirildi.' : 'Kullanıcı devre dışı bırakıldı.');
    }
}
