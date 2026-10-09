<x-app-layout title="Kurum Profili">
    <x-page-header title="Kurum profili" description="Raporlarınızda kullanılan kurum bilgileri ve karbon azaltım hedefleriniz." />

    <form method="POST" action="{{ route('company.organization.update') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @method('PUT')

        <div class="space-y-6 lg:col-span-2">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Genel bilgiler</h2></div>
                <div class="card-body grid gap-4 sm:grid-cols-2">
                    <x-form.input name="name" label="Kurum adı" :value="$company->name" required />
                    <x-form.input name="legal_name" label="Ticari unvan / resmî ad" :value="$company->legal_name" />
                    <x-form.select name="organization_type" label="Kurum tipi" :options="\App\Enums\OrganizationType::options()" :value="$company->organization_type" required />
                    <x-form.select name="size_segment" label="Ölçek" :options="\App\Enums\OrganizationSize::options()" :value="$company->size_segment" placeholder="Seçiniz" />
                    <x-form.input name="sector" label="Sektör / faaliyet alanı" :value="$company->sector" />
                    <x-form.input name="nace_code" label="NACE faaliyet kodu" :value="$company->nace_code" placeholder="örn. 13.20" help="Ana faaliyetinizin NACE Rev.2 kodu; raporda sektör sınıflandırması için kullanılır." />
                    <x-form.input name="employee_count" type="number" min="1" label="Çalışan / personel sayısı" :value="$company->employee_count" help="Çalışan başı emisyon yoğunluğu için kullanılır." />
                    <x-form.input name="annual_revenue" type="number" min="0" step="0.01" label="Yıllık net hasılat (TL)" :value="$company->annual_revenue" help="AB ESRS E1 ve TSRS 2 kapsamındaki hasılat başı emisyon yoğunluğu için kullanılır. Kamu kurumları boş bırakabilir." />
                    <x-form.input name="tax_number" label="Vergi no / kurum kodu" :value="$company->tax_number" />
                    <x-form.input name="tax_office" label="Vergi dairesi" :value="$company->tax_office" />
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">İletişim ve adres</h2></div>
                <div class="card-body grid gap-4 sm:grid-cols-2">
                    <x-form.input name="contact_email" type="email" label="İletişim e-postası" :value="$company->contact_email" required />
                    <x-form.input name="phone" type="tel" label="Telefon" :value="$company->phone" />
                    <x-form.input name="website" type="url" label="Web sitesi" :value="$company->website" placeholder="https://" class="sm:col-span-2" />
                    <x-form.input name="city" label="İl" :value="$company->city" />
                    <x-form.input name="district" label="İlçe" :value="$company->district" />
                    <x-form.textarea name="address" label="Adres" :value="$company->address" rows="2" class="sm:col-span-2" />
                </div>
            </section>

            <section class="card scroll-mt-24" id="hedefler">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Karbon azaltım hedefi</h2>
                        <p class="card-subtitle">Baz yılına göre hedeflenen azaltım oranı panelde ilerleme olarak gösterilir.</p>
                    </div>
                </div>
                <div class="card-body grid gap-4 sm:grid-cols-3">
                    <x-form.input name="base_year" type="number" label="Baz yılı" :value="$company->base_year" placeholder="{{ date('Y') - 1 }}" />
                    <div>
                        <label for="reduction_target_percent" class="label">Azaltım hedefi</label>
                        <div class="relative">
                            <input id="reduction_target_percent" name="reduction_target_percent" type="number" step="0.1" min="0" max="100" value="{{ old('reduction_target_percent', $company->reduction_target_percent) }}" class="input pr-8 @error('reduction_target_percent') input-error @enderror" placeholder="42">
                            <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-slate-400">%</span>
                        </div>
                        @error('reduction_target_percent') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <x-form.input name="target_year" type="number" label="Hedef yılı" :value="$company->target_year" placeholder="2030" />
                </div>
            </section>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <div class="card p-5">
                <div class="flex items-center gap-4">
                    @if ($company->logo)
                        <img src="{{ asset('storage/'.$company->logo) }}" alt="" class="size-14 rounded-xl object-contain ring-1 ring-slate-200">
                    @else
                        <span class="flex size-14 items-center justify-center rounded-xl bg-brand-50 text-lg font-semibold text-brand-700">{{ $company->initials() }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $company->name }}</p>
                        <p class="text-sm text-slate-500">{{ $company->organization_type?->label() }}</p>
                    </div>
                </div>
                <div class="mt-4">
                    <label class="label" for="logo">Kurum logosu</label>
                    <input id="logo" type="file" name="logo" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                    @error('logo') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-medium text-slate-700">Profil doluluğu</span>
                    <span class="font-semibold">%{{ $company->profileCompletion() }}</span>
                </div>
                <div class="mt-2 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand-500" style="width: {{ $company->profileCompletion() }}%"></div></div>
                <dl class="mt-4 divide-y divide-slate-100">
                    <div class="dl-row"><dt>Paket</dt><dd><span class="badge {{ $company->plan?->badge() }}">{{ $company->plan?->label() }}</span></dd></div>
                    <div class="dl-row"><dt>Hesap durumu</dt><dd><span class="badge {{ $company->status?->badge() }}">{{ $company->status?->label() }}</span></dd></div>
                    @if ($company->subscription_ends_at)
                        <div class="dl-row"><dt>{{ $company->status?->value === 'trial' ? 'Deneme bitişi' : 'Abonelik bitişi' }}</dt><dd>{{ $company->subscription_ends_at->format('d.m.Y') }}</dd></div>
                    @endif
                </dl>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-full"><x-icon name="check" class="size-4" /> Değişiklikleri Kaydet</button>
        </aside>
    </form>
</x-app-layout>
