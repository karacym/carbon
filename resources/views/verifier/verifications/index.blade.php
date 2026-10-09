<x-app-layout title="Doğrulamalarım">
    <x-page-header title="Doğrulamalarım" description="Size atanan karbon ayak izi raporları." />

    <div class="mb-6 flex flex-wrap gap-2">
        @foreach (\App\Http\Controllers\Verifier\VerificationController::STATUSES as $key => $label)
            <a href="{{ route('verifier.verifications.index', ['status' => $key]) }}" @class(['tab', 'tab-active' => $status === $key])>{{ $label }} <span class="ml-1 text-slate-400">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
    </div>

    <div class="card">
        <x-filter-bar :action="route('verifier.verifications.index')" placeholder="Rapor kodu veya kurum adı...">
            <input type="hidden" name="status" value="{{ $status }}">
        </x-filter-bar>

        @if ($verifications->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kurum</th><th>Dönem</th><th class="text-right">Toplam</th><th>Risk</th><th>Süreç</th><th>{{ $status === 'pending' ? 'Atanma' : 'Karar' }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($verifications as $verification)
                            @php $risk = $verification->report_risk_score ?? $verification->report?->risk_score; @endphp
                            <tr>
                                <td>
                                    <p class="font-medium text-slate-900">{{ $verification->report?->company?->name }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $verification->report?->report_code }}</p>
                                </td>
                                <td>{{ $verification->report?->report_type_display }} · {{ $verification->report?->year }}</td>
                                <td class="text-right font-semibold whitespace-nowrap tabular-nums">{{ tco2($verification->report?->total_emission ?? 0) }} t</td>
                                <td>
                                    @if ($risk !== null)
                                        <span class="badge {{ $risk <= 20 ? 'badge-green' : ($risk <= 50 ? 'badge-amber' : 'badge-red') }}">{{ $risk }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="text-xs text-slate-600">
                                    @if ($verification->site_visit_required)
                                        <span class="inline-flex items-center gap-1"><x-icon name="map-pin" class="size-3.5" /> Yerinde denetim{{ $verification->site_visit_scheduled_date ? ' · '.$verification->site_visit_scheduled_date->format('d.m') : '' }}</span>
                                    @elseif ($verification->additional_documents_requested)
                                        <span class="inline-flex items-center gap-1"><x-icon name="file-clock" class="size-3.5" /> Ek belge bekleniyor</span>
                                    @else
                                        Masa başı inceleme
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-slate-500">{{ ($status === 'pending' ? $verification->created_at : $verification->updated_at)->format('d.m.Y') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('verifier.verifications.show', $verification) }}" class="btn {{ $status === 'pending' ? 'btn-primary' : 'btn-ghost' }} btn-sm">{{ $status === 'pending' ? 'İncele' : 'Görüntüle' }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $verifications->links() }}
        @else
            <x-empty-state icon="inbox" title="Bu durumda doğrulama yok" />
        @endif
    </div>
</x-app-layout>
