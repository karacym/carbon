@if ($activities->isNotEmpty())
    <ul class="divide-y divide-slate-100">
        @foreach ($activities as $activity)
            <li class="flex items-start gap-3 px-5 py-3">
                <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon :name="$activity->icon()" class="size-4" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm text-slate-800">{{ $activity->description }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $activity->user?->name ?? 'Sistem' }}
                        @if ($activity->company) · {{ $activity->company->name }} @endif
                        @if (! empty($showIp) && $activity->ip_address) · <span class="font-mono">{{ $activity->ip_address }}</span> @endif
                    </p>
                </div>
                <time class="shrink-0 text-xs whitespace-nowrap text-slate-400" datetime="{{ $activity->created_at?->toIso8601String() }}" title="{{ $activity->created_at?->format('d.m.Y H:i') }}">{{ $activity->created_at?->diffForHumans() }}</time>
            </li>
        @endforeach
    </ul>
@else
    <x-empty-state icon="activity" title="Henüz aktivite yok" />
@endif
