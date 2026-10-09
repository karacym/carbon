<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <div class="card bg-slate-950 p-5 text-white ring-slate-950">
        <p class="text-sm font-medium text-slate-400">Toplam emisyon</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums">{{ tco2($report->total_emission) }} <span class="text-sm font-medium text-slate-400">tCO₂e</span></p>
        <p class="mt-2 text-xs text-slate-400">{{ $report->report_type_display }} · {{ $report->year }}</p>
    </div>
    @foreach ([['1', 'Kapsam 1', 'bg-orange-500'], ['2', 'Kapsam 2', 'bg-sky-500'], ['3', 'Kapsam 3', 'bg-violet-500']] as [$s, $label, $dot])
        @php $value = $report->{'total_scope'.$s}; @endphp
        <div class="card p-5">
            <p class="flex items-center gap-2 text-sm font-medium text-slate-500"><span class="scope-dot {{ $dot }}"></span>{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums">{{ tco2($value) }} <span class="text-sm font-medium text-slate-400">tCO₂e</span></p>
            <div class="mt-3 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full {{ $dot }}" style="width: {{ $report->total_emission > 0 ? $value / $report->total_emission * 100 : 0 }}%"></div></div>
        </div>
    @endforeach
</div>
