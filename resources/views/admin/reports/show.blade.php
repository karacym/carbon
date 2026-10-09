<x-app-layout :title="$report->report_code">
    <x-page-header :title="$report->company->name" :back="route('admin.reports.index')">
        <x-slot:meta>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="font-mono text-xs">{{ $report->report_code }}</span>
                <span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span>
                <span>· {{ $report->report_type_display }} {{ $report->year }} · {{ $report->created_at->format('d.m.Y H:i') }}</span>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            @if ($report->pdf_path_en)
                <a href="{{ route('admin.reports.download-en', $report) }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> PDF (EN)</a>
            @endif
            @if ($report->pdf_path)
                <a href="{{ route('admin.reports.download', $report) }}" class="btn btn-primary"><x-icon name="download" class="size-4" /> PDF (TR)</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('reports.partials.totals')

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2">
            @include('reports.partials.sources')
        </div>

        <aside class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Doğrulama</h2></div>
                <div class="card-body space-y-4">
                    @if ($report->verification)
                        <dl class="divide-y divide-slate-100">
                            <div class="dl-row"><dt>Doğrulayıcı</dt><dd>{{ $report->verification->verifier?->name ?? '—' }}</dd></div>
                            <div class="dl-row"><dt>Atama</dt><dd>{{ $report->verification->created_at->format('d.m.Y H:i') }}</dd></div>
                            <div class="dl-row"><dt>Durum</dt><dd><span class="badge {{ $report->statusBadge() }}">{{ $report->statusLabel() }}</span></dd></div>
                            @if ($report->verified_at)
                                <div class="dl-row"><dt>Doğrulama tarihi</dt><dd>{{ $report->verified_at->format('d.m.Y H:i') }}</dd></div>
                            @endif
                        </dl>
                        @if ($report->verification->notes)
                            <div class="rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{{ $report->verification->notes }}</div>
                        @endif
                    @else
                        <div class="flex gap-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                            <x-icon name="user-round-search" class="size-5 shrink-0" />
                            Bu rapor bir doğrulayıcıya atanmayı bekliyor.
                        </div>
                    @endif

                    @if (! $report->verification || $report->verification->status === 'pending')
                        <form method="POST" action="{{ route('admin.reports.assign', $report) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="label" for="verifier_id">{{ $report->verification ? 'Doğrulayıcıyı değiştir' : 'Doğrulayıcı ata' }}</label>
                                <select id="verifier_id" name="verifier_id" class="select" required>
                                    <option value="">Seçin</option>
                                    @foreach ($verifiers as $verifier)
                                        <option value="{{ $verifier->id }}" @selected((int) $report->verification?->verifier_id === $verifier->id)>{{ $verifier->name }} · {{ $verifier->open_count }} açık iş</option>
                                    @endforeach
                                </select>
                                @error('verifier_id') <p class="field-error">{{ $message }}</p> @enderror
                                @if ($verifiers->isEmpty())
                                    <p class="help">Aktif doğrulayıcı yok. <a href="{{ route('admin.users.create') }}" class="link">Doğrulayıcı ekleyin</a>.</p>
                                @endif
                            </div>
                            <button type="submit" class="btn btn-primary w-full"><x-icon name="user-check" class="size-4" /> {{ $report->verification ? 'Güncelle' : 'Ata' }}</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Kurum</h2></div>
                <dl class="divide-y divide-slate-100 px-5">
                    <div class="dl-row"><dt>Kurum</dt><dd><a href="{{ route('admin.companies.show', $report->company) }}" class="link">{{ $report->company->name }}</a></dd></div>
                    <div class="dl-row"><dt>Tip</dt><dd>{{ $report->company->organization_type?->label() }}</dd></div>
                    <div class="dl-row"><dt>Sektör</dt><dd>{{ $report->company->sector ?: '—' }}</dd></div>
                    <div class="dl-row"><dt>Risk skoru</dt><dd>{{ $report->risk_score ?? '—' }}</dd></div>
                    <div class="dl-row"><dt>Public doğrulama</dt><dd>{{ $verificationStats['count'] }} kez{{ $verificationStats['last'] ? ' · son '.\Illuminate\Support\Carbon::parse($verificationStats['last'])->diffForHumans() : '' }}</dd></div>
                </dl>
            </div>

            <form method="POST" action="{{ route('admin.reports.destroy', $report) }}" onsubmit="return confirm('Rapor ve PDF dosyaları kalıcı olarak silinecek. Emin misiniz?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger-soft w-full"><x-icon name="trash-2" class="size-4" /> Raporu Sil</button>
            </form>
        </aside>
    </div>
</x-app-layout>
