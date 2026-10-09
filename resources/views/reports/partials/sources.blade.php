@php
    $scopeNames = [
        '1' => ['Kapsam 1', 'Doğrudan emisyonlar', 'bg-orange-500'],
        '2' => ['Kapsam 2', 'Satın alınan enerjiden dolaylı emisyonlar', 'bg-sky-500'],
        '3' => ['Kapsam 3', 'Değer zincirindeki diğer dolaylı emisyonlar', 'bg-violet-500'],
    ];
@endphp
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Emisyon kaynakları</h2>
            <p class="card-subtitle">Rapor oluşturulduğu andaki dondurulmuş veriler{{ $report->snapshot_at ? ' · '.$report->snapshot_at->format('d.m.Y H:i') : '' }}</p>
        </div>
    </div>

    @foreach ($scopeNames as $scope => [$name, $desc, $dot])
        @php $rows = $sources[$scope] ?? collect(); @endphp
        @continue($rows->isEmpty())
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 bg-slate-50/60 px-5 py-2.5">
            <p class="flex items-center gap-2 text-sm font-semibold text-slate-800"><span class="scope-dot {{ $dot }}"></span>{{ $name }} <span class="hidden font-normal text-slate-500 sm:inline">· {{ $desc }}</span></p>
            <p class="text-sm font-semibold tabular-nums">{{ tco2($rows->sum('total_emission')) }} t</p>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="text-right">Miktar</th>
                        <th class="text-right">Faktör</th>
                        <th>Faktör kaynağı</th>
                        <th class="text-right">Emisyon</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $source)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $source->category }}</td>
                            <td class="text-right whitespace-nowrap tabular-nums">{{ num_tr($source->amount) }} <span class="text-xs text-slate-400">{{ $source->unit }}</span></td>
                            <td class="text-right text-xs whitespace-nowrap text-slate-500 tabular-nums">{{ num_tr($source->emission_factor, 4) }}</td>
                            <td class="text-xs text-slate-500">
                                {{ $source->emission_factor_source ?? '—' }}
                                @if ($source->tier) <span class="badge badge-slate ml-1">Tier {{ $source->tier }}</span> @endif
                            </td>
                            <td class="text-right font-semibold whitespace-nowrap tabular-nums">{{ tco2($source->total_emission, 3) }} t</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    @if (collect($sources)->flatten()->isEmpty())
        <x-empty-state icon="list" title="Bu raporda emisyon kaynağı yok" />
    @endif
</div>
