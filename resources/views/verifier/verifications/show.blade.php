@php
    $risk = $verification->report_risk_score;
    $riskDetails = $verification->report_risk_details ?? [];
    $riskLevel = match (true) {
        $risk === null => null,
        $risk >= 76 => ['Kritik', 'badge-red', 'bg-rose-500', 'Yerinde denetim zorunlu. Belgeler yetersiz veya veriler tutarsız.'],
        $risk >= 51 => ['Yüksek', 'badge-orange', 'bg-orange-500', 'Yerinde denetim önerilir. Ayrıntılı belge incelemesi gerekli.'],
        $risk >= 21 => ['Orta', 'badge-amber', 'bg-amber-500', 'Belgeler ayrıntılı incelenmeli; ek belge istenebilir.'],
        default => ['Düşük', 'badge-green', 'bg-emerald-500', 'Masa başı inceleme yeterli. Belgeler ve veriler tutarlı görünüyor.'],
    };
    $issues = array_merge(
        $riskDetails['document_risk']['issues'] ?? [],
        $riskDetails['data_consistency']['issues'] ?? [],
        $riskDetails['year_over_year']['issues'] ?? [],
        $riskDetails['sector_comparison']['issues'] ?? [],
    );
    $isPending = $verification->status === 'pending';
    $scopeNames = ['1' => ['Kapsam 1', 'bg-orange-500'], '2' => ['Kapsam 2', 'bg-sky-500'], '3' => ['Kapsam 3', 'bg-violet-500']];
