@php
    $energy = $settings->energy ?? [];
    $notes = $settings->category_notes ?? [];
    $p = $preview;
    $t = fn ($kg) => number_format($kg, 2, ',', '.');
    $pct = fn ($v, $d = 1) => '%'.number_format($v, $d, ',', '.');
    $statusLabels = __('report.basis.cat_status', [], 'tr');
    $levelLabels = __('report.method.q_levels', [], 'tr');
    $repeaters = [
        'certs' => old('energy.certificates', $energy['certificates'] ?? []) ?: [],
        'metrics' => old('intensity_metrics', $settings->intensity_metrics ?? []) ?: [],
    ];
@endphp
<x-app-layout title="Envanter Ayarları">
    <x-page-header title="Envanter ayarları · {{ $year }}" description="ISO 14064-1 önemlilik değerlendirmesi, kategori gerekçeleri, yenilenebilir enerji ve yoğunluk göstergeleri. Bu bilgiler rapor oluşturulurken dondurulur.">
        <x-slot:actions>
            <form method="GET" action="{{ route('company.inventory.edit') }}">
                <select name="year" class="select w-32" onchange="this.form.submit()">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('company.emissions.index', ['year' => $year]) }}" class="btn btn-secondary"><x-icon name="flame" class="size-4" /> Kaynaklar</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('company.inventory.update', $year) }}" class="space-y-6 lg:col-span-2" x-data="inventorySettings(@js($repeaters))">
            @csrf @method('PUT')

            {{-- Materiality --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Önemlilik eşiği</h2>
                        <p class="card-subtitle">Dolaylı emisyonlar (Kategori 3–6) büyükten küçüğe sıralanır; kümülatif olarak %(100 − eşik) içinde kalanlar önemli kabul edilir.</p>
                    </div>
                </div>
                <div class="card-body grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label" for="materiality_threshold">Eşik (%)</label>
                        <input id="materiality_threshold" name="materiality_threshold" type="number" step="0.5" min="0" max="50" value="{{ old('materiality_threshold', $settings->materiality_threshold) }}" class="input">
                        @error('materiality_threshold') <p class="field-error">{{ $message }}</p> @enderror
                        <p class="help">Genel uygulama %5'tir.</p>
                    </div>
                    <div class="sm:col-span-2 rounded-xl bg-slate-50 p-4 text-sm ring-1 ring-slate-200">
                        <p class="font-medium text-slate-900">{{ collect($p['materiality']['items'])->where('significant', true)->count() }} / {{ count($p['materiality']['items']) }} dolaylı kaynak önemli</p>
                        <p class="mt-1 text-slate-600">Önemli: {{ $t($p['materiality']['significant_t']) }} t · Önemsiz: {{ $t($p['materiality']['insignificant_t']) }} t</p>
                    </div>
                </div>
            </section>

            {{-- Category coverage --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Kategori kapsamı ve gerekçeler</h2>
                        <p class="card-subtitle">Kaynağı olmayan her ISO 14064-1 alt kategorisi için durum ve gerekçe girin. Bunlar raporun 3.2 bölümünde yer alır.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th class="w-14">Kod</th><th>Kategori</th><th class="w-48">Durum</th><th>Gerekçe</th></tr></thead>
                        <tbody>
                            @foreach ($p['status'] as $code => $c)
                                @php $meta = config('ghg.iso_categories')[$code]; @endphp
                                <tr>
                                    <td class="font-medium text-slate-500">{{ $code }}</td>
                                    <td class="text-sm">{{ $meta['tr'] }} <span class="text-xs text-slate-400">· Kapsam {{ $meta['scope'] }}</span></td>
                                    @if ($c['status'] === 'included')
                                        <td><span class="badge badge-green">Dahil · {{ $c['count'] }} kaynak</span></td>
                                        <td class="text-sm text-slate-500 tabular-nums">{{ $t($c['t']) }} tCO₂e</td>
                                    @else
                                        <td>
                                            <select name="category_notes[{{ $code }}][status]" class="select">
                                                <option value="">{{ $statusLabels['no_source'] }}</option>
                                                @foreach (\App\Models\InventoryYear::EXCLUSION_STATUSES as $s)
                                                    <option value="{{ $s }}" @selected(old("category_notes.$code.status", $notes[$code]['status'] ?? null) === $s)>{{ $statusLabels[$s] }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><input name="category_notes[{{ $code }}][reason]" value="{{ old("category_notes.$code.reason", $notes[$code]['reason'] ?? '') }}" class="input" placeholder="Örn. Kuruluşta bu faaliyet yoktur"></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Energy --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Yenilenebilir enerji ve piyasa bazlı Kapsam 2</h2>
                        <p class="card-subtitle">Çatı GES gibi yerinde üretim ve YEK-G / I-REC sertifikaları. Sertifikalı tüketim piyasa bazlı Kapsam 2'de sıfır emisyonla hesaplanır.</p>
                    </div>
                </div>
                <div class="card-body space-y-5">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="label">Yerinde üretim (kWh)</label>
                            <input name="energy[solar_generated_kwh]" type="number" step="1" min="0" value="{{ old('energy.solar_generated_kwh', $energy['solar_generated_kwh'] ?? '') }}" class="input">
                        </div>
                        <div>
                            <label class="label">Öz tüketim (kWh)</label>
                            <input name="energy[solar_self_consumed_kwh]" type="number" step="1" min="0" value="{{ old('energy.solar_self_consumed_kwh', $energy['solar_self_consumed_kwh'] ?? '') }}" class="input">
                            @error('energy.solar_self_consumed_kwh') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label">Şebekeye verilen (kWh)</label>
                            <input name="energy[grid_export_kwh]" type="number" step="1" min="0" value="{{ old('energy.grid_export_kwh', $energy['grid_export_kwh'] ?? '') }}" class="input">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="label">Kalıntı karışım faktörü (kg CO₂e/kWh)</label>
                            <input name="energy[residual_mix_factor]" type="number" step="0.0001" min="0" value="{{ old('energy.residual_mix_factor', $energy['residual_mix_factor'] ?? '') }}" class="input sm:w-64" placeholder="Boşsa şebeke ortalaması">
                            <p class="help">Türkiye için resmî kalıntı karışım faktörü yayımlanmadığından boş bırakılırsa ortalama şebeke faktörü kullanılır.</p>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-slate-700">Sözleşmeye dayalı araçlar (sertifikalar)</p>
                            <button type="button" class="btn btn-ghost btn-sm" @click="certs.push({ type: 'YEK-G', kwh: '', reference: '' })"><x-icon name="plus" class="size-4" /> Sertifika ekle</button>
                        </div>
                        <p class="text-sm text-slate-500" x-show="!certs.length">Sertifika eklenmedi.</p>
                        <div class="mt-2 space-y-2">
                            <template x-for="(c, i) in certs" :key="i">
                                <div class="grid gap-2 sm:grid-cols-[10rem_10rem_1fr_auto]">
                                    <select :name="`energy[certificates][${i}][type]`" x-model="c.type" class="select">
                                        @foreach (config('ghg.certificate_types') as $k => $label)
                                            <option value="{{ $k }}">{{ $k }}</option>
                                        @endforeach
                                    </select>
                                    <input :name="`energy[certificates][${i}][kwh]`" x-model="c.kwh" type="number" min="0" step="1" class="input" placeholder="kWh">
                                    <input :name="`energy[certificates][${i}][reference]`" x-model="c.reference" class="input" placeholder="Belge no / EPİAŞ referansı">
                                    <button type="button" class="btn-icon hover:bg-rose-50 hover:text-rose-600" @click="certs.splice(i, 1)"><x-icon name="trash-2" class="size-4" /></button>
                                </div>
                            </template>
                        </div>
                        @error('energy.certificates.*') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Intensity --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Yoğunluk göstergeleri</h2>
                        <p class="card-subtitle">Çalışan ve hasılat başına yoğunluk kurum profilinden hesaplanır. Üretim (ton), alan (m²) gibi ek paydalar ekleyebilirsiniz.</p>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm" @click="metrics.push({ name: '', unit: '', value: '' })"><x-icon name="plus" class="size-4" /> Gösterge ekle</button>
                </div>
                <div class="card-body space-y-2">
                    <p class="text-sm text-slate-500" x-show="!metrics.length">Ek gösterge yok.</p>
                    <template x-for="(m, i) in metrics" :key="i">
                        <div class="grid gap-2 sm:grid-cols-[1fr_8rem_10rem_auto]">
                            <input :name="`intensity_metrics[${i}][name]`" x-model="m.name" class="input" placeholder="Örn. Üretim başına">
                            <input :name="`intensity_metrics[${i}][unit]`" x-model="m.unit" class="input" placeholder="ton, m², adet">
                            <input :name="`intensity_metrics[${i}][value]`" x-model="m.value" type="number" step="any" min="0" class="input" placeholder="Değer">
                            <button type="button" class="btn-icon hover:bg-rose-50 hover:text-rose-600" @click="metrics.splice(i, 1)"><x-icon name="trash-2" class="size-4" /></button>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Explanations --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Açıklamalar</h2>
                        <p class="card-subtitle">ISO 14064-1 Madde 9.3.1 gereği önceki yıla göre önemli değişimlerin nedenleri raporda açıklanmalıdır.</p>
                    </div>
                </div>
                <div class="card-body grid gap-4">
                    <x-form.textarea name="change_explanation" label="Önemli değişimlerin açıklaması" :value="$settings->change_explanation" rows="4" placeholder="Örn. Yeni deponun devreye girmesiyle lojistik emisyonları arttı; LED dönüşümüyle elektrik tüketimi azaldı." />
                    <x-form.textarea name="notes" label="Dahili notlar" :value="$settings->notes" rows="2" help="Rapora yansımaz." />
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><x-icon name="save" class="size-4" /> Kaydet</button>
                </div>
            </section>
        </form>

        {{-- Live preview --}}
        <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <div class="card overflow-hidden">
                <div class="bg-slate-950 p-5 text-white">
                    <p class="text-xs font-medium text-slate-400">{{ $year }} toplam emisyon (konum bazlı)</p>
                    <p class="mt-1 text-3xl font-semibold tabular-nums">{{ $t($p['totals']['total']) }} <span class="text-sm font-medium text-slate-400">tCO₂e</span></p>
                </div>
                <dl class="divide-y divide-slate-100 p-5">
                    @foreach ([1, 2, 3] as $s)
                        <div class="dl-row"><dt>Kapsam {{ $s }}</dt><dd class="tabular-nums">{{ $t($p['totals']['scopes'][$s]) }} t</dd></div>
                    @endforeach
                    <div class="dl-row"><dt>Kapsam 2 (piyasa bazlı)</dt><dd class="font-semibold tabular-nums">{{ $t($p['energy']['scope2_market']) }} t</dd></div>
                    <div class="dl-row"><dt>Yenilenebilir elektrik payı</dt><dd class="tabular-nums">{{ $pct($p['energy']['renewable_share']) }}</dd></div>
                    <div class="dl-row"><dt>Şebeke faktörü</dt><dd class="tabular-nums">{{ number_format($p['energy']['grid_factor'], 4, ',', '.') }} kg/kWh</dd></div>
                </dl>
            </div>

            <div class="card p-5">
                <p class="text-sm font-semibold text-slate-900">Sayısal belirsizlik (IPCC Yaklaşım 1)</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums">±{{ $pct($p['uncertainty']['total']['u']) }}</p>
                <span class="badge mt-1 {{ ['high' => 'badge-green', 'good' => 'badge-green', 'fair' => 'badge-amber', 'poor' => 'badge-red'][$p['uncertainty']['level']] ?? 'badge-slate' }}">{{ $levelLabels[$p['uncertainty']['level']] }}</span>
                <dl class="mt-3 divide-y divide-slate-100">
                    <div class="dl-row"><dt>Kategori 1–2</dt><dd class="tabular-nums">±{{ $pct($p['uncertainty']['direct']['u']) }}</dd></div>
                    <div class="dl-row"><dt>Kategori 3–6</dt><dd class="tabular-nums">±{{ $pct($p['uncertainty']['indirect']['u']) }}</dd></div>
                </dl>
                @php $topU = collect($p['uncertainty']['rows'])->sortByDesc(fn ($r) => $r['t'] * $r['combined_u'])->take(3); @endphp
                @if ($topU->isNotEmpty())
                    <p class="mt-3 text-xs font-medium text-slate-500">Belirsizliğe en çok katkı verenler</p>
                    <ul class="mt-1 space-y-1 text-xs text-slate-600">
                        @foreach ($topU as $r)<li>{{ $r['name'] }} · ±{{ $pct($r['combined_u'], 0) }}</li>@endforeach
                    </ul>
                @endif
            </div>

            @if (count($p['materiality']['items']))
                <div class="card p-5">
                    <p class="text-sm font-semibold text-slate-900">Dolaylı emisyon önemlilik sıralaması</p>
                    <ul class="mt-3 space-y-2">
                        @foreach ($p['materiality']['items'] as $item)
                            <li class="flex items-center justify-between gap-3 text-xs">
                                <span class="min-w-0 truncate {{ $item['significant'] ? 'text-slate-800' : 'text-slate-400' }}">{{ $item['iso'] }} · {{ $item['name'] }}</span>
                                <span class="shrink-0 tabular-nums {{ $item['significant'] ? 'font-semibold text-emerald-700' : 'text-slate-400' }}">{{ $pct($item['cumulative']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($p['intensity'])
                <div class="card p-5">
                    <p class="text-sm font-semibold text-slate-900">Yoğunluk</p>
                    <dl class="mt-2 divide-y divide-slate-100">
                        @foreach ($p['intensity'] as $m)
                            <div class="dl-row"><dt>{{ $m['name'] }}</dt><dd class="tabular-nums">{{ number_format($m['intensity'], 4, ',', '.') }} t/{{ $m['unit'] }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </aside>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('inventorySettings', (initial) => ({
                    certs: Object.values(initial.certs),
                    metrics: Object.values(initial.metrics),
                }));
            });
        </script>
    @endpush
</x-app-layout>
