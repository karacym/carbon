@props(['title' => null, 'heading' => null, 'subheading' => null, 'wide' => false])
<!DOCTYPE html>
<html lang="tr" class="h-full bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $siteName }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-white">
    <div class="flex min-h-full">
        <div class="flex flex-1 flex-col px-6 py-8 sm:px-10 lg:flex-none lg:px-16 xl:px-24">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <x-logo-mark class="size-9" />
                <span class="text-lg font-semibold tracking-tight text-slate-900">{{ $siteName }}</span>
            </a>

            <div class="mx-auto flex w-full {{ $wide ? 'max-w-xl' : 'max-w-sm' }} flex-1 flex-col justify-center py-10 lg:w-[26rem] {{ $wide ? 'lg:w-[34rem]' : '' }}">
                @if ($heading)
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $heading }}</h1>
                @endif
                @if ($subheading)
                    <p class="mt-2 text-sm text-slate-500">{{ $subheading }}</p>
                @endif

                <div class="mt-8">
                    {{ $slot }}
                </div>
            </div>

            <p class="text-xs text-slate-400">© {{ date('Y') }} {{ $siteName }}. Tüm hakları saklıdır.</p>
        </div>

        <div class="relative hidden flex-1 overflow-hidden bg-slate-950 lg:block">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(16,185,129,0.35),transparent_55%),radial-gradient(ellipse_at_bottom_left,rgba(14,165,233,0.25),transparent_50%)]"></div>
            <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.04)_1px,transparent_1px)] bg-[size:48px_48px]"></div>

            <div class="relative flex h-full flex-col justify-between p-12 xl:p-16">
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-brand-200 ring-1 ring-white/15">
                    <x-icon name="shield-check" class="size-3.5" /> GHG Protocol · ISO 14064 uyumlu
                </span>

                <div class="max-w-lg">
                    <h2 class="text-3xl leading-tight font-semibold tracking-tight text-white xl:text-4xl">
                        Karbon ayak izinizi ölçün, doğrulayın ve güvenle raporlayın.
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-slate-300">
                        KOBİ'lerden büyük şirketlere, belediyelerden kamu kurumlarına kadar her ölçekte kurum için uçtan uca emisyon yönetimi.
                    </p>

                    <div class="mt-10 grid grid-cols-3 gap-4">
                        @foreach ([['Kapsam 1-2-3', 'tam envanter'], ['Bağımsız', 'doğrulama'], ['QR kodlu', 'resmî rapor']] as [$a, $b])
                            <div class="rounded-xl bg-white/5 p-4 ring-1 ring-white/10">
                                <p class="text-sm font-semibold text-white">{{ $a }}</p>
                                <p class="text-xs text-slate-400">{{ $b }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <p class="text-sm text-slate-400">Verileriniz Türkiye'de, KVKK'ya uygun şekilde saklanır.</p>
            </div>
        </div>
    </div>
    <x-flash />
</body>
</html>
