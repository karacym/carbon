@props(['title' => null])
@php
    $user = auth()->user();
    $navigation = \App\Support\Navigation::for($user);
    $homeRoute = match ($user->role) {
        'admin' => 'admin.dashboard',
        'verifier' => 'verifier.dashboard',
        default => 'company.dashboard',
    };
    $areaLabel = match ($user->role) {
        'admin' => 'Yönetim Paneli',
        'verifier' => 'Doğrulayıcı Paneli',
        default => $user->company?->name ?? 'Kurum Paneli',
    };
@endphp
<!DOCTYPE html>
<html lang="tr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $siteName }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="h-full" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
    {{-- Mobile sidebar --}}
    <div x-show="sidebar" x-cloak class="relative z-50 lg:hidden" role="dialog" aria-modal="true">
        <div x-show="sidebar" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="sidebar = false"></div>
        <div x-show="sidebar"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
             class="fixed inset-y-0 left-0 flex w-72">
            @include('layouts.partials.sidebar')
        </div>
    </div>

    {{-- Desktop sidebar --}}
    <div class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-64 lg:flex-col">
        @include('layouts.partials.sidebar')
    </div>

    <div class="lg:pl-64">
        {{-- Topbar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/85 px-4 backdrop-blur sm:px-6 lg:px-8">
            <button type="button" class="btn-icon -ml-1 lg:hidden" @click="sidebar = true" aria-label="Menüyü aç">
                <x-icon name="menu" class="size-5" />
            </button>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-slate-500">{{ $areaLabel }}</p>
            </div>

            <a href="{{ route('public.verify') }}" target="_blank" class="btn btn-ghost btn-sm hidden sm:inline-flex">
                <x-icon name="scan-line" class="size-4" />
                Rapor Doğrula
            </a>

            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="flex items-center gap-2.5 rounded-full p-1 pr-2 transition hover:bg-slate-100">
                    <span class="avatar size-8 text-xs">{{ $user->initials() }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block text-sm leading-tight font-semibold text-slate-900">{{ $user->name }}</span>
                        <span class="block text-xs leading-tight text-slate-500">{{ $user->roleLabel() }}</span>
                    </span>
                    <x-icon name="chevron-down" class="hidden size-4 text-slate-400 sm:block" />
                </button>
                <div x-show="open" x-cloak x-transition.origin.top.right
                     class="absolute right-0 mt-2 w-60 origin-top-right rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-slate-200">
                    <div class="border-b border-slate-100 px-3 py-2.5">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                    </div>
                    <div class="py-1">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            <x-icon name="user-round" class="size-4 text-slate-400" /> Hesabım
                        </a>
                        @if ($user->role === 'company')
                            <a href="{{ route('company.organization.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="building-2" class="size-4 text-slate-400" /> Kurum Profili
                            </a>
                        @endif
                        @if ($user->role === 'admin')
                            <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="settings" class="size-4 text-slate-400" /> Ayarlar
                            </a>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 pt-1">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50">
                            <x-icon name="log-out" class="size-4" /> Çıkış Yap
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="mx-auto max-w-7xl">
                @isset($header)
                    <div class="mb-6">{{ $header }}</div>
                @endisset

                {{ $slot }}
            </div>
        </main>
    </div>

    <x-flash />
    @stack('scripts')
</body>
</html>
