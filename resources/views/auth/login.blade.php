<x-guest-layout title="Giriş Yap" heading="Tekrar hoş geldiniz" subheading="Hesabınıza giriş yaparak karbon yönetimine devam edin.">
    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="E-posta" required autofocus autocomplete="username" placeholder="ad@kurum.com.tr" />

        <div x-data="{ show: false }">
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="text-sm font-medium text-slate-700">Şifre</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">Şifremi unuttum</a>
                @endif
            </div>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password" class="input pr-10 @error('password') input-error @enderror">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600" aria-label="Şifreyi göster">
                    <span x-show="!show"><x-icon name="eye" class="size-4" /></span>
                    <span x-show="show" x-cloak><x-icon name="eye-off" class="size-4" /></span>
                </button>
            </div>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="checkbox"> Beni hatırla
        </label>

        <button type="submit" class="btn btn-primary btn-lg w-full">Giriş Yap</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-600">
        Hesabınız yok mu?
        <a href="{{ route('register') }}" class="link">Ücretsiz kurum hesabı oluşturun</a>
    </p>
</x-guest-layout>
