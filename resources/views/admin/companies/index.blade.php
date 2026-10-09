<x-app-layout title="Kurumlar">
    <x-page-header title="Kurumlar" description="Platformu kullanan şirketler, KOBİ'ler, kamu kurumları ve belediyeler.">
        <x-slot:actions>
            <a href="{{ route('admin.companies.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Kurum Ekle</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <x-filter-bar :action="route('admin.companies.index')" placeholder="Ad, unvan, vergi no, e-posta, il...">
            <select name="type" class="select sm:w-44">
                <option value="">Tüm tipler</option>
                @foreach (\App\Enums\OrganizationType::options() as $v => $l)
                    <option value="{{ $v }}" @selected(request('type') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <select name="size" class="select sm:w-36">
                <option value="">Tüm ölçekler</option>
                @foreach (\App\Enums\OrganizationSize::options() as $v => $l)
                    <option value="{{ $v }}" @selected(request('size') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <select name="plan" class="select sm:w-36">
                <option value="">Tüm paketler</option>
                @foreach (\App\Enums\Plan::options() as $v => $l)
                    <option value="{{ $v }}" @selected(request('plan') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <select name="status" class="select sm:w-32">
                <option value="">Tüm durumlar</option>
                @foreach (\App\Enums\OrganizationStatus::options() as $v => $l)
                    <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </x-filter-bar>

        @if ($companies->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kurum</th>
                            <th>Tip / Ölçek</th>
                            <th>Paket</th>
                            <th class="text-right">Kullanıcı</th>
                            <th class="text-right">Rapor</th>
                            <th class="text-right">Raporlanan</th>
                            <th>Durum</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($companies as $company)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.companies.show', $company) }}" class="flex items-center gap-3">
                                        @if ($company->logo)
                                            <img src="{{ asset('storage/'.$company->logo) }}" alt="" class="size-9 rounded-lg object-contain ring-1 ring-slate-200">
                                        @else
                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-xs font-semibold text-brand-700">{{ $company->initials() }}</span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-slate-900 hover:text-brand-700">{{ $company->name }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ collect([$company->sector, $company->city])->filter()->join(' · ') ?: $company->contact_email }}</p>
                                        </div>
                                    </a>
                                </td>
                                <td>
                                    <p>{{ $company->organization_type?->shortLabel() }}</p>
                                    <p class="text-xs text-slate-500">{{ $company->size_segment?->shortLabel() ?? '—' }}</p>
                                </td>
                                <td><span class="badge {{ $company->plan?->badge() }}">{{ $company->plan?->label() }}</span></td>
                                <td class="text-right tabular-nums">{{ $company->users_count }}</td>
                                <td class="text-right tabular-nums">{{ $company->reports_count }}</td>
                                <td class="text-right whitespace-nowrap tabular-nums">{{ tco2($company->reports_sum_total_emission ?? 0, 1) }} t</td>
                                <td><span class="badge {{ $company->status?->badge() }}">{{ $company->status?->label() }}</span></td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('admin.companies.edit', $company) }}" class="btn-icon" title="Düzenle"><x-icon name="pencil" class="size-4" /></a>
                                    <a href="{{ route('admin.companies.show', $company) }}" class="btn-icon" title="Detay"><x-icon name="chevron-right" class="size-4" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $companies->links() }}
        @else
            <x-empty-state icon="building-2" title="Kurum bulunamadı" description="Filtreleri değiştirin veya yeni bir kurum ekleyin." />
        @endif
    </div>
</x-app-layout>
