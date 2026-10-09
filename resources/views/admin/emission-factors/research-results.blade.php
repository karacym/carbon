@php
    $flat = collect($allData)->flatMap(fn ($factors, $sourceId) => collect($factors)->map(fn ($f) => $f + ['_source' => $sourceId]))->values();
@endphp
<x-app-layout title="Referans Faktörler">
    <x-page-header title="Referans faktörler" description="Kütüphanenize eklemek istediğiniz faktörleri seçin. Aynı değerdeki mevcut kayıtlar atlanır." :back="route('admin.emission-factors.research')" />

    <div x-data="researchResults(@js($flat))" class="card">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-3 sm:flex-row sm:items-center">
            <div class="flex flex-wrap gap-2">
                <button type="button" class="tab" :class="filter === '' && 'tab-active'" @click="filter = ''">Tümü <span class="ml-1 text-slate-400" x-text="rows.length"></span></button>
                @foreach (array_keys($allData) as $sourceId)
                    @if (count($allData[$sourceId]))
                        <button type="button" class="tab" :class="filter === '{{ $sourceId }}' && 'tab-active'" @click="filter = '{{ $sourceId }}'">{{ strtoupper($sourceId) }} <span class="ml-1 text-slate-400">{{ count($allData[$sourceId]) }}</span></button>
                    @endif
                @endforeach
            </div>
            <div class="flex items-center gap-2 sm:ml-auto">
                <button type="button" class="btn btn-ghost btn-sm" @click="toggleVisible()">Görünenleri seç</button>
                <button type="button" class="btn btn-primary" :disabled="!selected.length || saving" @click="save()">
                    <span x-show="saving" x-cloak><x-icon name="loader-circle" class="size-4 animate-spin" /></span>
                    <span x-show="!saving"><x-icon name="plus" class="size-4" /></span>
                    <span x-text="`Seçilenleri ekle (${selected.length})`"></span>
                </button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th class="w-10"></th><th>Kaynak</th><th>Kategori</th><th>Birim</th><th class="text-right">Faktör</th><th>Yıl</th><th>Seviye</th><th>Referans</th></tr></thead>
                <tbody>
                    <template x-for="row in visible" :key="row._i">
                        <tr class="cursor-pointer" @click="toggle(row._i)">
                            <td><input type="checkbox" class="checkbox" :checked="selected.includes(row._i)" @click.stop="toggle(row._i)"></td>
                            <td><span class="badge badge-slate" x-text="row._source.toUpperCase()"></span></td>
                            <td><p class="font-medium text-slate-900" x-text="row.category"></p><p class="text-xs text-slate-500" x-text="row.subcategory"></p></td>
                            <td x-text="row.unit"></td>
                            <td class="text-right font-semibold tabular-nums" x-text="Number(row.factor).toLocaleString('tr-TR', { maximumFractionDigits: 6 })"></td>
                            <td x-text="row.year"></td>
                            <td class="text-xs" x-text="row.tier ?? '—'"></td>
                            <td class="max-w-xs truncate text-xs text-slate-500" x-text="row.reference ?? '—'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('researchResults', (data) => ({
                    rows: data.map((r, i) => ({ ...r, _i: i })),
                    filter: '',
                    selected: [],
                    saving: false,
                    get visible() {
                        return this.filter ? this.rows.filter((r) => r._source === this.filter) : this.rows;
                    },
                    toggle(i) {
                        this.selected = this.selected.includes(i) ? this.selected.filter((s) => s !== i) : [...this.selected, i];
                    },
                    toggleVisible() {
                        const ids = this.visible.map((r) => r._i);
                        const all = ids.every((i) => this.selected.includes(i));
                        this.selected = all ? this.selected.filter((i) => !ids.includes(i)) : [...new Set([...this.selected, ...ids])];
                    },
                    async save() {
                        this.saving = true;
                        try {
                            const factors = this.rows.filter((r) => this.selected.includes(r._i)).map(({ _i, _source, ...f }) => f);
                            const { data } = await window.axios.post(@js(route('admin.emission-factors.research.save-selected')), { factors });
                            alert(data.message);
                            window.location.href = @js(route('admin.emission-factors.index'));
                        } catch (e) {
                            alert(e.response?.data?.message ?? 'Kaydetme sırasında bir hata oluştu.');
                        } finally {
                            this.saving = false;
                        }
                    },
                }));
            });
        </script>
    @endpush
</x-app-layout>
