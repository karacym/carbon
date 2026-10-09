<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Kurum bilgileri</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <x-form.input name="name" label="Kurum adı" :value="$company->name" required />
                <x-form.input name="legal_name" label="Ticari unvan / resmî ad" :value="$company->legal_name" />
                <x-form.select name="organization_type" label="Kurum tipi" :options="\App\Enums\OrganizationType::options()" :value="$company->organization_type" required />
                <x-form.select name="size_segment" label="Ölçek" :options="\App\Enums\OrganizationSize::options()" :value="$company->size_segment" placeholder="Çalışan sayısından belirle" />
                <x-form.input name="sector" label="Sektör" :value="$company->sector" />
                <x-form.input name="nace_code" label="NACE kodu" :value="$company->nace_code" placeholder="örn. 13.20" />
                <x-form.input name="employee_count" type="number" min="1" label="Çalışan sayısı" :value="$company->employee_count" />
                <x-form.input name="annual_revenue" type="number" min="0" step="0.01" label="Yıllık net hasılat (TL)" :value="$company->annual_revenue" />
                <x-form.input name="tax_number" label="Vergi no / kurum kodu" :value="$company->tax_number" />
                <x-form.input name="tax_office" label="Vergi dairesi" :value="$company->tax_office" />
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">İletişim ve adres</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <x-form.input name="contact_email" type="email" label="İletişim e-postası" :value="$company->contact_email" required />
                <x-form.input name="phone" type="tel" label="Telefon" :value="$company->phone" />
                <x-form.input name="website" type="url" label="Web sitesi" :value="$company->website" placeholder="https://" />
                <x-form.input name="country" label="Ülke" :value="$company->country" />
                <x-form.input name="city" label="İl" :value="$company->city" />
                <x-form.input name="district" label="İlçe" :value="$company->district" />
                <x-form.textarea name="address" label="Adres" :value="$company->address" rows="2" class="sm:col-span-2" />
            </div>
        </section>
    </div>

    <aside class="space-y-6">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Abonelik</h2></div>
            <div class="card-body space-y-4">
                <x-form.select name="plan" label="Paket" :options="\App\Enums\Plan::options()" :value="$company->plan" required />
                <x-form.select name="status" label="Hesap durumu" :options="\App\Enums\OrganizationStatus::options()" :value="$company->status" required help="Askıya alınan kurumların kullanıcıları oturum açamaz." />
                <x-form.input name="subscription_ends_at" type="date" label="Abonelik / deneme bitişi" :value="$company->subscription_ends_at?->format('Y-m-d')" />
                <x-form.textarea name="internal_notes" label="İç notlar" :value="$company->internal_notes" rows="3" help="Yalnızca yöneticiler görür." />
            </div>
        </section>

        <section class="card p-5">
            <label class="label" for="logo">Logo</label>
            @if ($company->logo)
                <img src="{{ asset('storage/'.$company->logo) }}" alt="" class="mb-3 h-14 rounded-lg object-contain ring-1 ring-slate-200">
            @endif
            <input id="logo" type="file" name="logo" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
            @error('logo') <p class="field-error">{{ $message }}</p> @enderror
        </section>

        <button type="submit" class="btn btn-primary btn-lg w-full"><x-icon name="check" class="size-4" /> Kaydet</button>
    </aside>
</div>
