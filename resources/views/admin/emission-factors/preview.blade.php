@php
    $rows = collect($factors);
    $newCount = $rows->whereNull('current')->count();
    $changed = $rows->filter(fn ($f) => $f['current'] !== null && abs($f['current'] - $f['factor']) > 1e-9)->count();
@endphp
<x-app-layout title="Faktör Önizleme">
    <x-page-header title="İçe aktarma önizlemesi" description="Faktörleri kontrol edin. Onayladığınızda kütüphaneye eklenir veya mevcutlar güncellenir." :back="route('admin.emission-factors.auto-update')" />

    <div class="grid gap-4 sm:grid-cols-4">
        <x-stat label="Toplam satır" :value="$rows->count()" icon="list" tone="slate" />
        <x-stat label="Yeni faktör" :value="$newCount" icon="plus" tone="brand" />
        <x-stat label="Değişecek" :value="$changed" icon="refresh-cw" tone="orange" />
        <x-stat label="Kaynak / yıl" :value="($source?->source_name ?? 'Manuel').' · '.($uploadData['year'] ?? '—')" icon="book-open" tone="sky" />
    </div>

    <div class="mt-6 card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Kategori</th><th>Birim</th><th class="text-right">CO₂</th><th class="text-right">CH₄</th><th class="text-right">N₂O</th><th class="text-right">Mevcut</th><th class="text-right">Yeni</th><th>Durum</th></tr></thead>
                <tbody>
                    @foreach ($factors as $i => $factor)
                        @php $isNew = $factor['current'] === null; $isChanged = ! $isNew && abs($factor['current'] - $factor['factor']) > 1e-9; @endphp
                        <tr>
                            <td class="text-slate-400">{{ $i + 1 }}</td>
                            <td><p class="font-medium text-slate-900">{{ $factor['category'] }}</p><p class="text-xs text-slate-500">{{ $factor['subcategory'] }}</p></td>
                            <td>{{ $factor['unit'] }}</td>
                            <td class="text-right text-xs tabular-nums">{{ num_tr($factor['co2_factor'], 4) }}</td>
                            <td class="text-right text-xs text-slate-500 tabular-nums">{{ num_tr($factor['ch4_factor'], 4) }}</td>
                            <td class="text-right text-xs text-slate-500 tabular-nums">{{ num_tr($factor['n2o_factor'], 4) }}</td>
                            <td class="text-right text-slate-500 tabular-nums">{{ $isNew ? '—' : num_tr($factor['current'], 4) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ num_tr($factor['factor'], 4) }}</td>
                            <td><span class="badge {{ $isNew ? 'badge-green' : ($isChanged ? 'badge-amber' : 'badge-slate') }}">{{ $isNew ? 'Yeni' : ($isChanged ? 'Değişecek' : 'Aynı') }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <form action="{{ route('admin.emission-factors.approve-import') }}" method="POST" class="card-footer">
            @csrf
            <p class="mr-auto text-sm text-slate-500">Mevcut raporlar dondurulmuş faktörleri kullandığı için etkilenmez.</p>
            <a href="{{ route('admin.emission-factors.auto-update') }}" class="btn btn-secondary">Vazgeç</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check" class="size-4" /> Onayla ve İçe Aktar</button>
        </form>
    </div>
</x-app-layout>
