<x-app-layout title="Aktivite Kaydı">
    <x-page-header title="Aktivite kaydı" description="Platformda yapılan tüm önemli işlemlerin denetim izi (oturum açma, veri girişi, rapor, doğrulama, yönetim)." />

    <div class="card">
        <x-filter-bar :action="route('admin.activity.index')" placeholder="Açıklamada ara...">
            <select name="group" class="select sm:w-48">
                <option value="">Tüm işlemler</option>
                @foreach ($groups as $key => $label)
                    <option value="{{ $key }}" @selected(request('group') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="company" class="select sm:w-56">
                <option value="">Tüm kurumlar</option>
                @foreach ($companies as $id => $name)
                    <option value="{{ $id }}" @selected((string) request('company') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </x-filter-bar>

        @include('admin.activity._list', ['activities' => $activities, 'showIp' => true])

        {{ $activities->links() }}
    </div>
</x-app-layout>
