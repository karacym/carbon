<x-app-layout title="Excel'den İçe Aktar">
    <x-page-header title="Excel / CSV ile toplu veri aktarımı" description="Fatura, sayaç ve ERP verilerinizi tek seferde yükleyin. Tüm satırlar önce kontrol edilir; hata varsa hiçbir kayıt eklenmez." :back="route('company.emissions.index')" />

    @if (session('import_errors'))
        <div class="card mb-6 overflow-hidden ring-rose-200">
            <div class="flex items-center gap-2 border-b border-rose-100 bg-rose-50 px-5 py-3 text-sm font-semibold text-rose-800">
                <x-icon name="triangle-alert" class="size-4" /> Düzeltilmesi gereken satırlar
            </div>
            <div class="table-wrap max-h-96 overflow-y-auto">
                <table class="table">
                    <thead><tr><th class="w-24">Satır</th><th>Hata</th></tr></thead>
                    <tbody>
                        @foreach (session('import_errors') as $err)
                            <tr><td class="font-medium tabular-nums">{{ $err['line'] }}</td><td class="text-sm text-rose-700">{{ $err['message'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">1. Şablonu indirin</h2>
                        <p class="card-subtitle">Şablonda örnek satırlar, güncel faktör listesi ve ISO 14064-1 kodları yer alır.</p>
                    </div>
                    <a href="{{ route('company.emissions.import.template') }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> Şablon (.xlsx)</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Sütun</th><th>Zorunlu</th><th>Açıklama</th></tr></thead>
                        <tbody class="text-sm">
                            <tr><td class="font-mono text-xs">yil</td><td>Evet</td><td>Raporlama yılı (örn. 2025)</td></tr>
                            <tr><td class="font-mono text-xs">donem_tipi / donem</td><td>Hayır</td><td>yillik (varsayılan), ceyreklik + Q1–Q4, aylik + 1–12</td></tr>
                            <tr><td class="font-mono text-xs">tesis</td><td>Hayır</td><td>Tesis adı; Tesisler sayfasındaki adla eşleşir</td></tr>
                            <tr><td class="font-mono text-xs">iso_kategori</td><td>Hayır*</td><td>1.1, 2.1, 3.5… Boşsa faktörden otomatik atanır (*özel faktörde zorunlu)</td></tr>
                            <tr><td class="font-mono text-xs">faktor_kategorisi / alt_kategori</td><td>Evet</td><td>Şablonun “Faktörler” sayfasındaki adlar</td></tr>
                            <tr><td class="font-mono text-xs">miktar</td><td>Evet</td><td>Faktörün biriminde faaliyet verisi (1.234,56 veya 1234.56)</td></tr>
                            <tr><td class="font-mono text-xs">veri_kaynagi</td><td>Hayır</td><td>fatura, olcum, kayit, tedarikci, tahmin, anket, harcama</td></tr>
                            <tr><td class="font-mono text-xs">ozel_faktor / ozel_birim / ozel_faktor_kaynagi</td><td>Hayır</td><td>Tedarikçiye özgü faktör (kg CO₂e/birim) kullanmak için</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">2. Dosyayı yükleyin</h2>
                        <p class="card-subtitle">.xlsx veya .csv (noktalı virgül, virgül ya da sekme ayraçlı) · en fazla 5 MB, 2.000 satır</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('company.emissions.import.store') }}" enctype="multipart/form-data" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <div class="card-body space-y-4">
                        <input type="file" name="file" required accept=".xlsx,.csv,.txt" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 file:ring-1 file:ring-slate-300 hover:file:bg-slate-50">
                        @error('file') <p class="field-error">{{ $message }}</p> @enderror
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="create_facilities" value="1" class="checkbox" checked> Dosyadaki yeni tesis adlarını otomatik oluştur
                        </label>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary" :disabled="busy">
                            <span x-show="!busy"><x-icon name="upload" class="size-4" /></span>
                            <span x-show="busy" x-cloak><x-icon name="loader-circle" class="size-4 animate-spin" /></span>
                            Kontrol et ve aktar
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <aside class="space-y-4">
            <div class="card p-5 text-sm text-slate-600">
                <p class="flex items-center gap-2 font-semibold text-slate-900"><x-icon name="info" class="size-4 text-sky-600" /> Nasıl çalışır?</p>
                <ul class="mt-3 list-disc space-y-2 pl-5">
                    <li>Her satır bir emisyon kaynağı olarak <strong>taslak</strong> durumunda eklenir.</li>
                    <li>Emisyon faktörü, yıl ve kategoriye göre kütüphaneden otomatik seçilir.</li>
                    <li>Soğutucu gazlar için miktar, kaçan / yeniden doldurulan gaz (kg) olmalıdır.</li>
                    <li>Aynı dosyayı iki kez yüklerseniz kayıtlar mükerrer eklenir.</li>
                </ul>
            </div>
        </aside>
    </div>
</x-app-layout>
