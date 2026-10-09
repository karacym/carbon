<x-app-layout :title="$company->name">
    <x-page-header :title="$company->name" description="Kurum bilgilerini ve abonelik durumunu düzenleyin." :back="route('admin.companies.show', $company)" />

    <form method="POST" action="{{ route('admin.companies.update', $company) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.companies._form')
    </form>

    <div class="mt-10 card ring-rose-200">
        <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-slate-900">Kurumu sil</p>
                <p class="text-sm text-slate-500">Raporu olmayan kurumlar silinebilir. Raporu olan kurumları askıya alın.</p>
            </div>
            <form method="POST" action="{{ route('admin.companies.destroy', $company) }}" onsubmit="return confirm('Kurum ve tüm kullanıcıları silinecek. Emin misiniz?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger-soft"><x-icon name="trash-2" class="size-4" /> Kurumu Sil</button>
            </form>
        </div>
    </div>
</x-app-layout>
