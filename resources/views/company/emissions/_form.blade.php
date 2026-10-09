@php
    /** @var \App\Models\EmissionSource|null $emission */
    $emission = $emission ?? null;
    $factor = $emission?->emissionFactor;
    $inputs = $emission?->calculation_inputs ?? [];
    $custom = (bool) old('use_custom_factor', $emission && ! $emission->emission_factor_id && $emission->custom_factor_source);

    $isoMeta = collect(config('ghg.iso_categories'))->map(fn ($c, $code) => [
        'scope' => $c['scope'],
        'scope3' => $c['scope3'],
        'label' => $code.' · '.$c['tr'],
    ]);
    $scope3Labels = __('report.emissions.scope3', [], 'tr');
    $dataSources = collect(config('ghg.data_sources'))->map(fn ($d) => ['label' => $d['tr'], 'u' => $d['uncertainty']]);

    $initial = [
        'year' => (int) old('year', $emission?->year ?? date('Y')),
        'periodType' => old('period_type', $emission?->period_type ?? 'annual'),
        'quarter' => old('period_type', $emission?->period_type) === 'quarterly' ? old('period_value', $emission?->period_value ?? 'Q1') : 'Q1',
        'month' => old('period_type', $emission?->period_type) === 'monthly' ? (string) old('period_value', $emission?->period_value ?? date('n')) : (string) date('n'),
        'category' => old('category', $factor?->category ?? $emission?->category ?? ''),
        'subcategory' => old('subcategory', $factor?->subcategory ?? $emission?->subcategory ?? ''),
        'amount' => old('amount', $emission?->amount ?? ''),
        'factor' => $factor ? \App\Http\Controllers\Company\EmissionSourceController::factorPayload($factor) : null,
        'iso' => old('iso_category', $emission?->iso_category ?? ''),
        'isoTouched' => (bool) old('iso_category', $emission?->iso_category),
        'scope3' => (string) old('scope3_category', $emission?->scope3_category ?? ''),
        'dataSource' => old('data_source', $emission?->data_source ?? ''),
        'custom' => $custom,
        'customFactor' => old('custom_factor', $custom ? (float) $emission?->emission_factor : ''),
        'customUnit' => old('custom_unit', $custom ? $emission?->unit : ''),
        'refMethod' => old('refrigerant_method', $inputs['method'] ?? ''),
        'chargeKg' => old('charge_kg', $inputs['charge_kg'] ?? ''),
        'leakRate' => old('leak_rate', $inputs['leak_rate'] ?? ''),
        'rechargedKg' => old('recharged_kg', $inputs['recharged_kg'] ?? ''),
        'isoMeta' => $isoMeta,
        'dataSources' => $dataSources,
    ];
    $disabled = $emission && ! $emission->isEditable();
@endphp

