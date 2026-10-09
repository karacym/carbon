@php $isSelf = $user->exists && $user->is(auth()->user()); @endphp
<div class="grid gap-6 lg:grid-cols-3" x-data="{ role: '{{ old('role', $user->role ?? 'company') }}' }">
    <div class="space-y-6 lg:col-span-2">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Kişisel bilgiler</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <x-form.input name="name" label="Ad Soyad" :value="$user->name" required />
                <x-form.input name="email" type="email" label="E-posta" :value="$user->email" required />
                <x-form.input name="phone" type="tel" label="Telefon" :value="$user->phone" />
                <x-form.input name="job_title" label="Unvan" :value="$user->job_title" />
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Şifre</h2>
                    @if ($user->exists)<p class="card-subtitle">Değiştirmek istemiyorsanız boş bırakın.</p>@endif
                </div>
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <x-form.input name="password" type="password" label="Şifre" autocomplete="new-password" :required="! $user->exists" />
                <x-form.input name="password_confirmation" type="password" label="Şifre (tekrar)" autocomplete="new-password" :required="! $user->exists" />
            </div>
        </section>
    </div>

    <aside class="space-y-6">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Yetki</h2></div>
            <div class="card-body space-y-4">
                <div>
                    <label class="label" for="role">Rol <span class="text-rose-500">*</span></label>
                    <select id="role" name="role" x-model="role" class="select" @disabled($isSelf)>
                        @foreach (\App\Models\User::ROLES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @if ($isSelf)<input type="hidden" name="role" value="{{ $user->role }}"><p class="help">Kendi rolünüzü değiştiremezsiniz.</p>@endif
                    @error('role') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div x-show="role === 'company'" x-cloak>
                    <x-form.select name="company_id" label="Kurum" :options="$companies" :value="$user->company_id" placeholder="Kurum seçin" />
                </div>
                <label class="flex items-start gap-3">
                    <input type="hidden" name="is_active" value="{{ $isSelf ? 1 : 0 }}">
                    <input type="checkbox" name="is_active" value="1" class="checkbox mt-0.5" @checked(old('is_active', $user->is_active ?? true)) @disabled($isSelf)>
                    <span><span class="text-sm font-medium text-slate-800">Hesap aktif</span><span class="block text-xs text-slate-500">Pasif kullanıcılar oturum açamaz.</span></span>
                </label>
            </div>
        </section>

        <button type="submit" class="btn btn-primary btn-lg w-full"><x-icon name="check" class="size-4" /> Kaydet</button>
    </aside>
</div>
