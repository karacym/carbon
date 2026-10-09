<x-guest-layout title="Şifremi Unuttum" heading="Şifrenizi mi unuttunuz?" subheading="E-posta adresinizi girin, size şifre sıfırlama bağlantısı gönderelim.">
    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="E-posta" required autofocus />
        <button type="submit" class="btn btn-primary btn-lg w-full">Sıfırlama Bağlantısı Gönder</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-600">
        <a href="{{ route('login') }}" class="link inline-flex items-center gap-1"><x-icon name="arrow-left" class="size-4" /> Girişe dön</a>
    </p>
</x-guest-layout>
