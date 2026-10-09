<x-app-layout :title="$company->name">
    <x-page-header :title="$company->name" :back="route('admin.companies.index')">
        <x-slot:meta>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="badge badge-slate">{{ $company->organization_type?->label() }}</span>
                @if ($company->size_segment)<span class="badge badge-slate">{{ $company->size_segment->label() }}</span>@endif
                <span class="badge {{ $company->plan?->badge() }}">{{ $company->plan?->label() }}</span>
                <span class="badge {{ $company->status?->badge() }}">{{ $company->status?->label() }}</span>
                <span>· {{ $company->created_at->format('d.m.Y') }} tarihinden beri</span>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('admin.users.create', ['company_id' => $company->id]) }}" class="btn btn-secondary"><x-icon name="user-plus" class="size-4" /> Kullanıcı Ekle</a>
            <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-primary"><x-icon name="pencil" class="size-4" /> Düzenle</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Kullanıcı" :value="$company->users_count" icon="users" tone="sky" />
        <x-stat label="Emisyon kaydı" :value="$company->emission_sources_count" icon="list" tone="orange" />
        <x-stat label="Rapor" :value="$company->reports_count" icon="file-text" tone="violet" />
        <x-stat label="Profil doluluğu" :value="'%'.$company->profileCompletion()" icon="clipboard-check" tone="brand" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Yıllara göre emisyon envanteri</h2></div>
                @if ($emissionsByYear->isNotEmpty())
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Yıl</th><th class="text-right">Kapsam 1</th><th class="text-right">Kapsam 2</th><th class="text-right">Kapsam 3</th><th class="text-right">Toplam</th></tr></thead>
                            <tbody>
                                @foreach ($emissionsByYear as $year => $rows)
                                    @php $byScope = $rows->pluck('total', 'scope'); @endphp
                                    <tr>
                                        <td class="font-medium">{{ $year }}</td>
                                        @foreach ([1, 2, 3] as $s)
                                            <td class="text-right tabular-nums">{{ tco2($byScope[$s] ?? 0) }}</td>
                                        @endforeach
                                        <td class="text-right font-semibold tabular-nums">{{ tco2($rows->sum('total')) }} t</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-empty-state icon="list" title="Henüz emisyon verisi girilmemiş" />
                @endif
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Raporlar</h2></div>
                @if ($reports->isNotEmpty())
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Rapor</th><th>Dönem</th><th class="text-right">Toplam</th><th>Doğrulayıcı</th><th>Durum</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($reports as $report)
                                    <tr>
                                        <td class="font-mono text-xs">{{ $report->report_code }}</td>
                                        <td>{{ $report->report_type_display }} · {{ $report->year }}</td>
                                        <td class="text-right font-semibold whitespace-nowrap tabular-nums">{{ tco2($report->total_emission) }} t</td>
                                        <td>{{ $report->verification?->verifier?->name ?? '—' }}</td>
                                        <td><span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span></td>
                                        <td class="text-right"><a href="{{ route('admin.reports.show', $report) }}" class="btn-icon"><x-icon name="chevron-right" class="size-4" /></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-empty-state icon="file-text" title="Henüz rapor yok" />
                @endif
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Son aktiviteler</h2></div>
                @include('admin.activity._list', ['activities' => $activities, 'showIp' => true])
            </div>
        </div>

        <aside class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Kurum künyesi</h2></div>
                <dl class="divide-y divide-slate-100 px-5">
                    <div class="dl-row"><dt>Ticari unvan</dt><dd>{{ $company->legal_name ?: '—' }}</dd></div>
                    <div class="dl-row"><dt>Sektör</dt><dd>{{ $company->sector ?: '—' }}</dd></div>
                    <div class="dl-row"><dt>NACE</dt><dd>{{ $company->nace_code ?: '—' }}</dd></div>
                    <div class="dl-row"><dt>Net hasılat</dt><dd>{{ $company->annual_revenue ? num_tr($company->annual_revenue, 0).' TL' : '—' }}</dd></div>
                    <div class="dl-row"><dt>Çalışan</dt><dd>{{ $company->employee_count ? num_tr($company->employee_count, 0) : '—' }}</dd></div>
                    <div class="dl-row"><dt>Vergi no</dt><dd>{{ $company->tax_number ?: '—' }}{{ $company->tax_office ? ' / '.$company->tax_office : '' }}</dd></div>
                    <div class="dl-row"><dt>E-posta</dt><dd><a href="mailto:{{ $company->contact_email }}" class="link">{{ $company->contact_email }}</a></dd></div>
                    <div class="dl-row"><dt>Telefon</dt><dd>{{ $company->phone ?: '—' }}</dd></div>
                    <div class="dl-row"><dt>Web</dt><dd>@if ($company->website)<a href="{{ $company->website }}" target="_blank" rel="noopener" class="link">{{ str($company->website)->after('://')->rtrim('/') }}</a>@else — @endif</dd></div>
                    <div class="dl-row"><dt>Konum</dt><dd>{{ collect([$company->district, $company->city, $company->country])->filter()->join(', ') ?: '—' }}</dd></div>
                    @if ($company->reduction_target_percent)
                        <div class="dl-row"><dt>Hedef</dt><dd>{{ $company->base_year }} bazlı %{{ num_tr($company->reduction_target_percent, 0) }} azaltım · {{ $company->target_year }}</dd></div>
                    @endif
                    @if ($company->subscription_ends_at)
                        <div class="dl-row"><dt>Abonelik bitişi</dt><dd @class(['text-rose-600 font-semibold' => $company->subscription_ends_at->isPast()])>{{ $company->subscription_ends_at->format('d.m.Y') }}</dd></div>
                    @endif
                </dl>
                @if ($company->internal_notes)
                    <div class="m-5 mt-2 rounded-lg bg-amber-50 p-3 text-sm whitespace-pre-line text-amber-900 ring-1 ring-amber-200">{{ $company->internal_notes }}</div>
                @endif
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Kullanıcılar</h2></div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <li>
                            <a href="{{ route('admin.users.show', $user) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-50">
                                <span class="avatar size-8 text-[11px]">{{ $user->initials() }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                </div>
                                @unless ($user->is_active)<span class="badge badge-slate">Pasif</span>@endunless
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-sm text-slate-500">Kullanıcı yok</li>
                    @endforelse
                </ul>
            </div>
        </aside>
    </div>
</x-app-layout>
