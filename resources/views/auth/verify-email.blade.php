<x-guest-layout title="E-posta Doğrulama" heading="E-posta adresinizi doğrulayın" subheading="Kaydınız için teşekkürler! Size gönderdiğimiz bağlantıya tıklayarak e-posta adresinizi doğrulayın.">
    @if (session('status') == 'verification-link-sent')
        <div class="mb-6 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200">
            Yeni bir doğrulama bağlantısı e-posta adresinize gönderildi.
        </div>
    @endif

    <div class="rounded-xl bg-slate-50 p-5 ring-1 ring-slate-200">
        <div class="flex items-center gap-3">
            <span class="flex size-10 items-center justify-center rounded-lg bg-white text-brand-600 ring-1 ring-slate-200"><x-icon name="mail-check" class="size-5" /></span>
            <div>
                <p class="text-sm font-semibold text-slate-900">{{ auth()->user()->email }}</p>
                <p class="text-xs text-slate-500">Gelen kutunuzu ve istenmeyen klasörünü kontrol edin.</p>
            </div>
        </div>
    </div>

    <div class="mt-6 flex flex-col gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary btn-lg w-full">Doğrulama E-postasını Tekrar Gönder</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost w-full">Çıkış Yap</button>
        </form>
    </div>
</x-guest-layout>
