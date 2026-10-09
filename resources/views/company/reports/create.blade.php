<x-app-layout title="Yeni Rapor">
    <x-page-header title="Yeni rapor oluştur" description="Seçilen döneme ait emisyon kaynakları dondurulur, risk skoru hesaplanır ve Türkçe/İngilizce PDF üretilir." :back="route('company.reports.index')" />

    <form method="POST" action="{{ route('company.reports.store') }}" class="grid gap-6 lg:grid-cols-3"
          x-data="{ type: '{{ old('report_type', 'annual') }}', quarter: '{{ old('report_period', 'Q1') }}', month: '{{ old('report_period', date('n')) }}' }">
        @csrf
        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Rapor dönemi</h2></div>
            <div class="card-body space-y-6">
                <div>
                    <label class="label">Rapor tipi</label>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach (['annual' => ['Yıllık', 'Tüm yıl', 'calendar'], 'quarterly' => ['Çeyreklik', 'Q1 – Q4', 'calendar-range'], 'monthly' => ['Aylık', 'Belirli bir ay', 'calendar-days']] as $value => [$label, $hint, $icon])
                            <label class="relative flex cursor-pointer flex-col gap-1 rounded-xl p-4 ring-1 transition" :class="type === '{{ $value }}' ? 'bg-brand-50/60 ring-2 ring-brand-500' : 'ring-slate-200 hover:ring-slate-300'">
                                <input type="radio" name="report_type" value="{{ $value }}" x-model="type" class="sr-only">
                                <x-icon :name="$icon" class="size-5 text-brand-600" />
                                <span class="mt-2 text-sm font-semibold text-slate-900">{{ $label }}</span>
                                <span class="text-xs text-slate-500">{{ $hint }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.select name="year" label="Yıl" :options="collect($years)->mapWithKeys(fn ($y) => [$y => $y])->all()" :value="date('Y')" required />
                    <div x-show="type === 'quarterly'" x-cloak>
                        <label class="label" for="rp_q">Çeyrek</label>
                        <select id="rp_q" x-model="quarter" :name="type === 'quarterly' ? 'report_period' : null" class="select">
                            @foreach (['Q1' => '1. Çeyrek (Oca–Mar)', 'Q2' => '2. Çeyrek (Nis–Haz)', 'Q3' => '3. Çeyrek (Tem–Eyl)', 'Q4' => '4. Çeyrek (Eki–Ara)'] as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="type === 'monthly'" x-cloak>
                        <label class="label" for="rp_m">Ay</label>
                        <select id="rp_m" x-model="month" :name="type === 'monthly' ? 'report_period' : null" class="select">
                            @foreach (['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'] as $i => $m)
                                <option value="{{ $i + 1 }}">{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @error('report_period') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="card-footer">
                <a href="{{ route('company.reports.index') }}" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary" x-data="{ busy: false }" @click="setTimeout(() => busy = true)" :disabled="busy">
                    <span x-show="!busy"><x-icon name="file-check-2" class="size-4" /></span>
                    <span x-show="busy" x-cloak><x-icon name="loader-circle" class="size-4 animate-spin" /></span>
                    Raporu Oluştur
                </button>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card p-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold"><x-icon name="layers" class="size-4 text-brand-600" /> Hangi veriler dahil edilir?</h3>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li><span class="font-medium text-slate-800">Yıllık:</span> o yıla ait tüm aylık, çeyreklik ve yıllık kayıtlar</li>
                    <li><span class="font-medium text-slate-800">Çeyreklik:</span> çeyrek + çeyrekteki aylar + yıllık kayıtlar</li>
                    <li><span class="font-medium text-slate-800">Aylık:</span> ay + ilgili çeyrek + yıllık kayıtlar</li>
                </ul>
            </div>
            <div class="card p-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold"><x-icon name="lock" class="size-4 text-brand-600" /> Veri bütünlüğü</h3>
                <p class="mt-2 text-sm text-slate-600">Rapora dahil edilen emisyon kaynakları kilitlenir ve sonradan değiştirilemez. Rapor SHA-256 ile imzalanır ve QR kodla doğrulanabilir.</p>
            </div>
        </aside>
    </form>
</x-app-layout>
