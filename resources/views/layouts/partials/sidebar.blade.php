<div class="flex grow flex-col overflow-y-auto bg-slate-950 px-4 pb-4 text-slate-300">
    <div class="flex h-16 shrink-0 items-center px-2">
        <a href="{{ route($homeRoute) }}" class="flex items-center gap-2.5">
            <x-logo-mark class="size-8" />
            <span class="text-lg font-semibold tracking-tight text-white">{{ $siteName }}</span>
        </a>
    </div>

    @if ($user->role === 'company' && $user->company)
        <div class="mb-4 flex items-center gap-3 rounded-xl bg-white/5 p-3 ring-1 ring-white/10">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-500/15 text-sm font-semibold text-brand-300">
                {{ $user->company->initials() }}
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-white">{{ $user->company->name }}</p>
                <p class="truncate text-xs text-slate-400">
                    {{ $user->company->organization_type?->shortLabel() }} · {{ $user->company->plan?->label() }} paket
                </p>
            </div>
        </div>
    @endif

    <nav class="flex flex-1 flex-col gap-6">
        @foreach ($navigation as $group)
            <div>
                @if ($group['label'])
                    <p class="mb-1.5 px-3 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">{{ $group['label'] }}</p>
                @endif
                <ul class="space-y-0.5">
                    @foreach ($group['items'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @class([
                                'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                                'bg-white/10 text-white' => $item['active'],
                                'text-slate-400 hover:bg-white/5 hover:text-white' => ! $item['active'],
                            ])>
                                <x-icon :name="$item['icon']" @class([
                                    'size-[18px] shrink-0',
                                    'text-brand-400' => $item['active'],
                                    'text-slate-500 group-hover:text-slate-300' => ! $item['active'],
                                ]) />
                                <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                @if ($item['badge'] > 0)
                                    <span class="rounded-full bg-brand-500/20 px-2 py-0.5 text-[11px] font-semibold text-brand-300">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="mt-6 rounded-xl bg-gradient-to-br from-brand-500/15 to-transparent p-4 ring-1 ring-white/10">
        <div class="flex items-center gap-2 text-sm font-semibold text-white">
            <x-icon name="life-buoy" class="size-4 text-brand-400" /> Destek
        </div>
        <p class="mt-1 text-xs leading-relaxed text-slate-400">Sorularınız için uzman ekibimize ulaşın.</p>
        <a href="mailto:{{ $siteContact['email'] }}" class="mt-2 inline-block text-xs font-medium text-brand-300 hover:text-brand-200">{{ $siteContact['email'] }}</a>
    </div>
</div>
