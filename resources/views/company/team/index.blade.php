<x-app-layout title="Ekip">
    <x-page-header title="Ekip" description="Kurumunuz adına emisyon verisi girebilen ve rapor oluşturabilen kullanıcılar.">
        <x-slot:actions>
            <button type="button" class="btn btn-primary" @click="$dispatch('open-modal', 'invite')"><x-icon name="user-plus" class="size-4" /> Üye Ekle</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kullanıcı</th><th>Unvan</th><th>Son giriş</th><th>Durum</th><th class="text-right">İşlem</th></tr></thead>
                <tbody>
                    @foreach ($members as $member)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="avatar size-9 text-xs">{{ $member->initials() }}</span>
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $member->name }} @if ($member->is(auth()->user()))<span class="badge badge-slate ml-1">Siz</span>@endif</p>
                                        <p class="text-xs text-slate-500">{{ $member->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $member->job_title ?: '—' }}</td>
                            <td class="text-slate-500">{{ $member->last_login_at?->diffForHumans() ?? 'Henüz giriş yapmadı' }}</td>
                            <td><span class="badge {{ $member->is_active ? 'badge-green' : 'badge-slate' }}">{{ $member->is_active ? 'Aktif' : 'Pasif' }}</span></td>
                            <td class="text-right">
                                @unless ($member->is(auth()->user()))
                                    <form method="POST" action="{{ route('company.team.toggle', $member) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-ghost btn-sm">{{ $member->is_active ? 'Devre dışı bırak' : 'Etkinleştir' }}</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <x-modal name="invite" title="Ekibe üye ekle" :show="$errors->any()">
        <form method="POST" action="{{ route('company.team.store') }}">
            @csrf
            <div class="space-y-4 p-5">
                <x-form.input name="name" label="Ad Soyad" required />
                <x-form.input name="email" type="email" label="E-posta" required />
                <x-form.input name="job_title" label="Unvan" />
                <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">Kullanıcıya şifresini belirleyebileceği bir bağlantı e-posta ile gönderilir.</p>
            </div>
            <div class="card-footer">
                <button type="button" class="btn btn-secondary" @click="$dispatch('close-modal', 'invite')">İptal</button>
                <button type="submit" class="btn btn-primary">Davet Et</button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
