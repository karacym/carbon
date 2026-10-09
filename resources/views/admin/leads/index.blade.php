<x-app-layout title="Satış Talepleri">
    <x-page-header title="Satış talepleri" description="Açılış sayfasındaki demo / teklif formundan gelen potansiyel müşteriler." />

    <div class="mb-6 flex flex-wrap gap-2">
        <a href="{{ route('admin.leads.index') }}" @class(['tab', 'tab-active' => ! request('status')])>Tümü <span class="ml-1 text-slate-400">{{ $counts->sum() }}</span></a>
        @foreach (\App\Models\Lead::STATUSES as $key => $label)
            <a href="{{ route('admin.leads.index', ['status' => $key]) }}" @class(['tab', 'tab-active' => request('status') === $key])>{{ $label }} <span class="ml-1 text-slate-400">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
    </div>

    <div class="card">
        <x-filter-bar :action="route('admin.leads.index')" placeholder="Ad, kurum veya e-posta...">
            @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <select name="interest" class="select sm:w-48">
                <option value="">Tüm konular</option>
                @foreach (\App\Models\Lead::INTERESTS as $key => $label)
                    <option value="{{ $key }}" @selected(request('interest') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </x-filter-bar>

        @if ($leads->isNotEmpty())
            <ul class="divide-y divide-slate-100">
                @foreach ($leads as $lead)
                    <li x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="flex w-full items-center gap-4 px-5 py-4 text-left hover:bg-slate-50">
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2 font-medium text-slate-900">
                                    {{ $lead->organization }}
                                    @if ($lead->organization_type)<span class="badge badge-slate">{{ $lead->organization_type->shortLabel() }}</span>@endif
                                    @if ($lead->size_segment)<span class="badge badge-slate">{{ $lead->size_segment->shortLabel() }}</span>@endif
                                </p>
                                <p class="mt-0.5 truncate text-sm text-slate-500">{{ $lead->name }} · {{ $lead->email }}{{ $lead->phone ? ' · '.$lead->phone : '' }}</p>
                            </div>
                            <span class="hidden text-sm text-slate-500 md:block">{{ $lead->interestLabel() }}</span>
                            <span class="badge {{ $lead->statusBadge() }}">{{ $lead->statusLabel() }}</span>
                            <span class="hidden w-24 text-right text-xs text-slate-400 sm:block">{{ $lead->created_at->diffForHumans() }}</span>
                            <x-icon name="chevron-down" class="size-4 text-slate-400" />
                        </button>
                        <div x-show="open" x-collapse x-cloak>
                            <div class="grid gap-6 border-t border-slate-100 bg-slate-50/60 px-5 py-5 lg:grid-cols-2">
                                <div>
                                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Mesaj</p>
                                    <p class="mt-2 text-sm whitespace-pre-line text-slate-700">{{ $lead->message ?: 'Mesaj bırakılmadı.' }}</p>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <a href="mailto:{{ $lead->email }}" class="btn btn-secondary btn-sm"><x-icon name="mail" class="size-4" /> E-posta gönder</a>
                                        @if ($lead->phone)
                                            <a href="tel:{{ preg_replace('/\s+/', '', $lead->phone) }}" class="btn btn-secondary btn-sm"><x-icon name="phone" class="size-4" /> Ara</a>
                                        @endif
                                    </div>
                                    <p class="mt-4 text-xs text-slate-400">{{ $lead->created_at->format('d.m.Y H:i') }} · IP {{ $lead->ip_address ?? '—' }}</p>
                                </div>
                                <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="space-y-3">
                                    @csrf @method('PATCH')
                                    <x-form.select name="status" :id="'status_'.$lead->id" label="Durum" :options="\App\Models\Lead::STATUSES" :value="$lead->status" />
                                    <x-form.textarea name="notes" :id="'notes_'.$lead->id" label="Satış notları" :value="$lead->notes" rows="3" />
                                    <div class="flex justify-between">
                                        <button type="submit" form="delete-lead-{{ $lead->id }}" class="btn btn-ghost btn-sm text-rose-600">Sil</button>
                                        <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                                    </div>
                                </form>
                                <form id="delete-lead-{{ $lead->id }}" method="POST" action="{{ route('admin.leads.destroy', $lead) }}" onsubmit="return confirm('Bu talep silinsin mi?')" class="hidden">
                                    @csrf @method('DELETE')
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            {{ $leads->links() }}
        @else
            <x-empty-state icon="inbox" title="Talep bulunamadı" description="Açılış sayfasındaki form üzerinden gelen talepler burada listelenir." />
        @endif
    </div>
</x-app-layout>
