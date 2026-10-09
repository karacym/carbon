<x-app-layout title="Emisyon Kaynakları">
    <x-page-header title="Emisyon kaynakları" description="{{ $year }} yılı sera gazı envanteriniz. Tüm değerler kg CO₂e olarak hesaplanır, ton olarak gösterilir.">
        <x-slot:actions>
            <a href="{{ route('company.inventory.edit', ['year' => $year]) }}" class="btn btn-secondary"><x-icon name="sliders-horizontal" class="size-4" /> Envanter Ayarları</a>
            <a href="{{ route('company.emissions.import') }}" class="btn btn-secondary"><x-icon name="file-spreadsheet" class="size-4" /> Excel'den Aktar</a>
            <a href="{{ route('company.emissions.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Yeni Kaynak</a>
        </x-slot:actions>
    </x-page-header>

    @if ($sourcesWithRequests->isNotEmpty())
        <div class="mb-6 rounded-xl bg-amber-50 ring-1 ring-amber-200">
            <div class="flex items-center gap-3 border-b border-amber-200/70 px-5 py-3.5">
                <x-icon name="file-warning" class="size-5 text-amber-600" />
                <p class="text-sm font-semibold text-amber-900">Doğrulayıcı {{ $sourcesWithRequests->count() }} kaynak için ek belge talep etti</p>
            </div>
            <ul class="divide-y divide-amber-200/60">
                @foreach ($sourcesWithRequests as $req)
                    @php
                        $lastRequest = trim(str($req->document_notes)->afterLast('BELGE TALEBİ'));
                        $lastRequest = trim(preg_replace('/^\([^)]*\):?/', '', $lastRequest));
                    @endphp
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-slate-900">{{ $req->category }}</p>
                            <p class="mt-1 text-xs whitespace-pre-line text-amber-900/80">{{ str($lastRequest)->limit(240) }}</p>
                        </div>
                        <button type="button" class="btn btn-dark btn-sm" @click="$dispatch('open-documents', {{ $req->id }})"><x-icon name="upload" class="size-4" /> Belge Yükle</button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-medium text-slate-500">Toplam · {{ $summary['count'] }} kaynak</p>
            <p class="mt-1 text-xl font-semibold tabular-nums">{{ tco2($summary['total']) }} <span class="text-xs font-medium text-slate-400">tCO₂e</span></p>
        </div>
        @foreach ([['1', 'bg-orange-500'], ['2', 'bg-sky-500'], ['3', 'bg-violet-500']] as [$s, $dot])
            <a href="{{ route('company.emissions.index', ['year' => $year, 'scope' => $s]) }}" @class(['card p-4 transition hover:ring-slate-300', 'ring-2 ring-slate-900' => request('scope') == $s])>
                <p class="flex items-center gap-1.5 text-xs font-medium text-slate-500"><span class="scope-dot {{ $dot }}"></span> Kapsam {{ $s }}</p>
                <p class="mt-1 text-xl font-semibold tabular-nums">{{ tco2($summary['scope'.$s]) }} <span class="text-xs font-medium text-slate-400">tCO₂e</span></p>
            </a>
        @endforeach
    </div>

    <div class="card">
        <x-filter-bar :action="route('company.emissions.index')" placeholder="Kategori veya açıklama ara...">
            <select name="year" class="select sm:w-32">
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
                @endforeach
            </select>
            <select name="scope" class="select sm:w-40">
                <option value="">Tüm kapsamlar</option>
                @foreach (['1', '2', '3'] as $s)
                    <option value="{{ $s }}" @selected(request('scope') == $s)>Kapsam {{ $s }}</option>
                @endforeach
            </select>
            <select name="iso" class="select sm:w-44">
                <option value="">Tüm ISO kategorileri</option>
                @foreach (config('ghg.iso_groups') as $g => $label)
                    <option value="{{ $g }}" @selected(request('iso') == $g)>Kategori {{ $g }}</option>
                @endforeach
            </select>
            @if ($facilities->isNotEmpty())
                <select name="facility" class="select sm:w-44">
                    <option value="">Tüm tesisler</option>
                    @foreach ($facilities as $f)
                        <option value="{{ $f->id }}" @selected(request('facility') == $f->id)>{{ $f->name }}</option>
                    @endforeach
                </select>
            @endif
            <select name="status" class="select sm:w-40">
                <option value="">Tüm durumlar</option>
                @foreach (['draft' => 'Taslak', 'locked' => 'Kilitli', 'verified' => 'Doğrulanmış'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') == $k)>{{ $v }}</option>
                @endforeach
            </select>
        </x-filter-bar>

        @if ($sources->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kaynak</th>
                            <th>Dönem</th>
                            <th class="text-right">Miktar</th>
                            <th class="text-right">Faktör</th>
                            <th class="text-right">Emisyon</th>
                            <th>Belgeler</th>
                            <th>Durum</th>
                            <th class="text-right">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sources as $source)
                            @php
                                $docCount = $source->supporting_documents ? count($source->supporting_documents) : 0;
                                $dot = ['1' => 'bg-orange-500', '2' => 'bg-sky-500', '3' => 'bg-violet-500'][$source->scope] ?? 'bg-slate-400';
                            @endphp
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="scope-dot {{ $dot }}" title="Kapsam {{ $source->scope }}"></span>
                                        <div class="min-w-0">
                                            <p class="font-medium text-slate-900">{{ $source->name }}</p>
                                            <p class="max-w-sm truncate text-xs text-slate-500">
                                                @if ($source->iso_category)<span class="font-medium text-slate-600">ISO {{ $source->iso_category }}</span> · @endif
                                                Kapsam {{ $source->scope }}
                                                @if ($source->facility) · {{ $source->facility->name }}@endif
                                                @if ($source->description) · {{ $source->description }}@endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">{{ $source->period_display }}</td>
                                <td class="text-right whitespace-nowrap tabular-nums">{{ num_tr($source->amount) }} <span class="text-xs text-slate-400">{{ $source->unit }}</span></td>
                                <td class="text-right text-xs whitespace-nowrap text-slate-500 tabular-nums">{{ num_tr($source->emission_factor, 4) }}</td>
                                <td class="text-right font-semibold whitespace-nowrap tabular-nums">{{ tco2($source->total_emission, 3) }} t</td>
                                <td>
                                    <button type="button" @click="$dispatch('open-documents', {{ $source->id }})" @class([
                                        'badge cursor-pointer',
                                        'badge-green' => $source->documents_verified,
                                        'badge-blue' => ! $source->documents_verified && $docCount > 0,
                                        'badge-amber' => $docCount === 0,
                                    ])>
                                        <x-icon :name="$source->documents_verified ? 'badge-check' : ($docCount ? 'paperclip' : 'circle-alert')" class="size-3" />
                                        {{ $source->documents_verified ? 'Onaylı' : ($docCount ? $docCount.' belge' : 'Belge yok') }}
                                    </button>
                                </td>
                                <td><span class="badge {{ ['draft' => 'badge-slate', 'locked' => 'badge-blue', 'verified' => 'badge-green'][$source->status] ?? 'badge-slate' }}">{{ $source->status_display }}</span></td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($source->isEditable())
                                        <a href="{{ route('company.emissions.edit', $source) }}" class="btn-icon" title="Düzenle"><x-icon name="pencil" class="size-4" /></a>
                                        <form method="POST" action="{{ route('company.emissions.destroy', $source) }}" class="inline" onsubmit="return confirm('Bu emisyon kaynağını silmek istediğinize emin misiniz?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-icon hover:bg-rose-50 hover:text-rose-600" title="Sil"><x-icon name="trash-2" class="size-4" /></button>
                                        </form>
                                    @else
                                        <span class="btn-icon cursor-help" title="{{ $source->getLockStatusMessage() }}"><x-icon name="lock" class="size-4" /></span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $sources->links() }}
        @else
            <x-empty-state icon="flame" title="Bu filtrelerle kayıt bulunamadı" description="{{ $year }} yılı için emisyon kaynağı ekleyerek envanterinizi oluşturmaya başlayın.">
                <a href="{{ route('company.emissions.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Kaynak Ekle</a>
            </x-empty-state>
        @endif
    </div>

    @php
        $docPayload = $sources->getCollection()->concat($sourcesWithRequests)->unique('id')->mapWithKeys(fn ($s) => [$s->id => [
            'id' => $s->id,
            'category' => $s->category,
            'locked' => ! $s->isEditable() && $s->is_locked,
            'documents' => collect($s->supporting_documents ?? [])->values()->map(fn ($d, $i) => [
                'index' => $i,
                'name' => $d['name'] ?? $d['original_name'] ?? 'Belge',
                'size' => isset($d['size']) ? round($d['size'] / 1024).' KB' : '',
                'date' => isset($d['uploaded_at']) ? \Illuminate\Support\Carbon::parse($d['uploaded_at'])->format('d.m.Y') : '',
                'url' => route('company.emissions.documents.show', [$s->id, $i]),
            ]),
        ]]);
    @endphp

    <div x-data="documentManager(@js($docPayload))" @open-documents.window="open($event.detail)">
        <x-modal name="documents" max-width="2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Kanıt belgeleri</h3>
                    <p class="text-sm text-slate-500" x-text="source?.category"></p>
                </div>
                <button type="button" class="btn-icon" @click="$dispatch('close-modal', 'documents')"><x-icon name="x" class="size-4" /></button>
            </div>

            <div class="max-h-[70vh] space-y-5 overflow-y-auto p-5">
                <div>
                    <p class="text-sm font-medium text-slate-700">Yüklü belgeler</p>
                    <template x-if="!source?.documents.length">
                        <p class="mt-2 rounded-lg bg-slate-50 p-4 text-center text-sm text-slate-500">Bu kaynak için henüz belge yüklenmemiş.</p>
                    </template>
                    <ul class="mt-2 divide-y divide-slate-100 rounded-lg ring-1 ring-slate-200" x-show="source?.documents.length">
                        <template x-for="doc in source?.documents" :key="doc.index">
                            <li class="flex items-center gap-3 px-4 py-3">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="file" class="size-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium" x-text="doc.name"></p>
                                    <p class="text-xs text-slate-500" x-text="[doc.size, doc.date].filter(Boolean).join(' · ')"></p>
                                </div>
                                <a :href="doc.url" target="_blank" class="btn-icon" title="Görüntüle"><x-icon name="eye" class="size-4" /></a>
                                <button type="button" x-show="!source.locked" @click="remove(doc)" class="btn-icon hover:bg-rose-50 hover:text-rose-600" title="Sil"><x-icon name="trash-2" class="size-4" /></button>
                            </li>
                        </template>
                    </ul>
                </div>

                <form @submit.prevent="upload($event.target)" class="space-y-4 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                    <p class="text-sm font-medium text-slate-700">Yeni belge yükle</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Belge tipi</label>
                            <select name="document_type" class="select">
                                @foreach (['invoice' => 'Fatura', 'receipt' => 'Fiş', 'waybill' => 'İrsaliye', 'production_record' => 'Üretim kaydı', 'travel_form' => 'Seyahat formu', 'waste_record' => 'Atık kaydı', 'other' => 'Diğer'] as $k => $v)
                                    <option value="{{ $k }}">{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Dosyalar</label>
                            <input type="file" name="documents[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 file:ring-1 file:ring-slate-300 hover:file:bg-slate-50">
                        </div>
                    </div>
                    <div>
                        <label class="label">Not (opsiyonel)</label>
                        <textarea name="document_notes" rows="2" class="textarea" placeholder="Belgeler hakkında açıklama"></textarea>
                    </div>
                    <p class="text-xs text-slate-500">PDF, JPG, PNG veya Excel · dosya başına en fazla 10 MB</p>
                    <p x-show="error" x-text="error" class="field-error"></p>
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary" :disabled="busy">
                            <span x-show="!busy"><x-icon name="upload" class="size-4" /></span>
                            <span x-show="busy" x-cloak><x-icon name="loader-circle" class="size-4 animate-spin" /></span>
                            Yükle
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('documentManager', (sources) => ({
                    sources,
                    source: null,
                    busy: false,
                    error: null,
                    open(id) {
                        this.source = this.sources[id] ?? null;
                        this.error = null;
                        this.$dispatch('open-modal', 'documents');
                    },
                    async upload(form) {
                        this.busy = true;
                        this.error = null;
                        try {
                            const { data } = await window.axios.post(`{{ url('company/emissions') }}/${this.source.id}/documents`, new FormData(form));
                            if (data.success) return window.location.reload();
                            this.error = data.message;
                        } catch (e) {
                            this.error = e.response?.data?.message ?? 'Belge yüklenemedi. Lütfen tekrar deneyin.';
                        } finally {
                            this.busy = false;
                        }
                    },
                    async remove(doc) {
                        if (!confirm(`"${doc.name}" silinsin mi?`)) return;
                        try {
                            await window.axios.delete(`{{ url('company/emissions') }}/${this.source.id}/documents/${doc.index}`);
                            window.location.reload();
                        } catch (e) {
                            alert(e.response?.data?.message ?? 'Belge silinemedi.');
                        }
                    },
                }));
            });
        </script>
    @endpush
</x-app-layout>
