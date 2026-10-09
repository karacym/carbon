@props(['name', 'title' => null, 'maxWidth' => 'lg', 'show' => false])
@php
    $width = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        '4xl' => 'sm:max-w-4xl',
        '6xl' => 'sm:max-w-6xl',
    ][$maxWidth];
@endphp
<div x-data="{ show: @js($show) }"
     x-on:open-modal.window="if ($event.detail === '{{ $name }}') show = true"
     x-on:close-modal.window="if ($event.detail === '{{ $name }}') show = false"
     x-on:keydown.escape.window="show = false"
     x-show="show" x-cloak
     class="fixed inset-0 z-[70] overflow-y-auto px-4 py-6 sm:px-0" role="dialog" aria-modal="true">
    <div x-show="show" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="show = false"></div>
    <div x-show="show" x-trap.inert.noscroll="show"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 sm:scale-95"
         class="relative mx-auto mt-[8vh] w-full {{ $width }} overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200">
        @if ($title)
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                <button type="button" class="btn-icon" @click="show = false" aria-label="Kapat"><x-icon name="x" class="size-4" /></button>
            </div>
        @endif
        {{ $slot }}
    </div>
</div>
