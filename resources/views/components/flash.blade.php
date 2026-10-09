@php
    $messages = collect([
        'success' => session('success') ?? session('status'),
        'error' => session('error'),
        'warning' => session('warning'),
        'info' => session('info'),
    ])->filter(fn ($m) => is_string($m) && $m !== '' && ! in_array($m, ['verification-link-sent', 'profile-updated', 'password-updated'], true));
@endphp

@if ($messages->isNotEmpty())
    <div class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 sm:top-20 sm:right-6 sm:left-auto sm:items-end">
        @foreach ($messages as $type => $message)
            @php
                [$icon, $tone] = match ($type) {
                    'success' => ['circle-check', 'text-emerald-500'],
                    'error' => ['circle-x', 'text-rose-500'],
                    'warning' => ['triangle-alert', 'text-amber-500'],
                    default => ['info', 'text-sky-500'],
                };
            @endphp
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, {{ $type === 'error' ? 9000 : 5000 }})" x-show="show"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
                 class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl bg-white p-4 shadow-lg ring-1 ring-slate-200">
                <x-icon :name="$icon" class="mt-0.5 size-5 shrink-0 {{ $tone }}" />
                <p class="flex-1 text-sm text-slate-700">{{ $message }}</p>
                <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600" aria-label="Kapat">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        @endforeach
    </div>
@endif
