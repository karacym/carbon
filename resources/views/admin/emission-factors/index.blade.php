<x-app-layout title="Emisyon Faktörleri">
    <x-page-header title="Emisyon faktörleri" description="Hesaplamalarda kullanılan resmî emisyon faktörü kütüphanesi (ETKB, IPCC, DEFRA, TÜİK...).">
        <x-slot:actions>
            <a href="{{ route('admin.emission-factors.research') }}" class="btn btn-secondary"><x-icon name="globe" class="size-4" /> Kaynak Araştır</a>
            <a href="{{ route('admin.emission-factors.auto-update') }}" class="btn btn-secondary"><x-icon name="upload" class="size-4" /> Toplu Yükle</a>
            <a href="{{ route('admin.emission-factors.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Faktör Ekle</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <x-filter-bar :action="route('admin.emission-factors.index')" placeholder="Kategori veya alt kategori...">
            <select name="category" class="select sm:w-48">
                <option value="">Tüm kategoriler</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <select name="year" class="select sm:w-28">
                <option value="">Tüm yıllar</option>
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected((string) request('year') === (string) $year)>{{ $year }}</option>
                @endforeach
            </select>
            <select name="source_id" class="select sm:w-44">
                <option value="">Tüm kaynaklar</option>
                @foreach ($sources as $source)
                    <option value="{{ $source->id }}" @selected((string) request('source_id') === (string) $source->id)>{{ $source->source_name }}</option>
                @endforeach
            </select>
        </x-filter-bar>

        @if ($factors->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Birim</th>
                            <th class="text-right">CO₂</th>
                            <th class="text-right">CH₄</th>
                            <th class="text-right">N₂O</th>
                            <th class="text-right">Toplam</th>
                            <th>Yıl</th>
                            <th>Kaynak</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($factors as $factor)
                            @php $sourceModel = $factor->relationLoaded('source') ? $factor->getRelation('source') : null; @endphp
                            <tr>
                                <td>
                                    <p class="font-medium text-slate-900">{{ $factor->category }}</p>
                                    <p class="text-xs text-slate-500">{{ $factor->subcategory }}</p>
                                </td>
                                <td class="text-slate-600">{{ $factor->unit }}</td>
                                <td class="text-right text-xs tabular-nums">{{ num_tr($factor->co2_factor, 4) }}</td>
                                <td class="text-right text-xs text-slate-500 tabular-nums">{{ num_tr($factor->ch4_factor, 4) }}</td>
                                <td class="text-right text-xs text-slate-500 tabular-nums">{{ num_tr($factor->n2o_factor, 4) }}</td>
                                <td class="text-right font-semibold tabular-nums">{{ num_tr($factor->factor, 4) }}</td>
                                <td><span class="badge badge-green">{{ $factor->year }}</span></td>
                                <td class="text-xs">
                                    @if ($sourceModel)
                                        <span class="font-medium text-slate-700">{{ $sourceModel->source_name }}</span>
                                        @if ($sourceModel->source_url)
                                            <a href="{{ $sourceModel->source_url }}" target="_blank" rel="noopener" class="ml-1 inline-flex text-slate-400 hover:text-brand-600"><x-icon name="external-link" class="size-3.5" /></a>
                                        @endif
                                    @elseif ($factor->getAttribute('source'))
                                        <span class="text-slate-700">{{ $factor->getAttribute('source') }}</span> <span class="text-slate-400">· manuel</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('admin.emission-factors.edit', $factor) }}" class="btn-icon" title="Düzenle"><x-icon name="pencil" class="size-4" /></a>
                                    <form action="{{ route('admin.emission-factors.destroy', $factor) }}" method="POST" class="inline" onsubmit="return confirm('Bu faktör silinsin mi?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-icon hover:text-rose-600" title="Sil"><x-icon name="trash-2" class="size-4" /></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $factors->links() }}
        @else
            <x-empty-state icon="database" title="Emisyon faktörü bulunamadı" description="Faktör ekleyin veya resmî kaynaklardan toplu yükleme yapın.">
                <a href="{{ route('admin.emission-factors.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Faktör Ekle</a>
            </x-empty-state>
        @endif
    </div>
</x-app-layout>