@endphp
<x-app-layout :title="$report->report_code">
    <x-page-header :title="$report->company->name" :back="route('verifier.verifications.index', ['status' => $verification->status])">
        <x-slot:meta>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="font-mono text-xs">{{ $report->report_code }}</span>
                <span class="badge {{ ['approved' => 'badge-green', 'rejected' => 'badge-red'][$verification->status] ?? 'badge-amber' }}">{{ $verification->status_label }}</span>
                <span>· {{ $report->report_type_display }} {{ $report->year }} · {{ $verification->created_at->format('d.m.Y') }} tarihinde atandı</span>
            </div>
        </x-slot:meta>
        <x-slot:actions>
            @if ($report->pdf_path_en)
                <a href="{{ route('verifier.reports.download-en', $report) }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> PDF (EN)</a>
            @endif
            @if ($report->pdf_path)
                <a href="{{ route('verifier.reports.download', $report) }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> PDF (TR)</a>
            @endif
            @if ($isPending)
                <a href="#karar" class="btn btn-primary"><x-icon name="gavel" class="size-4" /> Karar Ver</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('reports.partials.totals')

    <div class="mt-6 grid gap-6 xl:grid-cols-3" x-data="verifierReview">
        <div class="space-y-6 xl:col-span-2">
            <div class="card">
                <div class="card-header">
                    <div><h2 class="card-title">Emisyon kaynakları ve kanıt belgeler</h2><p class="card-subtitle">Rapor anındaki dondurulmuş veriler</p></div>
                </div>
                @foreach ($scopeNames as $scope => [$name, $dot])
                    @php $rows = $sources[$scope] ?? collect(); @endphp
                    @continue($rows->isEmpty())
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-5 py-2.5">
                        <p class="flex items-center gap-2 text-sm font-semibold"><span class="scope-dot {{ $dot }}"></span>{{ $name }}</p>
                        <p class="text-sm font-semibold tabular-nums">{{ tco2($rows->sum('total_emission')) }} t</p>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Kategori</th><th class="text-right">Miktar</th><th class="text-right">Emisyon</th><th>Belgeler</th><th>Risk</th></tr></thead>
                            <tbody>
                                @foreach ($rows as $source)
                                    @php
                                        $docs = $source->supporting_documents ?? [];
                                        $sourceRisk = (int) ($source->risk_score ?? 0);
                                    @endphp
                                    <tr>
                                        <td>
                                            <p class="font-medium text-slate-900">{{ $source->category }}</p>
                                            @if ($source->description)<p class="text-xs text-slate-500">{{ str($source->description)->limit(60) }}</p>@endif
                                        </td>
                                        <td class="text-right whitespace-nowrap tabular-nums">{{ num_tr($source->amount) }} <span class="text-xs text-slate-400">{{ $source->unit }}</span></td>
                                        <td class="text-right font-semibold whitespace-nowrap tabular-nums">{{ tco2($source->total_emission, 3) }} t</td>
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if (count($docs))
                                                    <button type="button" class="badge {{ $source->documents_verified ? 'badge-green' : 'badge-blue' }} cursor-pointer hover:opacity-80"
                                                            @click="openDocs(@js($source->emission_source_id), @js($source->category), @js(array_values($docs)))">
                                                        <x-icon name="paperclip" class="size-3" /> {{ count($docs) }} belge{{ $source->documents_verified ? ' · onaylı' : '' }}
                                                    </button>
                                                @else
                                                    <span class="badge badge-red"><x-icon name="file-x" class="size-3" /> Belge yok</span>
                                                @endif
                                                @if ($isPending && $source->emission_source_id)
                                                    <button type="button" class="badge badge-orange cursor-pointer hover:opacity-80" @click="openRequest(@js($source->emission_source_id), @js($source->category))">
                                                        <x-icon name="file-question" class="size-3" /> Talep et
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                        <td><span class="badge {{ $sourceRisk <= 20 ? 'badge-green' : ($sourceRisk <= 50 ? 'badge-amber' : 'badge-red') }}">{{ $sourceRisk }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>

            @if ($isPending)
                <section id="karar" class="card scroll-mt-24" x-data="{ action: 'approve' }">
                    <div class="card-header"><div><h2 class="card-title">Doğrulama kararı</h2><p class="card-subtitle">ISO 14064-3 doğrulama süreci</p></div></div>
                    <div class="card-body">
                        <div class="grid gap-2 sm:grid-cols-4">
                            @foreach ([
                                'approve' => ['Onayla', 'badge-check', 'bg-emerald-50 text-emerald-800 ring-2 ring-emerald-500'],
                                'docs' => ['Ek belge iste', 'file-clock', 'bg-amber-50 text-amber-800 ring-2 ring-amber-500'],
                                'visit' => ['Yerinde denetim', 'map-pin', 'bg-sky-50 text-sky-800 ring-2 ring-sky-500'],
                                'reject' => ['Reddet', 'circle-x', 'bg-rose-50 text-rose-800 ring-2 ring-rose-500'],
                            ] as $key => [$label, $icon, $activeClass])
                                <button type="button" @click="action = '{{ $key }}'"
                                        class="flex flex-col items-center gap-1.5 rounded-xl p-3 text-sm font-medium ring-1 transition"
                                        :class="action === '{{ $key }}' ? '{{ $activeClass }}' : 'text-slate-600 ring-slate-200 hover:ring-slate-300'">
                                    <x-icon :name="$icon" class="size-5" /> {{ $label }}
                                </button>
                            @endforeach
                        </div>

                        <form method="POST" action="{{ route('verifier.verifications.update', $verification) }}" class="mt-5 space-y-4">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" :value="action === 'approve' ? 'approved' : (action === 'reject' ? 'rejected' : 'pending')">
                            <input type="hidden" name="verification_type" :value="{ approve: 'desktop_review', docs: 'additional_docs_required', visit: 'site_visit', reject: 'rejected' }[action]">

                            <div x-show="action === 'docs'" x-cloak class="grid gap-4 sm:grid-cols-3">
                                <div class="sm:col-span-2">
                                    <label class="label" for="additional_documents">Talep edilen belgeler</label>
                                    <textarea id="additional_documents" name="additional_documents" rows="3" class="textarea" placeholder="Örn. 2024 yılına ait elektrik faturaları, yakıt alım irsaliyeleri" :disabled="action !== 'docs'">{{ old('additional_documents') }}</textarea>
                                    @error('additional_documents') <p class="field-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="label" for="additional_docs_deadline">Son tarih</label>
                                    <input id="additional_docs_deadline" type="date" name="additional_docs_deadline" value="{{ old('additional_docs_deadline', now()->addDays(7)->format('Y-m-d')) }}" class="input" :disabled="action !== 'docs'">
                                </div>
                            </div>

                            <div x-show="action === 'visit'" x-cloak>
                                <label class="label" for="site_visit_date">Planlanan denetim tarihi</label>
                                <input id="site_visit_date" type="date" name="site_visit_date" value="{{ old('site_visit_date') }}" class="input sm:w-60" :disabled="action !== 'visit'">
                                <p class="help">Tarih boş bırakılırsa denetim "talep edildi" olarak işaretlenir.</p>
                                @error('site_visit_date') <p class="field-error">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="label" for="notes" x-text="action === 'reject' ? 'Ret gerekçesi *' : 'Doğrulayıcı notu'"></label>
                                <textarea id="notes" name="notes" rows="3" class="textarea" :required="action === 'reject'" placeholder="Bu not kurum ve yönetim tarafından görülebilir.">{{ old('notes') }}</textarea>
                                @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="btn"
                                        :class="action === 'reject' ? 'btn-danger' : 'btn-primary'"
                                        x-text="{ approve: 'Raporu Onayla', docs: 'Belge Talebini Gönder', visit: 'Denetimi Planla', reject: 'Raporu Reddet' }[action]"
                                        @click="if (action === 'approve' && !confirm('Rapor onaylanacak ve doğrulanmış olarak yayınlanacak. Emin misiniz?')) $event.preventDefault()"></button>
                            </div>
                        </form>
                    </div>
                </section>
            @elseif ($verification->notes)
                <div class="card p-5">
                    <p class="text-sm font-semibold">Doğrulayıcı notu</p>
                    <p class="mt-2 text-sm whitespace-pre-line text-slate-700">{{ $verification->notes }}</p>
                </div>
            @endif
        </div>

        <aside class="space-y-6">
            @if ($riskLevel)
                <div class="card p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold">Risk değerlendirmesi</p>
                        <span class="badge {{ $riskLevel[1] }}">{{ $riskLevel[0] }}</span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tabular-nums">{{ $risk }}<span class="text-base text-slate-400">/100</span></p>
                    <div class="mt-3 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $riskLevel[2] }}" style="width: {{ $risk }}%"></div></div>
                    <p class="mt-3 text-sm text-slate-600">{{ $riskLevel[3] }}</p>

                    <dl class="mt-4 divide-y divide-slate-100 border-t border-slate-100">
                        @isset($riskDetails['document_risk'])
                            <div class="dl-row"><dt>Belge kapsamı</dt><dd>%{{ $riskDetails['document_risk']['document_ratio'] ?? 0 }} · {{ $riskDetails['document_risk']['sources_with_documents'] ?? 0 }}/{{ $riskDetails['document_risk']['total_sources'] ?? 0 }}</dd></div>
                        @endisset
                        @isset($riskDetails['year_over_year'])
                            <div class="dl-row"><dt>Önceki yıla göre</dt><dd>{{ ($riskDetails['year_over_year']['is_first_year'] ?? false) ? 'İlk yıl' : '%'.($riskDetails['year_over_year']['change_percent'] ?? 0) }}</dd></div>
                        @endisset
                    </dl>

                    @if ($issues)
                        <div class="mt-4 rounded-lg bg-amber-50 p-3 ring-1 ring-amber-200">
                            <p class="text-xs font-semibold text-amber-900">Tespit edilen bulgular</p>
                            <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-amber-900">
                                @foreach ($issues as $issue)<li>{{ $issue }}</li>@endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h2 class="card-title">Kurum</h2></div>
                <dl class="divide-y divide-slate-100 px-5">
                    <div class="dl-row"><dt>Tip</dt><dd>{{ $report->company->organization_type?->label() }}</dd></div>
                    <div class="dl-row"><dt>Sektör</dt><dd>{{ $report->company->sector ?: '—' }}</dd></div>
                    <div class="dl-row"><dt>Çalışan</dt><dd>{{ $report->company->employee_count ? num_tr($report->company->employee_count, 0) : '—' }}</dd></div>
                    <div class="dl-row"><dt>Konum</dt><dd>{{ collect([$report->company->city, $report->company->country])->filter()->join(', ') ?: '—' }}</dd></div>
                    <div class="dl-row"><dt>İletişim</dt><dd><a href="mailto:{{ $report->company->contact_email }}" class="link">{{ $report->company->contact_email }}</a></dd></div>
                </dl>
            </div>

            @if ($verification->site_visit_required || $verification->additional_documents_requested)
                <div class="card p-5 space-y-3 text-sm">
                    @if ($verification->site_visit_required)
                        <p class="flex items-start gap-2"><x-icon name="map-pin" class="mt-0.5 size-4 text-sky-600" /> <span>Yerinde denetim {{ $verification->site_visit_scheduled_date ? $verification->site_visit_scheduled_date->format('d.m.Y').' tarihinde planlandı' : 'talep edildi' }}.</span></p>
                    @endif
                    @if ($verification->additional_documents_requested)
                        <div class="flex items-start gap-2"><x-icon name="file-clock" class="mt-0.5 size-4 text-amber-600" />
                            <div><p>Ek belge talebi{{ $verification->additional_documents_deadline ? ' · son tarih '.$verification->additional_documents_deadline->format('d.m.Y') : '' }}</p><p class="mt-1 text-xs whitespace-pre-line text-slate-500">{{ $verification->additional_documents_requested }}</p></div>
                        </div>
                    @endif
                </div>
            @endif
        </aside>

        {{-- Belge listesi --}}
        <div x-show="docs.open" x-cloak class="fixed inset-0 z-[70] overflow-y-auto px-4 py-6" @keydown.escape.window="docs.open = false">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="docs.open = false"></div>
            <div class="relative mx-auto mt-[8vh] w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl" x-trap.noscroll="docs.open">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold" x-text="docs.title"></h3>
                    <button type="button" class="btn-icon" @click="docs.open = false"><x-icon name="x" class="size-4" /></button>
                </div>
                <ul class="max-h-[60vh] divide-y divide-slate-100 overflow-y-auto">
                    <template x-for="(doc, i) in docs.items" :key="i">
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="flex size-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon name="file-text" class="size-4" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium" x-text="doc.name ?? doc.original_name"></p>
                                <p class="text-xs text-slate-500" x-text="formatMeta(doc)"></p>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" @click="view(i, doc)"><x-icon name="eye" class="size-4" /> Görüntüle</button>
                            <a :href="docUrl(i) + '/download'" class="btn-icon" title="İndir"><x-icon name="download" class="size-4" /></a>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        {{-- Belge görüntüleyici --}}
        <div x-show="viewer.open" x-cloak class="fixed inset-0 z-[80] flex flex-col bg-slate-950/90 p-4" @keydown.escape.window="closeViewer()">
            <div class="mb-3 flex items-center justify-between text-white">
                <p class="truncate font-medium" x-text="viewer.title"></p>
                <button type="button" class="rounded-lg p-2 hover:bg-white/10" @click="closeViewer()"><x-icon name="x" class="size-5" /></button>
            </div>
            <iframe :src="viewer.url" class="flex-1 rounded-xl bg-white"></iframe>
        </div>

        {{-- Belge talebi --}}
        <div x-show="request.open" x-cloak class="fixed inset-0 z-[70] overflow-y-auto px-4 py-6" @keydown.escape.window="request.open = false">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="request.open = false"></div>
            <form class="relative mx-auto mt-[8vh] w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl" x-trap.noscroll="request.open" @submit.prevent="sendRequest()">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold">Belge talep et</h3>
                    <button type="button" class="btn-icon" @click="request.open = false"><x-icon name="x" class="size-4" /></button>
                </div>
                <div class="space-y-4 p-5">
                    <p class="rounded-lg bg-slate-50 p-3 text-sm">Emisyon kaynağı: <span class="font-semibold" x-text="request.category"></span></p>
                    <div>
                        <label class="label" for="req_message">Talep edilen belgeler *</label>
                        <textarea id="req_message" x-model="request.message" rows="4" class="textarea" required placeholder="Örn. Fatura, irsaliye, sayaç okuma tutanağı"></textarea>
                    </div>
                    <div>
                        <label class="label" for="req_deadline">Son tarih</label>
                        <input id="req_deadline" type="date" x-model="request.deadline" class="input sm:w-60">
                    </div>
                    <p x-show="request.error" x-text="request.error" class="field-error"></p>
                </div>
                <div class="card-footer">
                    <button type="button" class="btn btn-secondary" @click="request.open = false">İptal</button>
                    <button type="submit" class="btn btn-primary" :disabled="request.busy">Talebi Gönder</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('verifierReview', () => ({
                    docs: { open: false, title: '', sourceId: null, items: [] },
                    viewer: { open: false, title: '', url: '' },
                    request: { open: false, sourceId: null, category: '', message: '', deadline: @js(now()->addDays(7)->format('Y-m-d')), busy: false, error: '' },
                    baseUrl: @js(url('/company/emissions')),
                    openDocs(sourceId, category, items) {
                        this.docs = { open: true, title: `${category} · belgeler`, sourceId, items };
                    },
                    docUrl(i) {
                        return `${this.baseUrl}/${this.docs.sourceId}/documents/${i}`;
                    },
                    formatMeta(doc) {
                        const size = doc.size ? `${(doc.size / 1024 / 1024).toFixed(2)} MB` : '';
                        const date = doc.uploaded_at ? new Date(doc.uploaded_at).toLocaleDateString('tr-TR') : '';
                        return [size, date].filter(Boolean).join(' · ');
                    },
                    view(i, doc) {
                        this.viewer = { open: true, title: doc.name ?? doc.original_name, url: this.docUrl(i) };
                        this.docs.open = false;
                    },
                    closeViewer() {
                        this.viewer = { open: false, title: '', url: '' };
                    },
                    openRequest(sourceId, category) {
                        Object.assign(this.request, { open: true, sourceId, category, message: '', error: '' });
                    },
                    async sendRequest() {
                        this.request.busy = true;
                        this.request.error = '';
                        try {
                            await window.axios.post(@js(route('verifier.verifications.document-request', $verification)), {
                                emission_source_id: this.request.sourceId,
                                message: this.request.message,
                                deadline: this.request.deadline,
                            });
                            window.location.reload();
                        } catch (e) {
                            this.request.error = e.response?.data?.message ?? 'Talep gönderilemedi.';
                        } finally {
                            this.request.busy = false;
                        }
                    },
                }));
            });
        </script>
    @endpush
</x-app-layout>