<div class="grid gap-6 lg:grid-cols-3" x-data="emissionForm(@js($initial))">
    <div class="space-y-6 lg:col-span-2">
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">1. Raporlama dönemi</h2>
                    <p class="card-subtitle">Yıllık girilen veriler çeyreklik ve aylık raporlarda da kullanılır.</p>
                </div>
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label" for="year">Yıl</label>
                    <select id="year" name="year" x-model.number="year" @change="refreshFactor()" class="select" @disabled($disabled)>
                        @for ($y = date('Y') + 1; $y >= 2015; $y--)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                    @error('year') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="period_type">Dönem tipi</label>
                    <select id="period_type" name="period_type" x-model="periodType" class="select" @disabled($disabled)>
                        <option value="annual">Yıllık</option>
                        <option value="quarterly">Çeyreklik</option>
                        <option value="monthly">Aylık</option>
                    </select>
                </div>
                <div x-show="periodType === 'quarterly'" x-cloak>
                    <label class="label" for="pv_q">Çeyrek</label>
                    <select id="pv_q" x-model="quarter" :name="periodType === 'quarterly' ? 'period_value' : null" class="select" @disabled($disabled)>
                        @foreach (['Q1' => '1. Çeyrek (Oca–Mar)', 'Q2' => '2. Çeyrek (Nis–Haz)', 'Q3' => '3. Çeyrek (Tem–Eyl)', 'Q4' => '4. Çeyrek (Eki–Ara)'] as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="periodType === 'monthly'" x-cloak>
                    <label class="label" for="pv_m">Ay</label>
                    <select id="pv_m" x-model="month" :name="periodType === 'monthly' ? 'period_value' : null" class="select" @disabled($disabled)>
                        @foreach (['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'] as $i => $m)
                            <option value="{{ $i + 1 }}">{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                @error('period_value') <p class="field-error sm:col-span-3">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">2. Emisyon kaynağı ve faaliyet verisi</h2>
                    <p class="card-subtitle">Kategori seçtiğinizde resmî emisyon faktörü ve ISO 14064-1 kategorisi otomatik yüklenir.</p>
                </div>
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="category">Faktör kategorisi <span class="text-rose-500">*</span></label>
                    <select id="category" name="category" x-model="category" @change="onCategory()" required class="select @error('category') input-error @enderror" @disabled($disabled)>
                        <option value="">Seçiniz</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                        @if ($emission && ! $categories->contains($initial['category']))
                            <option value="{{ $initial['category'] }}">{{ $initial['category'] }}</option>
                        @endif
                    </select>
                    @error('category') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div x-show="subcategories.length" x-cloak>
                    <label class="label" for="subcategory">Alt kategori / yakıt / gaz</label>
                    <select id="subcategory" name="subcategory" x-model="subcategory" @change="loadFactor()" class="select" @disabled($disabled)>
                        <option value="">Genel</option>
                        <template x-for="s in subcategories" :key="s"><option :value="s" x-text="s" :selected="s === subcategory"></option></template>
                    </select>
                </div>

                {{-- Refrigerant helper (ISO 1.4) --}}
                <div class="rounded-xl bg-sky-50 p-4 ring-1 ring-sky-200 sm:col-span-2" x-show="!custom && factor?.gas_type" x-cloak>
                    <p class="flex items-center gap-2 text-sm font-semibold text-sky-900"><x-icon name="snowflake" class="size-4" /> Soğutucu gaz kaçak hesabı · <span x-text="factor?.gas_type"></span> (GWP <span x-text="format(factor?.factor, 1)"></span>)</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div class="sm:col-span-3">
                            <div class="flex flex-wrap gap-4 text-sm">
                                <label class="flex items-center gap-2"><input type="radio" name="refrigerant_method" value="recharge" x-model="refMethod" class="radio" @disabled($disabled)> Yeniden doldurulan miktar (servis formu)</label>
                                <label class="flex items-center gap-2"><input type="radio" name="refrigerant_method" value="leak_rate" x-model="refMethod" class="radio" @disabled($disabled)> Kapasite × yıllık kaçak oranı</label>
                                <label class="flex items-center gap-2"><input type="radio" name="refrigerant_method" value="" x-model="refMethod" class="radio" @disabled($disabled)> Kaçan miktarı doğrudan gir</label>
                            </div>
                        </div>
                        <div x-show="refMethod === 'recharge'">
                            <label class="label" for="recharged_kg">Doldurulan gaz (kg)</label>
                            <input id="recharged_kg" name="recharged_kg" type="number" step="0.001" min="0" x-model="rechargedKg" class="input" @disabled($disabled)>
                        </div>
                        <div x-show="refMethod === 'leak_rate'">
                            <label class="label" for="charge_kg">Ekipman kapasitesi (kg)</label>
                            <input id="charge_kg" name="charge_kg" type="number" step="0.001" min="0" x-model="chargeKg" class="input" @disabled($disabled)>
                        </div>
                        <div x-show="refMethod === 'leak_rate'">
                            <label class="label" for="leak_rate">Yıllık kaçak oranı (%)</label>
                            <input id="leak_rate" name="leak_rate" type="number" step="0.1" min="0" max="100" x-model="leakRate" class="input" @disabled($disabled)>
                            <p class="help">Split klima %1–5, ticari soğutma %10–25 (IPCC 2006 Cilt 3 Tablo 7.9)</p>
                        </div>
                    </div>
                    @error('recharged_kg') <p class="field-error">{{ $message }}</p> @enderror
                    @error('charge_kg') <p class="field-error">{{ $message }}</p> @enderror
                    @error('leak_rate') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="label" for="amount">Tüketim / faaliyet miktarı <span class="text-rose-500">*</span></label>
                    <div class="flex rounded-lg shadow-xs">
                        <input id="amount" name="amount" type="number" step="0.001" min="0" x-model="amount" required placeholder="Örn. 15000"
                               :readonly="refrigerantActive" :class="refrigerantActive && 'bg-slate-50'"
                               class="input rounded-r-none shadow-none @error('amount') input-error @enderror" @disabled($disabled)>
                        <span class="inline-flex min-w-20 items-center justify-center rounded-r-lg border border-l-0 border-slate-300 bg-slate-50 px-3 text-sm font-medium text-slate-600" x-text="unit || 'birim'"></span>
                    </div>
                    @error('amount') <p class="field-error">{{ $message }}</p> @enderror
                    <p class="help" x-text="refrigerantActive ? 'Kaçan gaz miktarı yukarıdaki hesaplamadan otomatik bulunur.' : 'Faturadaki, sayaçtaki veya kayıttaki değeri girin.'"></p>
                </div>

                <x-form.textarea name="description" label="Açıklama" :value="$emission?->description" rows="2" class="sm:col-span-2" placeholder="Örn. Merkez ofis ısıtma, 34 ABC 123 plakalı araç" :disabled="$disabled" />

                <div class="sm:col-span-2">
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="hidden" name="use_custom_factor" value="0">
                        <input type="checkbox" name="use_custom_factor" value="1" x-model="custom" class="checkbox" @disabled($disabled)>
                        Tedarikçiye / tesise özgü emisyon faktörü kullan
                    </label>
                    <div class="mt-3 grid gap-3 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200 sm:grid-cols-3" x-show="custom" x-cloak>
                        <div>
                            <label class="label" for="custom_factor">Faktör (kg CO₂e / birim)</label>
                            <input id="custom_factor" name="custom_factor" type="number" step="0.000001" min="0" x-model="customFactor" class="input" @disabled($disabled)>
                            @error('custom_factor') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="custom_unit">Birim</label>
                            <input id="custom_unit" name="custom_unit" type="text" x-model="customUnit" class="input" placeholder="kWh, litre, ton-km…" @disabled($disabled)>
                            @error('custom_unit') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="custom_factor_source">Faktör kaynağı</label>
                            <input id="custom_factor_source" name="custom_factor_source" type="text" value="{{ old('custom_factor_source', $emission?->custom_factor_source) }}" class="input" placeholder="Örn. Tedarikçi EPD 2024" @disabled($disabled)>
                            @error('custom_factor_source') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">3. Sınıflandırma ve veri kalitesi</h2>
                    <p class="card-subtitle">ISO 14064-1 kategorisi, tesis ve veri kaynağı rapordaki önemlilik ve belirsizlik analizinde kullanılır.</p>
                </div>
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="iso_category">ISO 14064-1:2018 kategorisi <span class="text-rose-500">*</span></label>
                    <select id="iso_category" name="iso_category" x-model="iso" @change="isoTouched = true; syncScope3()" required class="select @error('iso_category') input-error @enderror" @disabled($disabled)>
                        <option value="">Seçiniz</option>
                        @foreach (config('ghg.iso_groups') as $group => $label)
                            <optgroup label="{{ $label['tr'] }}">
                                @foreach ($isoMeta->filter(fn ($m, $code) => (int) $code[0] === $group) as $code => $meta)
                                    <option value="{{ $code }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('iso_category') <p class="field-error">{{ $message }}</p> @enderror
                    <p class="help" x-show="factor?.iso_category && iso !== factor.iso_category" x-cloak>Faktörün önerdiği kategori: <button type="button" class="font-medium text-emerald-700 underline" @click="iso = factor.iso_category; syncScope3()" x-text="factor?.iso_category"></button></p>
                </div>

                <div x-show="isoScope === 3" x-cloak>
                    <label class="label" for="scope3_category">GHG Protocol Kapsam 3 kategorisi</label>
                    <select id="scope3_category" name="scope3_category" x-model="scope3" class="select" @disabled($disabled)>
                        <option value="">Otomatik</option>
                        @foreach ($scope3Labels as $no => $label)
                            <option value="{{ $no }}">{{ $no }}. {{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="facility_id">Tesis</label>
                    <select id="facility_id" name="facility_id" class="select" @disabled($disabled)>
                        <option value="">Kurum geneli / belirtilmemiş</option>
                        @foreach ($facilities as $f)
                            <option value="{{ $f->id }}" @selected((string) old('facility_id', $emission?->facility_id) === (string) $f->id)>{{ $f->name }}</option>
                        @endforeach
                    </select>
                    @if ($facilities->isEmpty())
                        <p class="help"><a href="{{ route('company.facilities.index') }}" class="font-medium text-emerald-700 underline">Tesis ekleyin</a> (opsiyonel)</p>
                    @endif
                </div>

                <div>
                    <label class="label" for="data_source">Faaliyet verisinin kaynağı</label>
                    <select id="data_source" name="data_source" x-model="dataSource" class="select" @disabled($disabled)>
                        <option value="">Belirtilmemiş (±%5)</option>
                        <template x-for="(d, key) in dataSources" :key="key">
                            <option :value="key" x-text="d.label + ' (±%' + d.u + ')'" :selected="key === dataSource"></option>
                        </template>
                    </select>
                </div>

                <details class="sm:col-span-2" @if ($errors->has('activity_uncertainty') || $errors->has('factor_uncertainty') || $emission?->activity_uncertainty !== null || $emission?->factor_uncertainty !== null) open @endif>
                    <summary class="cursor-pointer text-sm font-medium text-slate-600">Belirsizlik değerlerini elle gir (ileri düzey)</summary>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="activity_uncertainty">Faaliyet verisi belirsizliği (±%)</label>
                            <input id="activity_uncertainty" name="activity_uncertainty" type="number" step="0.1" min="0" max="500" value="{{ old('activity_uncertainty', $emission?->activity_uncertainty) }}" :placeholder="'Varsayılan: ' + defaultActivityU" class="input" @disabled($disabled)>
                        </div>
                        <div>
                            <label class="label" for="factor_uncertainty">Emisyon faktörü belirsizliği (±%)</label>
                            <input id="factor_uncertainty" name="factor_uncertainty" type="number" step="0.1" min="0" max="500" value="{{ old('factor_uncertainty', $emission?->factor_uncertainty) }}" :placeholder="'Varsayılan: ' + defaultFactorU" class="input" @disabled($disabled)>
                        </div>
                    </div>
                    <p class="help">Boş bırakılırsa veri kaynağına ve faktör setine göre IPCC 2006 varsayılanları kullanılır.</p>
                </details>
            </div>
        </section>

        <input type="hidden" name="emission_factor_id" :value="custom ? '' : (factor?.id ?? '')">
    </div>

    <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
        <div class="card overflow-hidden">
            <div class="bg-slate-950 p-5 text-white">
                <p class="text-xs font-medium text-slate-400">Hesaplanan emisyon</p>
                <p class="mt-1 text-3xl font-semibold tabular-nums"><span x-text="format(emissionKg / 1000, 3)">0</span> <span class="text-sm font-medium text-slate-400">tCO₂e</span></p>
                <p class="mt-2 text-xs text-slate-400" x-show="factorValue > 0 && amount > 0">
                    <span x-text="format(amount, 3)"></span> <span x-text="unit"></span> × <span x-text="format(factorValue, 4)"></span> = <span x-text="format(emissionKg, 2)"></span> kg CO₂e
                </p>
            </div>
            <div class="p-5">
                <template x-if="loading">
                    <p class="flex items-center gap-2 text-sm text-slate-500"><x-icon name="loader-circle" class="size-4 animate-spin" /> Faktör yükleniyor…</p>
                </template>
                <template x-if="!loading && error && !custom">
                    <p class="flex items-start gap-2 text-sm text-rose-600"><x-icon name="circle-alert" class="mt-0.5 size-4 shrink-0" /> <span x-text="error"></span></p>
                </template>
                <template x-if="!loading && !error && !factor && !custom">
                    <p class="text-sm text-slate-500">Kategori seçtiğinizde emisyon faktörü ve kaynağı burada görünür.</p>
                </template>
                <dl class="divide-y divide-slate-100" x-show="!loading && (factor || custom)">
                    <div class="dl-row" x-show="iso"><dt>ISO 14064-1</dt><dd x-text="iso"></dd></div>
                    <div class="dl-row" x-show="isoScope"><dt>GHG Protocol</dt><dd><span class="badge" :class="{ 1: 'badge-orange', 2: 'badge-blue', 3: 'badge-violet' }[isoScope]" x-text="'Kapsam ' + isoScope"></span></dd></div>
                    <template x-if="custom">
                        <div class="dl-row"><dt>Faktör</dt><dd>Kullanıcı tanımlı</dd></div>
                    </template>
                    <template x-if="!custom && factor">
                        <div>
                            <div class="dl-row"><dt>Faktör</dt><dd><span x-text="format(factor.factor, 4)"></span> kg/<span x-text="factor.unit"></span></dd></div>
                            <div class="dl-row"><dt>Kaynak</dt><dd x-text="factor.source"></dd></div>
                            <div class="dl-row" x-show="factor.source_year"><dt>Kaynak yılı</dt><dd x-text="factor.source_year"></dd></div>
                            <div class="dl-row" x-show="factor.tier"><dt>Tier</dt><dd x-text="'Tier ' + factor.tier"></dd></div>
                            <div class="pt-3 text-xs leading-relaxed text-slate-500" x-show="factor.description" x-text="factor.description"></div>
                        </div>
                    </template>
                </dl>
            </div>
        </div>

        <div class="flex gap-3">
            <a href="{{ route('company.emissions.index') }}" class="btn btn-secondary flex-1">İptal</a>
            @unless ($disabled)
                <button type="submit" class="btn btn-primary flex-1" :disabled="!canSubmit">
                    <x-icon name="check" class="size-4" /> {{ $emission ? 'Güncelle' : 'Kaydet' }}
                </button>
            @endunless
        </div>
    </aside>
</div>

@push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            const nf = (d) => new Intl.NumberFormat('tr-TR', { minimumFractionDigits: d, maximumFractionDigits: d });

            Alpine.data('emissionForm', (initial) => ({
                ...initial,
                subcategories: [],
                loading: false,
                error: null,
                get factorValue() {
                    return this.custom ? (parseFloat(this.customFactor) || 0) : (parseFloat(this.factor?.factor) || 0);
                },
                get unit() {
                    return this.custom ? this.customUnit : this.factor?.unit;
                },
                get refrigerantActive() {
                    return !this.custom && !!this.factor?.gas_type && !!this.refMethod;
                },
                get emissionKg() {
                    return (parseFloat(this.amount) || 0) * this.factorValue;
                },
                get isoScope() {
                    return this.isoMeta[this.iso]?.scope ?? null;
                },
                get defaultActivityU() {
                    return this.dataSources[this.dataSource]?.u ?? 5;
                },
                get defaultFactorU() {
                    if (this.custom) return 20;
                    return this.factor?.uncertainty ?? ({ 1: 5, 2: 10, 3: 20 }[this.factor?.tier] ?? 20);
                },
                get canSubmit() {
                    return !this.loading && !!this.iso && (this.custom ? (this.factorValue > 0 && !!this.customUnit) : !!this.factor);
                },
                format(v, d = 2) {
                    return nf(d).format(parseFloat(v) || 0);
                },
                async init() {
                    this.$watch('chargeKg', () => this.computeRefrigerant());
                    this.$watch('leakRate', () => this.computeRefrigerant());
                    this.$watch('rechargedKg', () => this.computeRefrigerant());
                    this.$watch('refMethod', () => this.computeRefrigerant());
                    if (this.category) {
                        await this.loadSubcategories();
                    }
                },
                computeRefrigerant() {
                    if (!this.refrigerantActive) return;
                    const v = this.refMethod === 'leak_rate'
                        ? (parseFloat(this.chargeKg) || 0) * (parseFloat(this.leakRate) || 0) / 100
                        : (parseFloat(this.rechargedKg) || 0);
                    this.amount = Math.round(v * 1000) / 1000;
                },
                syncScope3() {
                    if (this.isoScope !== 3) this.scope3 = '';
                },
                async onCategory() {
                    this.factor = null;
                    this.subcategory = '';
                    this.subcategories = [];
                    this.error = null;
                    if (!this.category) return;
                    await this.loadSubcategories();
                    await this.loadFactor();
                },
                async loadSubcategories() {
                    try {
                        const { data } = await window.axios.get(`{{ url('company/api/emission-factors/subcategories') }}/${encodeURIComponent(this.category)}`);
                        this.subcategories = data.success ? data.subcategories : [];
                    } catch (e) {
                        this.subcategories = [];
                    }
                },
                refreshFactor() {
                    if (this.category) this.loadFactor();
                },
                async loadFactor() {
                    this.loading = true;
                    this.error = null;
                    try {
                        const params = { category: this.category, year: this.year };
                        if (this.subcategory) params.subcategory = this.subcategory;
                        const { data } = await window.axios.get(`{{ route('company.api.emission-factors.details') }}`, { params });
                        this.factor = data.factor;
                        if (!this.isoTouched && this.factor?.iso_category) {
                            this.iso = this.factor.iso_category;
                            this.syncScope3();
                        }
                        if (!this.factor?.gas_type) this.refMethod = '';
                        this.computeRefrigerant();
                    } catch (e) {
                        this.factor = null;
                        this.error = e.response?.data?.message ?? 'Emisyon faktörü yüklenemedi.';
                    } finally {
                        this.loading = false;
                    }
                },
            }));
        });
    </script>
@endpush
