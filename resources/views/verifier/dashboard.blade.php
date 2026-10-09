<x-app-layout title="Doğrulayıcı Paneli">
    <x-page-header :title="'Merhaba, '.str(auth()->user()->name)->before(' ')" description="Size atanan doğrulama işleri ve son kararlarınız.">
        <x-slot:actions>
            <a href="{{ route('verifier.verifications.index') }}" class="btn btn-primary"><x-icon name="list-checks" class="size-4" /> Doğrulamalarım</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Bekleyen" :value="$stats['pending']" icon="hourglass" tone="amber" :href="route('verifier.verifications.index')">
            <x-slot:footer>@if ($highRisk)<span class="font-semibold text-rose-600">{{ $highRisk }} yüksek riskli</span>@else Yüksek riskli iş yok @endif</x-slot:footer>
        </x-stat>
        <x-stat label="Onaylanan" :value="$stats['approved']" icon="badge-check" tone="brand" :href="route('verifier.verifications.index', ['status' => 'approved'])" />
        <x-stat label="Reddedilen" :value="$stats['rejected']" icon="circle-x" tone="rose" :href="route('verifier.verifications.index', ['status' => 'rejected'])" />
        <x-stat label="Bu ay sonuçlanan" :value="$stats['this_month']" icon="calendar-check" tone="sky" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div><h2 class="card-title">İş kuyruğu</h2><p class="card-subtitle">En eski atamadan başlayarak</p></div>
                <a href="{{ route('verifier.verifications.index') }}" class="link text-sm">Tümü</a>
            </div>
            @if ($pendingVerifications->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($pendingVerifications as $verification)
                        @php $risk = $verification->report_risk_score ?? $verification->report?->risk_score; @endphp
                        <li>
                            <a href="{{ route('verifier.verifications.show', $verification) }}" class="flex items-center gap-4 px-5 py-4 hover:bg-slate-50">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-semibold text-slate-600">{{ $verification->report?->company?->initials() }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium text-slate-900">{{ $verification->report?->company?->name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $verification->report?->report_type_display }} {{ $verification->report?->year }} · <span class="font-mono">{{ $verification->report?->report_code }}</span></p>
                                </div>
                                <div class="hidden text-right sm:block">
                                    <p class="text-sm font-semibold tabular-nums">{{ tco2($verification->report?->total_emission ?? 0) }} t</p>
                                    <p class="text-xs text-slate-500">{{ $verification->created_at->diffForHumans() }} atandı</p>
                                </div>
                                @if ($risk !== null)
                                    <span class="badge {{ $risk <= 20 ? 'badge-green' : ($risk <= 50 ? 'badge-amber' : 'badge-red') }}">Risk {{ $risk }}</span>
                                @endif
                                <x-icon name="chevron-right" class="size-4 text-slate-400" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icon="party-popper" title="Bekleyen işiniz yok" description="Yeni bir rapor atandığında burada görünecek." />
            @endif
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Son kararlar</h2></div>
            @if ($recentDecisions->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentDecisions as $verification)
                        <li>
                            <a href="{{ route('verifier.verifications.show', $verification) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-50">
                                <span @class(['flex size-8 items-center justify-center rounded-full', 'bg-emerald-50 text-emerald-600' => $verification->status === 'approved', 'bg-rose-50 text-rose-600' => $verification->status === 'rejected'])>
                                    <x-icon :name="$verification->status === 'approved' ? 'check' : 'x'" class="size-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ $verification->report?->company?->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $verification->updated_at->format('d.m.Y') }}</p>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icon="history" title="Henüz karar yok" />
            @endif
        </div>
    </div>
</x-app-layout>
