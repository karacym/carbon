<x-app-layout title="Genel Bakış">
    <x-page-header :title="'Merhaba, '.str(auth()->user()->name)->before(' ')" description="{{ $company->name }} için {{ $year }} yılı karbon performansı">
        <x-slot:actions>
            <form method="GET" class="flex items-center">
                <select name="year" onchange="this.form.submit()" class="select w-auto py-2 pr-9">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('company.emissions.create') }}" class="btn btn-secondary"><x-icon name="plus" class="size-4" /> Emisyon Ekle</a>
            <a href="{{ route('company.reports.create') }}" class="btn btn-primary"><x-icon name="file-plus-2" class="size-4" /> Rapor Oluştur</a>
        </x-slot:actions>
    </x-page-header>

    @if ($stats['document_requests'] > 0)
        <a href="{{ route('company.emissions.index', ['year' => $year]) }}" class="mb-6 flex items-center gap-3 rounded-xl bg-amber-50 p-4 ring-1 ring-amber-200 transition hover:bg-amber-100/70">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><x-icon name="file-warning" class="size-5" /></span>
            <div class="flex-1">
                <p class="text-sm font-semibold text-amber-900">Doğrulayıcıdan {{ $stats['document_requests'] }} belge talebi var</p>
                <p class="text-xs text-amber-800">Doğrulama sürecinin gecikmemesi için talep edilen belgeleri yükleyin.</p>
            </div>
            <x-icon name="chevron-right" class="size-5 text-amber-700" />
        </a>
    @endif

    {{-- KPIs --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <div class="flex items-start justify-between">
                <p class="text-sm font-medium text-slate-500">Toplam emisyon</p>
                <span class="flex size-9 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="cloud" class="size-[18px]" /></span>
            </div>
            <p class="mt-2 flex items-baseline gap-1.5"><span class="text-2xl font-semibold tracking-tight tabular-nums">{{ tco2($stats['total']) }}</span><span class="text-sm text-slate-500">tCO₂e</span></p>
            <p class="mt-2 text-xs text-slate-500">
                @if ($stats['change'] !== null)
                    <span @class(['inline-flex items-center gap-0.5 font-semibold', 'text-emerald-600' => $stats['change'] <= 0, 'text-rose-600' => $stats['change'] > 0])>
                        <x-icon :name="$stats['change'] <= 0 ? 'trending-down' : 'trending-up'" class="size-3.5" />
                        %{{ num_tr(abs($stats['change']), 1) }}
                    </span>
                    {{ $year - 1 }} yılına göre
                @else
                    Karşılaştırma için önceki yıl verisi yok
                @endif
            </p>
        </div>

        @foreach ([['1', 'Kapsam 1', 'Doğrudan emisyonlar', 'flame', 'orange'], ['2', 'Kapsam 2', 'Satın alınan enerji', 'zap', 'sky'], ['3', 'Kapsam 3', 'Değer zinciri', 'truck', 'violet']] as [$s, $label, $hint, $icon, $tone])
            <x-stat :label="$label" :value="tco2($stats['scope'.$s])" unit="tCO₂e" :icon="$icon" :tone="$tone">
                <x-slot:footer>{{ $hint }} · toplamın %{{ percent_of($stats['scope'.$s], $stats['total']) }}'i</x-slot:footer>
            </x-stat>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Trend --}}
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Emisyon trendi</h2>
                    <p class="card-subtitle">Son 5 yıl, kapsam bazında (tCO₂e)</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5"><span class="scope-dot bg-orange-500"></span>Kapsam 1</span>
                    <span class="flex items-center gap-1.5"><span class="scope-dot bg-sky-500"></span>Kapsam 2</span>
                    <span class="flex items-center gap-1.5"><span class="scope-dot bg-violet-500"></span>Kapsam 3</span>
                </div>
            </div>
            <div class="card-body">
                <div class="h-72" x-data="chart({
                    type: 'bar',
                    stacked: true,
                    unit: 'tCO₂e',
                    labels: @js($trend['labels']),
                    datasets: [
                        { label: 'Kapsam 1', data: @js($trend['scopes']['1']), backgroundColor: '#fb923c', borderRadius: 4, maxBarThickness: 44 },
                        { label: 'Kapsam 2', data: @js($trend['scopes']['2']), backgroundColor: '#38bdf8', borderRadius: 4, maxBarThickness: 44 },
                        { label: 'Kapsam 3', data: @js($trend['scopes']['3']), backgroundColor: '#a78bfa', borderRadius: 4, maxBarThickness: 44 },
                    ]
                })"><canvas x-ref="canvas"></canvas></div>
            </div>
        </div>

        {{-- Scope split --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Kapsam dağılımı</h2>
                    <p class="card-subtitle">{{ $year }}</p>
                </div>
            </div>
            <div class="card-body">
                @if ($stats['total'] > 0)
                    <div class="relative mx-auto h-48 w-48" x-data="chart({
                        type: 'doughnut',
                        unit: 'tCO₂e',
                        labels: ['Kapsam 1', 'Kapsam 2', 'Kapsam 3'],
                        datasets: [{ data: @js([round($stats['scope1'] / 1000, 2), round($stats['scope2'] / 1000, 2), round($stats['scope3'] / 1000, 2)]), backgroundColor: ['#f97316', '#0ea5e9', '#8b5cf6'], borderWidth: 0, hoverOffset: 4 }]
                    })">
                        <canvas x-ref="canvas"></canvas>
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-xl font-semibold tabular-nums">{{ tco2($stats['total'], 1) }}</span>
                            <span class="text-xs text-slate-500">tCO₂e</span>
                        </div>
                    </div>
                    <ul class="mt-6 space-y-3 text-sm">
                        @foreach ([['1', 'bg-orange-500'], ['2', 'bg-sky-500'], ['3', 'bg-violet-500']] as [$s, $c])
                            <li>
                                <div class="flex items-center justify-between">
                                    <span class="flex items-center gap-2 text-slate-600"><span class="scope-dot {{ $c }}"></span>Kapsam {{ $s }}</span>
                                    <span class="font-medium tabular-nums">%{{ percent_of($stats['scope'.$s], $stats['total'], 1) }}</span>
                                </div>
                                <div class="mt-1.5 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full {{ $c }}" style="width: {{ $stats['total'] > 0 ? $stats['scope'.$s] / $stats['total'] * 100 : 0 }}%"></div></div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty-state icon="chart-pie" title="Henüz veri yok" description="{{ $year }} için emisyon kaynağı eklediğinizde dağılım burada görünür.">
                        <a href="{{ route('company.emissions.create') }}" class="btn btn-primary btn-sm">Emisyon Ekle</a>
                    </x-empty-state>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Categories --}}
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">En yüksek emisyon kaynakları</h2>
                    <p class="card-subtitle">Kategori bazında, {{ $year }} (tCO₂e)</p>
                </div>
                <a href="{{ route('company.emissions.index', ['year' => $year]) }}" class="btn btn-ghost btn-sm">Tümü <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="card-body">
                @if ($categories->isNotEmpty())
                    <div style="height: {{ max(160, $categories->count() * 40) }}px" x-data="chart({
                        type: 'bar',
                        horizontal: true,
                        unit: 'tCO₂e',
                        labels: @js($categories->pluck('label')),
                        datasets: [{ label: 'Emisyon', data: @js($categories->pluck('value')), backgroundColor: @js($categories->map(fn ($c) => ['1' => '#fb923c', '2' => '#38bdf8', '3' => '#a78bfa'][$c['scope']] ?? '#94a3b8')), borderRadius: 4, maxBarThickness: 22 }]
                    })"><canvas x-ref="canvas"></canvas></div>
                @else
                    <x-empty-state icon="chart-bar" title="Kategori verisi yok" description="Emisyon kaynakları eklendikçe en büyük kalemler burada sıralanır." />
                @endif
            </div>
        </div>

        <div class="space-y-6">
            {{-- Target --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Azaltım hedefi</h2>
                    <a href="{{ route('company.organization.edit') }}#hedefler" class="btn-icon" title="Düzenle"><x-icon name="pencil" class="size-4" /></a>
                </div>
                <div class="card-body">
                    @if ($target)
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-xs text-slate-500">Hedef: {{ $target['target_year'] ?? '—' }} yılına kadar</p>
                                <p class="text-2xl font-semibold">%{{ num_tr($target['goal'], 0) }} azaltım</p>
                            </div>
                            <p @class(['text-sm font-semibold', 'text-emerald-600' => $target['achieved'] > 0, 'text-rose-600' => $target['achieved'] <= 0])>
                                %{{ num_tr($target['achieved'], 1) }}
                            </p>
                        </div>
                        <div class="mt-4 h-2.5 rounded-full bg-slate-100">
                            <div class="h-2.5 rounded-full bg-gradient-to-r from-brand-400 to-brand-600" style="width: {{ $target['progress'] }}%"></div>
                        </div>
                        <p class="mt-3 text-xs text-slate-500">Baz yılı {{ $target['base_year'] }}: {{ tco2($target['base']) }} tCO₂e · Hedefin %{{ num_tr($target['progress'], 0) }}'ine ulaşıldı</p>
                    @elseif ($company->base_year && $company->reduction_target_percent)
                        <p class="text-sm text-slate-600">%{{ num_tr($company->reduction_target_percent, 0) }} azaltım hedefi tanımlı. İlerleme, baz yılı ({{ $company->base_year }}) ve {{ $year }} için emisyon verisi girildiğinde hesaplanır.</p>
                    @else
                        <p class="text-sm text-slate-600">Baz yılı ve azaltım hedefinizi belirleyerek ilerlemenizi takip edin.</p>
                        <a href="{{ route('company.organization.edit') }}#hedefler" class="btn btn-secondary btn-sm mt-4"><x-icon name="target" class="size-4" /> Hedef Belirle</a>
                    @endif
                </div>
            </div>

            {{-- Quick metrics --}}
            <div class="card divide-y divide-slate-100">
                <div class="flex items-center justify-between px-5 py-3.5 text-sm">
                    <span class="flex items-center gap-2 text-slate-600"><x-icon name="users" class="size-4 text-slate-400" /> Çalışan başı yoğunluk</span>
                    <span class="font-semibold tabular-nums">{{ $stats['intensity'] !== null ? num_tr($stats['intensity'], 2).' t' : '—' }}</span>
                </div>
                <div class="flex items-center justify-between px-5 py-3.5 text-sm">
                    <span class="flex items-center gap-2 text-slate-600"><x-icon name="list" class="size-4 text-slate-400" /> Emisyon kaynağı</span>
                    <span class="font-semibold tabular-nums">{{ $stats['sources'] }} <span class="font-normal text-slate-400">({{ $stats['draft_sources'] }} taslak)</span></span>
                </div>
                <div class="flex items-center justify-between px-5 py-3.5 text-sm">
                    <span class="flex items-center gap-2 text-slate-600"><x-icon name="badge-check" class="size-4 text-slate-400" /> Doğrulanmış rapor</span>
                    <span class="font-semibold tabular-nums">{{ $stats['verified_reports'] }} / {{ $stats['reports'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Reports --}}
        <div class="card xl:col-span-2">
            <div class="card-header">
                <h2 class="card-title">Son raporlar</h2>
                <a href="{{ route('company.reports.index') }}" class="btn btn-ghost btn-sm">Tümü <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            @if ($recentReports->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Rapor</th><th>Dönem</th><th class="text-right">Toplam</th><th>Durum</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($recentReports as $report)
                                <tr>
                                    <td class="font-mono text-xs">{{ $report->report_code }}</td>
                                    <td>{{ $report->report_period_short }}</td>
                                    <td class="text-right tabular-nums">{{ tco2($report->total_emission) }} t</td>
                                    <td><span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span></td>
                                    <td class="text-right"><a href="{{ route('company.reports.show', $report) }}" class="btn-icon"><x-icon name="chevron-right" class="size-4" /></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state icon="file-text" title="Henüz rapor yok" description="Emisyon kaynaklarınızı ekledikten sonra tek tıkla resmî rapor oluşturabilirsiniz.">
                    <a href="{{ route('company.reports.create') }}" class="btn btn-primary btn-sm">Rapor Oluştur</a>
                </x-empty-state>
            @endif
        </div>

        {{-- Checklist --}}
        @php $done = collect($checklist)->where('done', true)->count(); @endphp
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Başlangıç rehberi</h2>
                    <p class="card-subtitle">{{ $done }} / {{ count($checklist) }} adım tamamlandı</p>
                </div>
            </div>
            <div class="px-5 pt-4"><div class="h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-brand-500" style="width: {{ $done / count($checklist) * 100 }}%"></div></div></div>
            <ul class="p-3">
                @foreach ($checklist as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="flex items-center gap-3 rounded-lg px-2 py-2.5 text-sm transition hover:bg-slate-50">
                            @if ($item['done'])
                                <span class="flex size-5 items-center justify-center rounded-full bg-brand-500 text-white"><x-icon name="check" class="size-3" /></span>
                                <span class="flex-1 text-slate-400 line-through">{{ $item['label'] }}</span>
                            @else
                                <span class="size-5 rounded-full border-2 border-slate-300"></span>
                                <span class="flex-1 font-medium text-slate-700">{{ $item['label'] }}</span>
                                <x-icon name="chevron-right" class="size-4 text-slate-400" />
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-app-layout>
