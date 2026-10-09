<x-app-layout :title="$user->name">
    <x-page-header :title="$user->name" description="Kullanıcı bilgilerini, rolünü ve erişim durumunu düzenleyin." :back="route('admin.users.show', $user)" />

    <form method="POST" action="{{ route('admin.users.update', $user) }}">
        @csrf
        @method('PUT')
        @include('admin.users._form')
    </form>

    @unless ($user->is(auth()->user()))
        <div class="mt-10 card ring-rose-200">
            <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-slate-900">Kullanıcıyı sil</p>
                    <p class="text-sm text-slate-500">Geçmiş kayıtları korumak için silmek yerine hesabı pasifleştirmeniz önerilir.</p>
                </div>
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Kullanıcı kalıcı olarak silinecek. Emin misiniz?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger-soft"><x-icon name="trash-2" class="size-4" /> Sil</button>
                </form>
            </div>
        </div>
    @endunless
</x-app-layout>
