@php
    $sampleCsv = implode("\n", [
        implode(',', $columns),
        'Elektrik,Şebeke elektriği,kWh,0.442,0.001,0.0001',
        'Doğalgaz,Isınma,m³,1.963,0.001,0.0001',
    ]);
@endphp
<x-app-layout title="Toplu Faktör Yükleme">
    <x-page-header title="Toplu faktör yükleme" description="Resmî kaynaklardan derlediğiniz faktör tablosunu CSV veya JSON olarak yükleyin, önizleyin ve onaylayın." :back="route('admin.emission-factors.index')">
        <x-slot:actions>
            <a href="{{ route('admin.emission-factors.research') }}" class="btn btn-secondary"><x-icon name="globe" class="size-4" /> Kaynak Araştır</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <form action="{{ route('admin.emission-factors.process-auto-update') }}" method="POST" enctype="multipart/form-data" class="card lg:col-span-2">
            @csrf
            <div class="card-header"><h2 class="card-title">Dosya yükle</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <x-form.select name="source_id" label="Kaynak" :options="$sources->pluck('source_name', 'id')->all()" placeholder="Kaynak seçin (opsiyonel)" />
                <x-form.input name="year" type="number" min="2000" max="2100" label="Faktör yılı" :value="date('Y')" required help="Dosyadaki faktörlerin geçerli olduğu yıl." />
                <div class="sm:col-span-2">
                    <label class="label" for="file">Dosya <span class="text-rose-500">*</span></label>
                    <label for="file" class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-slate-200 px-6 py-8 text-center transition hover:border-brand-400 hover:bg-brand-50/40"
                           x-data="{ name: '' }" @change="name = $event.target.files[0]?.name ?? ''">
                        <x-icon name="file-up" class="size-8 text-slate-400" />
                        <span class="text-sm font-medium text-slate-700" x-text="name || 'CSV veya JSON dosyası seçin'"></span>
                        <span class="text-xs text-slate-500">En fazla 10 MB</span>
                        <input id="file" type="file" name="file" accept=".csv,.txt,.json" required class="sr-only">
                    </label>
                    @error('file') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <x-form.textarea name="notes" label="Notlar" rows="2" class="sm:col-span-2" placeholder="Örn. ETKB 2024 ulusal elektrik faktörü güncellemesi" />
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><x-icon name="eye" class="size-4" /> Önizle</button>
            </div>
        </form>

        <aside class="space-y-6">
            <div class="card p-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold"><x-icon name="file-spreadsheet" class="size-4 text-brand-600" /> Dosya biçimi</h3>
                <p class="mt-2 text-sm text-slate-600">İlk satır başlık olmalıdır. Excel'de tabloyu <span class="font-medium">CSV (virgül veya noktalı virgülle ayrılmış)</span> olarak kaydedebilirsiniz.</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($columns as $column)
                        <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">{{ $column }}</code>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-slate-500">Değerler kg CO₂e / birim cinsindendir. CH₄ ve N₂O boş bırakılabilir. Aynı yıl, kategori, alt kategori ve birimdeki faktörler güncellenir.</p>
                <a href="data:text/csv;charset=utf-8,{{ rawurlencode("\u{FEFF}".$sampleCsv) }}" download="emisyon-faktorleri-sablon.csv" class="btn btn-secondary btn-sm mt-4 w-full"><x-icon name="download" class="size-4" /> Örnek şablonu indir</a>
            </div>
        </aside>
    </div>

    <div class="mt-6 card">
        <div class="card-header"><h2 class="card-title">Son içe aktarmalar</h2></div>
        @if ($imports->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tarih</th><th>Kaynak</th><th class="text-right">Toplam</th><th class="text-right">Yeni</th><th class="text-right">Güncellenen</th><th>Not</th></tr></thead>
                    <tbody>
                        @foreach ($imports as $import)
                            <tr>
                                <td class="whitespace-nowrap">{{ $import->created_at->format('d.m.Y H:i') }}</td>
                                <td>{{ $import->source?->source_name ?? '—' }}</td>
                                <td class="text-right tabular-nums">{{ $import->total_factors }}</td>
                                <td class="text-right text-emerald-700 tabular-nums">+{{ $import->new_factors }}</td>
                                <td class="text-right text-amber-700 tabular-nums">{{ $import->updated_factors }}</td>
                                <td class="max-w-xs truncate text-slate-500">{{ $import->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-empty-state icon="history" title="Henüz içe aktarma yapılmadı" />
        @endif
    </div>
</x-app-layout>
