<x-app-layout title="Emisyon Kaynağını Düzenle">
    <x-page-header :title="$emission->name" description="Emisyon kaynağını düzenleyin." :back="route('company.emissions.index', ['year' => $emission->year])">
        <x-slot:meta>
            <div class="mt-2 flex items-center gap-2">
                <span class="badge badge-slate">Kapsam {{ $emission->scope }}</span>
                @if ($emission->iso_category)<span class="badge badge-slate">ISO {{ $emission->iso_category }}</span>@endif
                <span class="badge {{ ['draft' => 'badge-slate', 'locked' => 'badge-blue', 'verified' => 'badge-green'][$emission->status] ?? 'badge-slate' }}">{{ $emission->status_display }}</span>
            </div>
        </x-slot:meta>
    </x-page-header>

    @unless ($emission->isEditable())
        <div class="mb-6 flex items-start gap-3 rounded-xl bg-sky-50 p-4 text-sm text-sky-900 ring-1 ring-sky-200">
            <x-icon name="lock" class="mt-0.5 size-5 shrink-0 text-sky-600" />
            <p>{{ $emission->getLockStatusMessage() ?? 'Bu emisyon kaynağı kilitli olduğu için düzenlenemez.' }} Rapor verilerinin bütünlüğü için kilitli kayıtlar değiştirilemez.</p>
        </div>
    @endunless

    <form method="POST" action="{{ route('company.emissions.update', $emission) }}">
        @csrf
        @method('PUT')
        @include('company.emissions._form', ['emission' => $emission])
    </form>
</x-app-layout>
