@props(['label', 'value', 'unit' => null, 'icon' => null, 'tone' => 'brand', 'hint' => null, 'href' => null])
@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600',
        'orange' => 'bg-orange-50 text-orange-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'violet' => 'bg-violet-50 text-violet-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'card block p-5'.($href ? ' transition hover:ring-slate-300' : '')]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
        @if ($icon)
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $tones[$tone] ?? $tones['brand'] }}">
                <x-icon :name="$icon" class="size-[18px]" />
            </span>
        @endif
    </div>
    <p class="mt-2 flex items-baseline gap-1.5">
        <span class="text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ $value }}</span>
        @if ($unit)
            <span class="text-sm font-medium text-slate-500">{{ $unit }}</span>
        @endif
    </p>
    @if ($hint || isset($footer))
        <div class="mt-2 text-xs text-slate-500">{{ $footer ?? $hint }}</div>
    @endif
</{{ $tag }}>
