@props(['action', 'search' => true, 'placeholder' => 'Ara...'])
<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'flex flex-col gap-2 border-b border-slate-100 px-5 py-3 sm:flex-row sm:items-center']) }}>
    @if ($search)
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="input pl-9">
        </div>
    @endif
    {{ $slot }}
    <div class="flex gap-2">
        <button type="submit" class="btn btn-secondary">
            <x-icon name="list-filter" class="size-4" /> Filtrele
        </button>
        @if (collect(request()->except('page'))->filter()->isNotEmpty())
            <a href="{{ $action }}" class="btn btn-ghost">Temizle</a>
        @endif
    </div>
</form>
