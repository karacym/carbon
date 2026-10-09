<x-app-layout title="Hesabım">
    <x-page-header title="Hesabım" description="Kişisel bilgilerinizi ve giriş güvenliğinizi yönetin." />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 text-center lg:row-span-2 lg:self-start">
            <span class="avatar mx-auto size-20 text-2xl">{{ $user->initials() }}</span>
            <h2 class="mt-4 text-lg font-semibold">{{ $user->name }}</h2>
            <p class="text-sm text-slate-500">{{ $user->job_title ?: $user->roleLabel() }}</p>
            <dl class="mt-6 divide-y divide-slate-100 text-left">
                <div class="dl-row"><dt>Rol</dt><dd><span class="badge badge-slate">{{ $user->roleLabel() }}</span></dd></div>
                @if ($user->company)
                    <div class="dl-row"><dt>Kurum</dt><dd>{{ $user->company->name }}</dd></div>
                @endif
                <div class="dl-row"><dt>Üyelik</dt><dd>{{ $user->created_at->format('d.m.Y') }}</dd></div>
                <div class="dl-row"><dt>Son giriş</dt><dd>{{ $user->last_login_at?->diffForHumans() ?? '—' }}</dd></div>
            </dl>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="card lg:col-span-2">
            @csrf
            @method('PATCH')
            <div class="card-header">
                <div>
                    <h2 class="card-title">Kişisel bilgiler</h2>
                    <p class="card-subtitle">E-posta adresinizi değiştirirseniz yeniden doğrulamanız gerekir.</p>
                </div>
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <x-form.input name="name" label="Ad Soyad" :value="$user->name" required />
                <x-form.input name="job_title" label="Unvan" :value="$user->job_title" />
                <x-form.input name="email" type="email" label="E-posta" :value="$user->email" required />
                <x-form.input name="phone" type="tel" label="Telefon" :value="$user->phone" />
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Kaydet</button>
            </div>
        </form>

        <form method="POST" action="{{ route('password.update') }}" class="card lg:col-span-2">
            @csrf
            @method('PUT')
            <div class="card-header">
                <div>
                    <h2 class="card-title">Şifre</h2>
                    <p class="card-subtitle">Hesabınızı korumak için güçlü ve benzersiz bir şifre kullanın.</p>
                </div>
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-3">
                @foreach (['current_password' => 'Mevcut şifre', 'password' => 'Yeni şifre', 'password_confirmation' => 'Yeni şifre (tekrar)'] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="label">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="password" class="input @error($field, 'updatePassword') input-error @enderror" autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}">
                        @error($field, 'updatePassword') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-dark">Şifreyi Güncelle</button>
            </div>
        </form>
    </div>
</x-app-layout>
