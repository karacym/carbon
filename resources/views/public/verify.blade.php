<x-marketing-layout title="Rapor Doğrulama">
    <section class="relative overflow-hidden pt-32 pb-24">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(50rem_30rem_at_50%_-10%,rgba(16,185,129,0.14),transparent)]"></div>
        <div class="mx-auto max-w-2xl px-6">
            <div class="text-center">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-600/15">
                    <x-icon name="scan-line" class="size-7" />
                </span>
                <h1 class="mt-6 text-3xl font-semibold tracking-tight sm:text-4xl">Karbon raporu doğrulama</h1>
                <p class="mt-4 text-lg text-slate-600">Size iletilen bir karbon ayak izi raporunun gerçekliğini rapor kodu veya dijital imza ile saniyeler içinde kontrol edin.</p>
            </div>

            <div class="card mt-10 p-6 sm:p-8" x-data="{ method: '{{ old('method', $errors->has('hash') ? 'hash' : 'code') }}' }">
                <div class="inline-flex w-full rounded-xl bg-slate-100 p-1">
                    <button type="button" @click="method = 'code'" :class="method === 'code' ? 'tab-active' : ''" class="tab flex-1 justify-center">
                        <x-icon name="hash" class="size-4" /> Rapor kodu
                    </button>
                    <button type="button" @click="method = 'hash'" :class="method === 'hash' ? 'tab-active' : ''" class="tab flex-1 justify-center">
                        <x-icon name="fingerprint" class="size-4" /> Dijital imza
                    </button>
                </div>

                <form method="POST" action="{{ route('public.verify.check') }}" class="mt-6 space-y-4">
                    @csrf
                    <input type="hidden" name="method" :value="method">

                    <div x-show="method === 'code'">
                        <x-form.input name="report_code" label="Rapor kodu" placeholder="CFP-2026-ABC12345" class="font-mono" help="Rapor kodu PDF'in kapak sayfasında ve QR kodun altında yer alır." autocomplete="off" />
                    </div>
                    <div x-show="method === 'hash'" x-cloak>
                        <x-form.input name="hash" label="SHA-256 dijital imza" placeholder="64 karakterlik imza değeri" help="İmza değeri raporun son sayfasındaki doğrulama bölümünde yer alır." autocomplete="off" />
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-full">
                        <x-icon name="shield-check" class="size-5" /> Raporu Doğrula
                    </button>
                </form>
            </div>

            <div class="mt-10 grid gap-4 sm:grid-cols-3">
                @foreach ([['qr-code', 'QR ile hızlı', 'Rapordaki QR kodu telefonla okutun.'], ['lock', 'Değiştirilemez', 'Her rapor SHA-256 ile imzalanır.'], ['eye', 'Herkese açık', 'Doğrulama için hesap gerekmez.']] as [$icon, $t, $d])
                    <div class="rounded-xl bg-white p-4 text-center ring-1 ring-slate-200">
                        <x-icon :name="$icon" class="mx-auto size-5 text-brand-600" />
                        <p class="mt-2 text-sm font-semibold">{{ $t }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-marketing-layout>
