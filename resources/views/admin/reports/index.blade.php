<x-app-layout title="Raporlar">
    <x-page-header title="Raporlar" description="Tüm kurumların karbon ayak izi raporları ve doğrulama süreçleri." />

    <div class="mb-6 flex flex-wrap gap-2">
        @foreach (['' => 'Tümü', 'unassigned' => 'Atama Bekliyor', 'in_review' => 'İncelemede', 'approved' => 'Doğrulandı', 'rejected' => 'Reddedildi'] as $key => $label)
            <a href="{{ route('admin.reports.index', array_filter(['status' => $key])) }}" @class(['tab', 'tab-active' => (string) request('status') === $key])>
                {{ $label }}
                @isset($counts[$key])<span class="ml-1 rounded-full bg-amber-100 px-1.5 text-xs text-amber-800">{{ $counts[$key] }}</span>@endisset
            </a>
        @endforeach
    </div>

    <div class="card">
        <x-filter-bar :action="route('admin.reports.index')" placeholder="Rapor kodu veya kurum adı...">
            @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <select name="company" class="select sm:w-56">
                <option value="">Tüm kurumlar</option>
                @foreach ($companies as $id => $name)
                    <option value="{{ $id }}" @selected((string) request('company') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="year" class="select sm:w-28">
                <option value="">Tüm yıllar</option>
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected((string) request('year') === (string) $y)>{{ $y }}</option>
                @endforeach
            </select>
        </x-filter-bar>

        @if ($reports->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kurum / Rapor</th><th>Dönem</th><th class="text-right">Toplam</th><th>Risk</th><th>Doğrulayıcı</th><th>Durum</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td>
                                    <p class="font-medium text-slate-900">{{ $report->company?->name }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $report->report_code }}</p>
                                </td>
                                <td>{{ $report->report_type_display }}<p class="text-xs text-slate-500">{{ $report->year }} · {{ $report->created_at->format('d.m.Y') }}</p></td>
                                <td class="text-right font-semibold whitespace-nowrap tabular-nums">{{ tco2($report->total_emission) }} t</td>
                                <td>
                                    @if ($report->risk_score !== null)
                                        @php $r = (int) $report->risk_score; @endphp
                                        <span class="badge {{ $r <= 20 ? 'badge-green' : ($r <= 50 ? 'badge-amber' : 'badge-red') }}">{{ $r }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td>{{ $report->verification?->verifier?->name ?? '—' }}</td>
                                <td><span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span></td>
                                <td class="text-right"><a href="{{ route('admin.reports.show', $report) }}" class="btn btn-ghost btn-sm">{{ $report->verification ? 'Detay' : 'Ata' }} <x-icon name="chevron-right" class="size-4" /></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $reports->links() }}
        @else
            <x-empty-state icon="file-text" title="Rapor bulunamadı" />
        @endif
    </div>
</x-app-layout>
