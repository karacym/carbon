<x-guest-layout title="Kurum Hesabı Oluştur" heading="Kurum hesabınızı oluşturun" subheading="Birkaç dakika içinde ilk emisyon envanterinize başlayın. Kredi kartı gerekmez." wide>
    <form method="POST" action="{{ route('register') }}" class="space-y-6" x-data="{ step: {{ $errors->hasAny(['name', 'email', 'password', 'phone', 'job_title', 'terms']) && ! $errors->hasAny(['company_name', 'organization_type', 'size_segment', 'sector', 'city']) ? 2 : 1 }} }">
        @csrf

        <ol class="flex items-center gap-3 text-xs font-medium">
            <li class="flex items-center gap-2" :class="step >= 1 ? 'text-slate-900' : 'text-slate-400'">
                <span class="flex size-6 items-center justify-center rounded-full" :class="step > 1 ? 'bg-brand-600 text-white' : 'bg-slate-900 text-white'">1</span> Kurum bilgileri
            </li>
            <li class="h-px flex-1 bg-slate-200"></li>
            <li class="flex items-center gap-2" :class="step >= 2 ? 'text-slate-900' : 'text-slate-400'">
                <span class="flex size-6 items-center justify-center rounded-full" :class="step >= 2 ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-500'">2</span> Yetkili hesabı
            </li>
        </ol>

        <div x-show="step === 1" class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="company_name" label="Kurum adı" required class="sm:col-span-2" placeholder="Örn. Yeşil Enerji A.Ş. / Çankaya Belediyesi" />
            <x-form.select name="organization_type" label="Kurum tipi" :options="\App\Enums\OrganizationType::options()" placeholder="Seçiniz" required />
            <x-form.select name="size_segment" label="Ölçek" :options="\App\Enums\OrganizationSize::options()" placeholder="Seçiniz" required />
            <x-form.input name="sector" label="Sektör / faaliyet alanı" placeholder="Örn. Tekstil, Yerel yönetim" />
            <x-form.input name="city" label="İl" placeholder="Örn. İstanbul" />
            <div class="sm:col-span-2">
                <button type="button" class="btn btn-dark btn-lg w-full" @click="
                    const form = $el.closest('form');
                    const fields = ['company_name', 'organization_type', 'size_segment'].map(n => form.elements[n]);
                    const invalid = fields.find(f => !f.checkValidity());
                    if (invalid) { invalid.reportValidity(); return; }
                    step = 2;
                ">Devam Et <x-icon name="arrow-right" class="size-4" /></button>
            </div>
        </div>

        <div x-show="step === 2" x-cloak class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="name" label="Ad Soyad" required autocomplete="name" />
            <x-form.input name="job_title" label="Unvan" placeholder="Örn. Sürdürülebilirlik Müdürü" />
            <x-form.input name="email" type="email" label="Kurumsal e-posta" required autocomplete="username" class="sm:col-span-2" />
            <x-form.input name="phone" type="tel" label="Telefon" autocomplete="tel" class="sm:col-span-2" />
            <x-form.input name="password" type="password" label="Şifre" required autocomplete="new-password" help="En az 8 karakter" />
            <x-form.input name="password_confirmation" type="password" label="Şifre (tekrar)" required autocomplete="new-password" />

            <label class="flex items-start gap-2.5 text-sm text-slate-600 sm:col-span-2">
                <input type="checkbox" name="terms" value="1" class="checkbox mt-0.5" @checked(old('terms')) required>
                <span>Kullanım koşullarını ve KVKK aydınlatma metnini okudum, kabul ediyorum.</span>
            </label>
            @error('terms') <p class="field-error sm:col-span-2">{{ $message }}</p> @enderror

            <div class="flex gap-3 sm:col-span-2">
                <button type="button" class="btn btn-secondary btn-lg" @click="step = 1"><x-icon name="arrow-left" class="size-4" /></button>
                <button type="submit" class="btn btn-primary btn-lg flex-1">Hesabı Oluştur</button>
            </div>
        </div>
    </form>

    <p class="mt-8 text-center text-sm text-slate-600">
        Zaten hesabınız var mı? <a href="{{ route('login') }}" class="link">Giriş yapın</a>
    </p>
</x-guest-layout>
