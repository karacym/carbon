@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="tr" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · '.$siteName : $siteName.' · '.$siteTagline }}</title>
    <meta name="description" content="{{ $description ?? 'Kurumlar, KOBİ\'ler ve kamu kurumları için karbon ayak izi hesaplama, doğrulama ve raporlama platformu.' }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-slate-900">
    <header x-data="{ open: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 8"
            :class="scrolled ? 'bg-white/90 shadow-xs ring-1 ring-slate-200/70 backdrop-blur' : 'bg-transparent'"
            class="fixed inset-x-0 top-0 z-50 transition">
        <nav class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <x-logo-mark class="size-8" />
                <span class="text-lg font-semibold tracking-tight">{{ $siteName }}</span>
            </a>

            <div class="hidden items-center gap-8 text-sm font-medium text-slate-600 lg:flex">
                <a href="{{ route('home') }}#ozellikler" class="hover:text-slate-900">Özellikler</a>
                <a href="{{ route('home') }}#cozumler" class="hover:text-slate-900">Çözümler</a>
                <a href="{{ route('home') }}#nasil-calisir" class="hover:text-slate-900">Nasıl Çalışır</a>
                <a href="{{ route('home') }}#paketler" class="hover:text-slate-900">Paketler</a>
                <a href="{{ route('public.verify') }}" class="hover:text-slate-900">Rapor Doğrula</a>
            </div>

            <div class="hidden items-center gap-2 lg:flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-dark">Panele Git <x-icon name="arrow-right" class="size-4" /></a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost">Giriş Yap</a>
                    <a href="{{ route('home') }}#demo" class="btn btn-primary">Demo Talep Et</a>
                @endauth
            </div>

            <button type="button" class="btn-icon lg:hidden" @click="open = !open" aria-label="Menü">
                <span x-show="!open"><x-icon name="menu" class="size-5" /></span>
                <span x-show="open" x-cloak><x-icon name="x" class="size-5" /></span>
            </button>
        </nav>

        <div x-show="open" x-cloak x-collapse class="border-t border-slate-200 bg-white lg:hidden">
            <div class="space-y-1 px-6 py-4 text-sm font-medium">
                <a href="{{ route('home') }}#ozellikler" class="block rounded-lg px-3 py-2 hover:bg-slate-50" @click="open=false">Özellikler</a>
                <a href="{{ route('home') }}#cozumler" class="block rounded-lg px-3 py-2 hover:bg-slate-50" @click="open=false">Çözümler</a>
                <a href="{{ route('home') }}#paketler" class="block rounded-lg px-3 py-2 hover:bg-slate-50" @click="open=false">Paketler</a>
                <a href="{{ route('public.verify') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-50">Rapor Doğrula</a>
                <div class="flex gap-2 pt-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-dark flex-1">Panele Git</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-secondary flex-1">Giriş Yap</a>
                        <a href="{{ route('register') }}" class="btn btn-primary flex-1">Ücretsiz Başla</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-slate-50">
        <div class="mx-auto grid max-w-7xl gap-10 px-6 py-14 lg:grid-cols-5 lg:px-8">
            <div class="lg:col-span-2">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <x-logo-mark class="size-8" />
                    <span class="text-lg font-semibold tracking-tight">{{ $siteName }}</span>
                </a>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-600">
                    Kurumların sera gazı envanterini GHG Protocol ve ISO 14064 standartlarına uygun şekilde hesaplayan, bağımsız doğrulamadan geçiren ve QR kodlu raporlarla belgeleyen platform.
                </p>
            </div>
            <div>
                <h3 class="text-sm font-semibold">Platform</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-slate-600">
                    <li><a href="{{ route('home') }}#ozellikler" class="hover:text-slate-900">Özellikler</a></li>
                    <li><a href="{{ route('home') }}#paketler" class="hover:text-slate-900">Paketler</a></li>
                    <li><a href="{{ route('public.verify') }}" class="hover:text-slate-900">Rapor Doğrulama</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-sm font-semibold">Çözümler</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-slate-600">
                    <li><a href="{{ route('home') }}#cozumler" class="hover:text-slate-900">KOBİ'ler</a></li>
                    <li><a href="{{ route('home') }}#cozumler" class="hover:text-slate-900">Kurumsal Şirketler</a></li>
                    <li><a href="{{ route('home') }}#cozumler" class="hover:text-slate-900">Kamu ve Belediyeler</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-sm font-semibold">İletişim</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-slate-600">
                    <li class="flex items-center gap-2"><x-icon name="mail" class="size-4 text-slate-400" /><a href="mailto:{{ $siteContact['email'] }}" class="hover:text-slate-900">{{ $siteContact['email'] }}</a></li>
                    @if ($siteContact['phone'] && ! str_contains($siteContact['phone'], 'XXX'))
                        <li class="flex items-center gap-2"><x-icon name="phone" class="size-4 text-slate-400" />{{ $siteContact['phone'] }}</li>
                    @endif
                    @if ($siteContact['address'])
                        <li class="flex items-center gap-2"><x-icon name="map-pin" class="size-4 text-slate-400" />{{ $siteContact['address'] }}</li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="border-t border-slate-200">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-6 py-6 text-xs text-slate-500 sm:flex-row sm:justify-between lg:px-8">
                <p>© {{ date('Y') }} {{ $siteName }}. Tüm hakları saklıdır.</p>
                <p>Verileriniz KVKK kapsamında korunur.</p>
            </div>
        </div>
    </footer>

    <x-flash />
</body>
</html>
