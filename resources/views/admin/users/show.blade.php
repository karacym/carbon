<x-app-layout :title="$user->name">
    <x-page-header :title="$user->name" :back="route('admin.users.index')">
        <x-slot:meta>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="badge {{ ['admin' => 'badge-red', 'verifier' => 'badge-violet'][$user->role] ?? 'badge-blue' }}">{{ $user->roleLabel() }}</span>
                <span class="badge {{ $user->is_active ? 'badge-green' : 'badge-slate' }}">{{ $user->is_active ? 'Aktif' : 'Pasif' }}</span>
                <span>· {{ $user->email }}</span>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary"><x-icon name="pencil" class="size-4" /> Düzenle</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @if ($user->isVerifier())
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Atanan doğrulamalar</h2></div>
                    @if ($verifications->isNotEmpty())
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Kurum</th><th>Rapor</th><th>Durum</th><th>Atanma</th></tr></thead>
                                <tbody>
                                    @foreach ($verifications as $verification)
                                        <tr>
                                            <td class="font-medium">{{ $verification->report?->company?->name }}</td>
                                            <td>@if ($verification->report)<a href="{{ route('admin.reports.show', $verification->report) }}" class="font-mono text-xs hover:text-brand-700">{{ $verification->report->report_code }}</a>@endif</td>
                                            <td><span class="badge {{ ['approved' => 'badge-green', 'rejected' => 'badge-red'][$verification->status] ?? 'badge-amber' }}">{{ ['approved' => 'Onaylandı', 'rejected' => 'Reddedildi'][$verification->status] ?? 'İnceleniyor' }}</span></td>
                                            <td class="text-slate-500">{{ $verification->created_at->format('d.m.Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <x-empty-state icon="badge-check" title="Henüz atanmış doğrulama yok" />
                    @endif
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h2 class="card-title">Kullanıcı aktiviteleri</h2></div>
                @include('admin.activity._list', ['activities' => $activities, 'showIp' => true])
            </div>
        </div>

        <aside class="card self-start">
            <div class="flex flex-col items-center border-b border-slate-100 p-6 text-center">
                <span class="avatar size-16 text-lg">{{ $user->initials() }}</span>
                <p class="mt-3 font-semibold">{{ $user->name }}</p>
                <p class="text-sm text-slate-500">{{ $user->job_title ?: $user->roleLabel() }}</p>
            </div>
            <dl class="divide-y divide-slate-100 px-5">
                <div class="dl-row"><dt>Kurum</dt><dd>@if ($user->company)<a href="{{ route('admin.companies.show', $user->company) }}" class="link">{{ $user->company->name }}</a>@else — @endif</dd></div>
                <div class="dl-row"><dt>Telefon</dt><dd>{{ $user->phone ?: '—' }}</dd></div>
                <div class="dl-row"><dt>E-posta doğrulama</dt><dd>{{ $user->email_verified_at ? $user->email_verified_at->format('d.m.Y') : 'Doğrulanmadı' }}</dd></div>
                <div class="dl-row"><dt>Son giriş</dt><dd>{{ $user->last_login_at?->format('d.m.Y H:i') ?? 'Hiç' }}</dd></div>
                <div class="dl-row"><dt>Kayıt</dt><dd>{{ $user->created_at->format('d.m.Y') }}</dd></div>
            </dl>
        </aside>
    </div>
</x-app-layout>
