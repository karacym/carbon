<x-app-layout title="Yönetim Paneli">
    <x-page-header :title="'Merhaba, '.str(auth()->user()->name)->before(' ')" description="Platformun genel durumu, bekleyen işler ve son hareketler.">
        <x-slot:actions>
            <a href="{{ route('admin.companies.create') }}" class="btn btn-secondary"><x-icon name="building-2" class="size-4" /> Kurum Ekle</a>
            <a href="{{ route('admin.reports.index', ['status' => 'unassigned']) }}" class="btn btn-primary"><x-icon name="user-check" class="size-4" /> Doğrulayıcı Ata</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Kurumlar" :value="num_tr($stats['companies'], 0)" icon="building-2" tone="brand" :href="route('admin.companies.index')">
            <x-slot:footer>Son 30 günde <span class="font-semibold text-slate-700">+{{ $stats['companies_new'] }}</span> yeni kurum</x-slot:footer>
        </x-stat>
        <x-stat label="Kullanıcılar" :value="num_tr($stats['users'], 0)" icon="users" tone="sky" :href="route('admin.users.index')">
            <x-slot:footer><span class="font-semibold text-slate-700">{{ $stats['active_users'] }}</span> kullanıcı son 30 günde aktif</x-slot:footer>
        </x-stat>
        <x-stat label="Raporlar" :value="num_tr($stats['reports'], 0)" icon="file-text" tone="violet" :href="route('admin.reports.index')">
            <x-slot:footer><span class="font-semibold text-slate-700">{{ $stats['verified_reports'] }}</span> doğrulanmış · %{{ percent_of($stats['verified_reports'], $stats['reports']) }}</x-slot:footer>
        </x-stat>
        <x-stat label="Raporlanan emisyon" :value="tco2($stats['total_emissions'], 0)" unit="tCO₂e" icon="cloud" tone="orange">
            <x-slot:footer>Tüm kurumların rapor toplamı</x-slot:footer>
        </x-stat>
    </div>

    @if ($stats['unassigned_reports'] || $stats['pending_verifications'] || $stats['new_leads'])
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ([
                [$stats['unassigned_reports'], 'Atama bekleyen rapor', route('admin.reports.index', ['status' => 'unassigned']), 'user-round-search', 'bg-amber-50 text-amber-700 ring-amber-200'],
                [$stats['pending_verifications'], 'İncelemedeki doğrulama', route('admin.reports.index', ['status' => 'in_review']), 'hourglass', 'bg-sky-50 text-sky-700 ring-sky-200'],
                [$stats['new_leads'], 'Yanıt bekleyen satış talebi', route('admin.leads.index', ['status' => 'new']), 'inbox', 'bg-brand-50 text-brand-700 ring-brand-200'],
            ] as [$count, $label, $href, $icon, $tone])
                <a href="{{ $href }}" class="flex items-center gap-4 rounded-xl p-4 ring-1 transition hover:shadow-sm {{ $tone }}">
                    <x-icon :name="$icon" class="size-6" />
                    <div class="flex-1"><p class="text-2xl font-semibold">{{ $count }}</p><p class="text-sm">{{ $label }}</p></div>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            @endforeach
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div><h2 class="card-title">Rapor hareketleri</h2><p class="card-subtitle">Son 12 ay</p></div>
            </div>
            <div class="card-body">
                <div class="h-72" x-data="chart({
                    type: 'bar',
                    unit: 'rapor',
                    legend: true,
                    integer: true,
                    labels: @js($reportChart['labels']),
                    datasets: [
                        { label: 'Oluşturulan', data: @js($reportChart['created']), backgroundColor: '#cbd5e1', borderRadius: 4, maxBarThickness: 28 },
                        { label: 'Doğrulanan', data: @js($reportChart['verified']), backgroundColor: '#10b981', borderRadius: 4, maxBarThickness: 28 },
                    ]
                })"><canvas x-ref="canvas"></canvas></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Müşteri dağılımı</h2><p class="card-subtitle">Kurum tipine göre</p></div></div>
            <div class="card-body">
                @if ($orgTypes->isNotEmpty())
                    <div class="h-56" x-data="chart({
                        type: 'doughnut',
                        unit: 'kurum',
                        labels: @js($orgTypes->pluck('label')),
                        datasets: [{ data: @js($orgTypes->pluck('value')), backgroundColor: ['#10b981', '#38bdf8', '#a78bfa', '#fb923c', '#f472b6', '#94a3b8'], borderWidth: 0 }]
                    })"><canvas x-ref="canvas"></canvas></div>
                    <ul class="mt-4 space-y-1.5 text-sm">
                        @foreach ($orgTypes as $i => $t)
                            <li class="flex items-center justify-between">
                                <span class="flex items-center gap-2 text-slate-600"><span class="scope-dot" style="background: {{ ['#10b981', '#38bdf8', '#a78bfa', '#fb923c', '#f472b6', '#94a3b8'][$i % 6] }}"></span>{{ $t['label'] }}</span>
                                <span class="font-semibold">{{ $t['value'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty-state icon="pie-chart" title="Henüz kurum yok" />
                @endif
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <h2 class="card-title">Son raporlar</h2>
                <a href="{{ route('admin.reports.index') }}" class="link text-sm">Tümü</a>
            </div>
            @if ($recentReports->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Kurum</th><th>Dönem</th><th class="text-right">Toplam</th><th>Durum</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($recentReports as $report)
                                <tr>
                                    <td><p class="font-medium text-slate-900">{{ $report->company?->name }}</p><p class="font-mono text-xs text-slate-500">{{ $report->report_code }}</p></td>
                                    <td>{{ $report->report_type_display }} · {{ $report->year }}</td>
                                    <td class="text-right font-semibold whitespace-nowrap tabular-nums">{{ tco2($report->total_emission) }} t</td>
                                    <td><span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span></td>
                                    <td class="text-right"><a href="{{ route('admin.reports.show', $report) }}" class="btn-icon"><x-icon name="chevron-right" class="size-4" /></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state icon="file-text" title="Henüz rapor yok" />
            @endif
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Satış talepleri</h2>
                <a href="{{ route('admin.leads.index') }}" class="link text-sm">Tümü</a>
            </div>
            @if ($recentLeads->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentLeads as $lead)
                        <li class="flex items-start gap-3 px-5 py-3">
                            <span class="avatar size-8 text-[11px]">{{ str($lead->name)->explode(' ')->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join('') }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $lead->organization }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $lead->name }} · {{ $lead->interestLabel() }}</p>
                            </div>
                            <span class="badge {{ $lead->statusBadge() }}">{{ $lead->statusLabel() }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icon="inbox" title="Henüz talep yok" description="Açılış sayfasındaki demo formundan gelen talepler burada listelenir." />
            @endif
        </div>
    </div>

    <div class="mt-6 card">
        <div class="card-header">
            <h2 class="card-title">Son aktiviteler</h2>
            <a href="{{ route('admin.activity.index') }}" class="link text-sm">Aktivite kaydı</a>
        </div>
        @include('admin.activity._list', ['activities' => $activities])
    </div>
</x-app-layout>
