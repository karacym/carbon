@php $factor = $emissionFactor ?? new \App\Models\EmissionFactor(['year' => $latestYear ?? date('Y'), 'ch4_factor' => 0, 'n2o_factor' => 0]); @endphp
<div class="grid gap-6 lg:grid-cols-3" x-data="{ co2: {{ (float) old('co2_factor', $factor->co2_factor ?? 0) }}, ch4: {{ (float) old('ch4_factor', $factor->ch4_factor ?? 0) }}, n2o: {{ (float) old('n2o_factor', $factor->n2o_factor ?? 0) }} }">
    <div class="space-y-6 lg:col-span-2">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Faktör tanımı</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div>
                    <x-form.input name="category" label="Kategori" :value="$factor->category" list="categories" required placeholder="Örn. Elektrik, Doğalgaz, Yakıt" help="Kapsam, kategoriden otomatik belirlenir: Elektrik → Kapsam 2, Yakıt/Doğalgaz → Kapsam 1, diğerleri → Kapsam 3." />
                    <datalist id="categories">
                        @foreach ($existingCategories as $cat)
                            <option value="{{ $cat }}">
                        @endforeach
                    </datalist>
                </div>
                <x-form.input name="subcategory" label="Alt kategori" :value="$factor->subcategory" required placeholder="Örn. Şebeke elektriği, Dizel" />
                <div>
                    <x-form.input name="unit" label="Birim" :value="$factor->unit" list="units" required />
                    <datalist id="units">
                        @foreach (['kWh', 'MWh', 'm³', 'litre', 'kg', 'ton', 'km', 'ton-km', 'yolcu-km', 'TL'] as $u)
                            <option value="{{ $u }}">
                        @endforeach
                    </datalist>
                </div>
                <x-form.input name="year" type="number" min="2000" max="2100" label="Geçerlilik yılı" :value="$factor->year" required />
            </div>
        </section>

        <section class="card">
            <div class="card-header"><div><h2 class="card-title">Gaz bazında faktörler</h2><p class="card-subtitle">kg CO₂e / birim</p></div></div>
            <div class="card-body grid gap-4 sm:grid-cols-3">
                <x-form.input name="co2_factor" type="number" step="0.000001" min="0" label="CO₂" :value="$factor->co2_factor" required x-model.number="co2" />
                <x-form.input name="ch4_factor" type="number" step="0.000001" min="0" label="CH₄" :value="$factor->ch4_factor" x-model.number="ch4" />
                <x-form.input name="n2o_factor" type="number" step="0.000001" min="0" label="N₂O" :value="$factor->n2o_factor" x-model.number="n2o" />
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Kaynak</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <x-form.select name="source_id" label="Resmî kaynak" :options="$sources->pluck('source_name', 'id')->all()" :value="$factor->source_id" placeholder="Seçin" />
                <x-form.input name="source" label="Manuel kaynak adı" :value="$factor->getAttribute('source')" placeholder="Örn. TÜİK 2023" help="Listede olmayan kaynaklar için." />
            </div>
        </section>
    </div>

    <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
        <div class="card bg-slate-950 p-5 text-white ring-slate-950">
            <p class="text-sm text-slate-400">Toplam faktör</p>
            <p class="mt-1 text-3xl font-semibold tabular-nums" x-text="(Number(co2 || 0) + Number(ch4 || 0) + Number(n2o || 0)).toLocaleString('tr-TR', { maximumFractionDigits: 6 })"></p>
            <p class="mt-1 text-xs text-slate-400">kg CO₂e / birim (CO₂ + CH₄ + N₂O)</p>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full"><x-icon name="check" class="size-4" /> Kaydet</button>
    </aside>
</div>
