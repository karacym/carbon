<x-app-layout title="Raporlar">
    <x-page-header title="Raporlar" description="Karbon ayak izi raporlarınız, doğrulama durumları ve PDF çıktıları.">
        <x-slot:actions>
            <a href="{{ route('company.reports.create') }}" class="btn btn-primary"><x-icon name="file-plus-2" class="size-4" /> Yeni Rapor</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        @if ($reports->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Rapor</th>
                            <th>Dönem</th>
                            <th class="text-right">Kapsam 1 / 2 / 3</th>
                            <th class="text-right">Toplam</th>
                            <th>Durum</th>
                            <th>Oluşturulma</th>
                            <th class="text-right">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td>
                                    <a href="{{ route('company.reports.show', $report) }}" class="font-mono text-xs font-medium text-slate-900 hover:text-brand-700">{{ $report->report_code }}</a>
                                    <p class="text-xs text-slate-500">{{ $report->version_number ?? 'v1.0' }}</p>
                                </td>
                                <td>{{ $report->report_type_display }}<p class="text-xs text-slate-500">{{ $report->year }}</p></td>
                                <td class="text-right text-xs whitespace-nowrap text-slate-500 tabular-nums">{{ tco2($report->total_scope1, 1) }} / {{ tco2($report->total_scope2, 1) }} / {{ tco2($report->total_scope3, 1) }}</td>
                                <td class="text-right font-semibold whitespace-nowrap tabular-nums">{{ tco2($report->total_emission) }} t</td>
                                <td><span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span></td>
                                <td class="whitespace-nowrap text-slate-500">{{ $report->created_at->format('d.m.Y') }}</td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($report->pdf_path)
                                        <a href="{{ route('company.reports.download', $report) }}" class="btn btn-ghost btn-sm" title="Türkçe PDF"><x-icon name="download" class="size-4" /> TR</a>
                                    @endif
                                    @if ($report->pdf_path_en)
                                        <a href="{{ route('company.reports.download-en', $report) }}" class="btn btn-ghost btn-sm" title="English PDF"><x-icon name="download" class="size-4" /> EN</a>
                                    @endif
                                    <a href="{{ route('company.reports.show', $report) }}" class="btn-icon"><x-icon name="chevron-right" class="size-4" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $reports->links() }}
        @else
            <x-empty-state icon="file-text" title="Henüz rapor oluşturmadınız" description="Emisyon kaynaklarınızı girdikten sonra yıllık, çeyreklik veya aylık rapor oluşturabilirsiniz.">
                <a href="{{ route('company.reports.create') }}" class="btn btn-primary btn-sm"><x-icon name="file-plus-2" class="size-4" /> İlk Raporu Oluştur</a>
            </x-empty-state>
        @endif
    </div>
</x-app-layout>
