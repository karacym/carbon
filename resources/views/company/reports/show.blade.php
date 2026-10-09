<x-app-layout :title="$report->report_code">
    <x-page-header :title="$report->report_type_display.' · '.$report->year" :back="route('company.reports.index')">
        <x-slot:meta>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="font-mono text-xs">{{ $report->report_code }}</span>
                <span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span>
                <span>· {{ $report->created_at->format('d.m.Y H:i') }}</span>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('public.verify.code', $report->report_code) }}" target="_blank" class="btn btn-secondary"><x-icon name="qr-code" class="size-4" /> Doğrulama Sayfası</a>
            @if ($report->pdf_path_en)
                <a href="{{ route('company.reports.download-en', $report) }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> PDF (EN)</a>
            @endif
            @if ($report->pdf_path)
                <a href="{{ route('company.reports.download', $report) }}" class="btn btn-primary"><x-icon name="download" class="size-4" /> PDF (TR)</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('reports.partials.totals')

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2">
            @include('reports.partials.sources')
        </div>

        <aside class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Doğrulama süreci</h2></div>
                <div class="card-body">
                    @php
                        $steps = [
                            ['Rapor oluşturuldu', true, $report->created_at->format('d.m.Y')],
                            ['Doğrulayıcı atandı', (bool) $report->verification, $report->verification?->created_at?->format('d.m.Y')],
                            ['İnceleme tamamlandı', in_array($report->verification?->status, ['approved', 'rejected']), $report->verification?->updated_at?->format('d.m.Y')],
                        ];
                    @endphp
                    <ol class="space-y-4">
                        @foreach ($steps as [$label, $done, $date])
                            <li class="flex items-start gap-3">
                                <span @class(['mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full', 'bg-brand-500 text-white' => $done, 'border-2 border-slate-300' => ! $done])>
                                    @if ($done)<x-icon name="check" class="size-3" />@endif
                                </span>
                                <div class="flex-1">
                                    <p @class(['text-sm font-medium', 'text-slate-900' => $done, 'text-slate-400' => ! $done])>{{ $label }}</p>
                                    @if ($done && $date)<p class="text-xs text-slate-500">{{ $date }}</p>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    @if ($report->verification)
                        <dl class="mt-5 divide-y divide-slate-100 border-t border-slate-100">
                            <div class="dl-row"><dt>Doğrulayıcı</dt><dd>{{ $report->verification->verifier?->name ?? '—' }}</dd></div>
                            <div class="dl-row"><dt>Durum</dt><dd><span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span></dd></div>
                        </dl>
                        @if ($report->verification->notes)
                            <div class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{{ $report->verification->notes }}</div>
                        @endif
                    @else
                        <p class="mt-5 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Raporunuz, yönetim ekibi tarafından bağımsız bir doğrulayıcıya atanmayı bekliyor.</p>
                    @endif
                </div>
            </div>

            @if ($report->risk_score !== null)
                @php $risk = (int) $report->risk_score; @endphp
                <div class="card p-5">
                    <p class="text-sm font-medium text-slate-500">Veri kalitesi risk skoru</p>
                    <div class="mt-2 flex items-end justify-between">
                        <p class="text-2xl font-semibold">{{ $risk }}<span class="text-sm text-slate-400">/100</span></p>
                        <span class="badge {{ $risk <= 20 ? 'badge-green' : ($risk <= 50 ? 'badge-amber' : 'badge-red') }}">{{ $risk <= 20 ? 'Düşük' : ($risk <= 50 ? 'Orta' : ($risk <= 75 ? 'Yüksek' : 'Kritik')) }}</span>
                    </div>
                    <div class="mt-3 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $risk <= 20 ? 'bg-emerald-500' : ($risk <= 50 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $risk }}%"></div></div>
                    <p class="mt-3 text-xs text-slate-500">Skor düştükçe doğrulama süreci hızlanır. Her emisyon kaynağı için kanıt belge yüklemek skoru iyileştirir.</p>
                </div>
            @endif

            @if ($report->hash_value)
                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-semibold"><x-icon name="fingerprint" class="size-4 text-brand-600" /> Dijital imza (SHA-256)</p>
                    <p class="mt-2 font-mono text-[11px] break-all text-slate-500">{{ $report->hash_value }}</p>
                </div>
            @endif
        </aside>
    </div>
</x-app-layout>
