<x-app-layout title="Referans Faktör Kütüphanesi">
    <x-page-header title="Referans faktör kütüphanesi" description="Ulusal ve uluslararası resmî kaynaklardan derlenmiş emisyon faktörlerini inceleyip kütüphanenize ekleyin." :back="route('admin.emission-factors.index')">
        <x-slot:actions>
            <form action="{{ route('admin.emission-factors.research.collect-all') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary"><x-icon name="library" class="size-4" /> Tüm Faktörleri İncele</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 flex gap-3 rounded-xl bg-sky-50 p-4 text-sm text-sky-900 ring-1 ring-sky-200">
        <x-icon name="info" class="size-5 shrink-0" />
        <p>Değerler ilgili kurumların yayımladığı rehberlerden derlenmiştir. Kütüphaneye eklemeden önce güncel yayınla karşılaştırmanız önerilir; her kaynağın resmî sayfasına aşağıdan ulaşabilirsiniz.</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($sources as $source)
            <div class="card flex flex-col p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $source['name'] }}</p>
                        <p class="text-xs text-slate-500">{{ $source['full_name'] }}</p>
                    </div>
                    <span class="badge {{ $source['country'] === 'TR' ? 'badge-red' : 'badge-blue' }}">{{ $source['country'] }}</span>
                </div>
                <p class="mt-3 flex-1 text-sm text-slate-600">{{ $source['description'] }}</p>
                <dl class="mt-3 space-y-1 text-xs text-slate-500">
                    <div><span class="font-medium text-slate-700">Kapsam:</span> {{ $source['scope'] }}</div>
                    <div><span class="font-medium text-slate-700">Seviye:</span> {{ is_numeric($source['tier']) ? 'Tier '.$source['tier'] : $source['tier'] }}</div>
                </dl>
                <a href="{{ $source['url'] }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm mt-4"><x-icon name="external-link" class="size-4" /> Resmî kaynağa git</a>
            </div>
        @endforeach
    </div>
</x-app-layout>
