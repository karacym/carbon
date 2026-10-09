<x-app-layout title="Kullanıcılar">
    <x-page-header title="Kullanıcılar" description="Yöneticiler, kurum kullanıcıları ve bağımsız doğrulayıcılar.">
        <x-slot:actions>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="user-plus" class="size-4" /> Kullanıcı Ekle</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 flex flex-wrap gap-2">
        <a href="{{ route('admin.users.index') }}" @class(['tab', 'tab-active' => ! request('role')])>Tümü <span class="ml-1 text-slate-400">{{ $roleCounts->sum() }}</span></a>
        @foreach (\App\Models\User::ROLES as $key => $label)
            <a href="{{ route('admin.users.index', ['role' => $key]) }}" @class(['tab', 'tab-active' => request('role') === $key])>{{ $label }} <span class="ml-1 text-slate-400">{{ $roleCounts[$key] ?? 0 }}</span></a>
        @endforeach
    </div>

    <div class="card">
        <x-filter-bar :action="route('admin.users.index')" placeholder="Ad veya e-posta...">
            @if (request('role'))<input type="hidden" name="role" value="{{ request('role') }}">@endif
            <select name="status" class="select sm:w-36">
                <option value="">Tüm durumlar</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Pasif</option>
            </select>
        </x-filter-bar>

        @if ($users->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kullanıcı</th><th>Rol</th><th>Kurum</th><th>Son giriş</th><th>Durum</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.users.show', $user) }}" class="flex items-center gap-3">
                                        <span class="avatar size-9 text-xs">{{ $user->initials() }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-slate-900 hover:text-brand-700">{{ $user->name }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                        </div>
                                    </a>
                                </td>
                                <td><span class="badge {{ ['admin' => 'badge-red', 'verifier' => 'badge-violet'][$user->role] ?? 'badge-blue' }}">{{ $user->roleLabel() }}</span></td>
                                <td>
                                    @if ($user->company)
                                        <a href="{{ route('admin.companies.show', $user->company) }}" class="hover:text-brand-700">{{ $user->company->name }}</a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-slate-500">{{ $user->last_login_at?->diffForHumans() ?? 'Hiç' }}</td>
                                <td><span class="badge {{ $user->is_active ? 'badge-green' : 'badge-slate' }}">{{ $user->is_active ? 'Aktif' : 'Pasif' }}</span></td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn-icon" title="Düzenle"><x-icon name="pencil" class="size-4" /></a>
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn-icon" title="Detay"><x-icon name="chevron-right" class="size-4" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        @else
            <x-empty-state icon="users" title="Kullanıcı bulunamadı" />
        @endif
    </div>
</x-app-layout>
