<x-marketing-layout title="Doğrulama Sonucu">
    <section class="pt-28 pb-24">
        <div class="mx-auto max-w-3xl px-6">
            @if ($status === 'valid')
                @php $approved = $report->statusKey() === 'approved'; @endphp
                <div class="card overflow-hidden">
                    <div @class([
                        'flex flex-col items-center px-6 py-10 text-center',
                        'bg-gradient-to-b from-emerald-50 to-white' => $approved,
                        'bg-gradient-to-b from-amber-50 to-white' => ! $approved,
                    ])>
                        <span @class([
                            'flex size-16 items-center justify-center rounded-full ring-8',
                            'bg-emerald-100 text-emerald-600 ring-emerald-50' => $approved,
                            'bg-amber-100 text-amber-600 ring-amber-50' => ! $approved,
                        ])>
                            <x-icon :name="$approved ? 'shield-check' : 'clock'" class="size-8" />
                        </span>
                        <h1 class="mt-5 text-2xl font-semibold tracking-tight">
                            {{ $approved ? 'Rapor geçerli ve doğrulanmış' : 'Rapor kayıtlı, doğrulama sürecinde' }}
                        </h1>
                        <p class="mt-2 max-w-md text-sm text-slate-600">
                            @if ($approved)
                                Bu rapor sistemimizde kayıtlıdır ve bağımsız doğrulayıcı tarafından onaylanmıştır.
                            @else
                                Bu rapor sistemimizde kayıtlıdır ancak bağımsız doğrulama henüz tamamlanmamıştır.
                            @endif
                        </p>
                    </div>

                    <div class="grid gap-px border-y border-slate-100 bg-slate-100 sm:grid-cols-2">
                        @foreach ([
                            ['Kurum', $report->company->name],
                            ['Rapor kodu', $report->report_code],
                            ['Raporlama dönemi', $report->report_type_display.' · '.$report->year],
                            ['Oluşturulma', $report->created_at->format('d.m.Y H:i')],
                        ] as [$label, $value])
                            <div class="bg-white px-6 py-4">
                                <p class="text-xs text-slate-500">{{ $label }}</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900 {{ $label === 'Rapor kodu' ? 'font-mono' : '' }}">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="p-6">
                        <h2 class="text-sm font-semibold text-slate-900">Beyan edilen emisyonlar</h2>
                        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ([['Kapsam 1', $report->total_scope1, 'bg-orange-500'], ['Kapsam 2', $report->total_scope2, 'bg-sky-500'], ['Kapsam 3', $report->total_scope3, 'bg-violet-500']] as [$l, $v, $dot])
                                <div class="rounded-xl bg-slate-50 p-4">
                                    <p class="flex items-center gap-1.5 text-xs text-slate-500"><span class="scope-dot {{ $dot }}"></span>{{ $l }}</p>
                                    <p class="mt-1 text-lg font-semibold tabular-nums">{{ tco2($v) }}</p>
                                    <p class="text-[11px] text-slate-400">tCO₂e</p>
                                </div>
                            @endforeach
                            <div class="rounded-xl bg-slate-900 p-4 text-white">
                                <p class="text-xs text-slate-400">Toplam</p>
                                <p class="mt-1 text-lg font-semibold tabular-nums">{{ tco2($report->total_emission) }}</p>
                                <p class="text-[11px] text-slate-400">tCO₂e</p>
                            </div>
                        </div>

                        <dl class="mt-6 divide-y divide-slate-100 rounded-xl ring-1 ring-slate-200">
                            <div class="dl-row px-4">
                                <dt>Doğrulama durumu</dt>
                                <dd><span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span></dd>
                            </div>
                            @if ($approved && $report->verification?->verifier)
                                <div class="dl-row px-4"><dt>Doğrulayıcı</dt><dd>{{ $report->verification->verifier->name }}</dd></div>
                            @endif
                            @if ($report->verified_at)
                                <div class="dl-row px-4"><dt>Onay tarihi</dt><dd>{{ $report->verified_at->format('d.m.Y H:i') }}</dd></div>
                            @endif
                            <div class="dl-row px-4"><dt>Bu rapor kaç kez doğrulandı</dt><dd>{{ $totalVerifications }}</dd></div>
                            @if ($firstVerified)
                                <div class="dl-row px-4"><dt>İlk doğrulama sorgusu</dt><dd>{{ \Illuminate\Support\Carbon::parse($firstVerified)->format('d.m.Y H:i') }}</dd></div>
                            @endif
                        </dl>

                        @if ($report->hash_value)
                            <div class="mt-6 rounded-xl bg-slate-50 p-4">
                                <p class="flex items-center gap-2 text-xs font-semibold text-slate-700"><x-icon name="fingerprint" class="size-4 text-brand-600" /> SHA-256 dijital imza</p>
                                <p class="mt-2 font-mono text-[11px] break-all text-slate-600">{{ $report->hash_value }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="card overflow-hidden">
                    <div class="flex flex-col items-center bg-gradient-to-b from-rose-50 to-white px-6 py-10 text-center">
                        <span class="flex size-16 items-center justify-center rounded-full bg-rose-100 text-rose-600 ring-8 ring-rose-50">
                            <x-icon name="shield-x" class="size-8" />
                        </span>
                        <h1 class="mt-5 text-2xl font-semibold tracking-tight">Rapor bulunamadı</h1>
                        <p class="mt-2 max-w-md text-sm text-slate-600">Girilen bilgilerle eşleşen bir rapor sistemimizde kayıtlı değil.</p>
                        @if (! empty($code))
                            <p class="mt-3 rounded-lg bg-white px-3 py-1.5 font-mono text-xs text-slate-700 ring-1 ring-slate-200">{{ $code }}</p>
                        @endif
                    </div>
                    <div class="space-y-4 p-6">
                        <div class="rounded-xl bg-amber-50 p-4 ring-1 ring-amber-200">
                            <p class="text-sm font-semibold text-amber-900">Olası nedenler</p>
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-800">
                                <li>Rapor kodu veya imza hatalı girilmiş olabilir.</li>
                                <li>Rapor farklı bir sistemde üretilmiş olabilir.</li>
                                <li>Belge üzerinde oynanmış olabilir.</li>
                            </ul>
                        </div>
                        <p class="text-sm text-slate-600">Raporu size ileten kurumla iletişime geçip bilgileri teyit edin. Şüpheli bir durum varsa bize bildirin.</p>
                        <a href="mailto:{{ $siteContact['email'] }}?subject=Şüpheli%20rapor%20bildirimi" class="btn btn-danger-soft"><x-icon name="flag" class="size-4" /> Şüpheli durumu bildir</a>
                    </div>
                </div>
            @endif

            <div class="mt-8 text-center">
                <a href="{{ route('public.verify') }}" class="btn btn-secondary"><x-icon name="rotate-ccw" class="size-4" /> Yeni doğrulama yap</a>
            </div>
        </div>
    </section>
</x-marketing-layout>
