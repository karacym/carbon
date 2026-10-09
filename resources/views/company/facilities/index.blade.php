<x-app-layout title="Tesisler">
    <x-page-header title="Tesisler" description="Envanter sınırına dahil olan ofis, fabrika, depo ve şubeleriniz. Emisyonlar raporda tesis bazında da gösterilir.">
        <x-slot:actions>
            <button type="button" class="btn btn-primary" @click="$dispatch('open-modal', 'facility-create')"><x-icon name="plus" class="size-4" /> Tesis Ekle</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        @if ($facilities->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tesis</th><th>Konum</th><th class="text-right">Kaynak</th><th class="text-right">Toplam emisyon</th><th>Durum</th><th class="text-right">İşlem</th></tr></thead>
                    <tbody>
                        @foreach ($facilities as $facility)
                            <tr>
                                <td>
                                    <p class="font-medium text-slate-900">{{ $facility->name }}</p>
                                    @if ($facility->legal_entity)<p class="text-xs text-slate-500">{{ $facility->legal_entity }}</p>@endif
                                </td>
                                <td class="text-slate-600">{{ collect([$facility->address, $facility->city])->filter()->implode(', ') ?: '—' }}</td>
                                <td class="text-right tabular-nums">{{ $facility->emission_sources_count }}</td>
                                <td class="text-right font-semibold tabular-nums">{{ tco2($facility->total_kg ?? 0, 2) }} t</td>
                                <td><span class="badge {{ $facility->is_active ? 'badge-green' : 'badge-slate' }}">{{ $facility->is_active ? 'Aktif' : 'Pasif' }}</span></td>
                                <td class="text-right whitespace-nowrap">
                                    <button type="button" class="btn-icon" title="Düzenle" @click="$dispatch('open-modal', 'facility-{{ $facility->id }}')"><x-icon name="pencil" class="size-4" /></button>
                                    @if ($facility->emission_sources_count === 0)
                                        <form method="POST" action="{{ route('company.facilities.destroy', $facility) }}" class="inline" onsubmit="return confirm('Tesis silinsin mi?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-icon hover:bg-rose-50 hover:text-rose-600" title="Sil"><x-icon name="trash-2" class="size-4" /></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-empty-state icon="factory" title="Henüz tesis eklenmedi" description="Birden fazla lokasyonunuz varsa tesis ekleyerek emisyonları tesis bazında raporlayabilirsiniz.">
                <button type="button" class="btn btn-primary btn-sm" @click="$dispatch('open-modal', 'facility-create')"><x-icon name="plus" class="size-4" /> Tesis Ekle</button>
            </x-empty-state>
        @endif
    </div>

    <x-modal name="facility-create" title="Yeni tesis" :show="$errors->any()">
        <form method="POST" action="{{ route('company.facilities.store') }}">
            @csrf
            <div class="space-y-4 p-5">
                <x-form.input name="name" label="Tesis adı" required placeholder="Örn. Gebze Fabrikası" />
                <x-form.input name="legal_entity" label="Bağlı tüzel kişilik" help="Grup şirketlerinde tesisin bağlı olduğu şirket (opsiyonel)" />
                <x-form.input name="address" label="Adres" />
                <x-form.input name="city" label="İl" />
            </div>
            <div class="card-footer">
                <button type="button" class="btn btn-secondary" @click="$dispatch('close-modal', 'facility-create')">İptal</button>
                <button type="submit" class="btn btn-primary">Kaydet</button>
            </div>
        </form>
    </x-modal>

    @foreach ($facilities as $facility)
        <x-modal name="facility-{{ $facility->id }}" title="Tesisi düzenle">
            <form method="POST" action="{{ route('company.facilities.update', $facility) }}">
                @csrf @method('PUT')
                <div class="space-y-4 p-5">
                    <div>
                        <label class="label">Tesis adı <span class="text-rose-500">*</span></label>
                        <input name="name" value="{{ $facility->name }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Bağlı tüzel kişilik</label>
                        <input name="legal_entity" value="{{ $facility->legal_entity }}" class="input">
                    </div>
                    <div>
                        <label class="label">Adres</label>
                        <input name="address" value="{{ $facility->address }}" class="input">
                    </div>
                    <div>
                        <label class="label">İl</label>
                        <input name="city" value="{{ $facility->city }}" class="input">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" class="checkbox" @checked($facility->is_active)> Aktif (yeni kayıtlarda seçilebilir)
                    </label>
                </div>
                <div class="card-footer">
                    <button type="button" class="btn btn-secondary" @click="$dispatch('close-modal', 'facility-{{ $facility->id }}')">İptal</button>
                    <button type="submit" class="btn btn-primary">Güncelle</button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-app-layout>
