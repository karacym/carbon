<x-app-layout title="Ayarlar">
    <x-page-header title="Ayarlar" description="Platform genelinde kullanılan marka, iletişim ve raporlama ayarları." />

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        @foreach ($settings as $group => $groupSettings)
            @php [$title, $subtitle, $icon] = $groups[$group] ?? [ucfirst($group), null, 'settings']; @endphp
            <section class="card">
                <div class="card-header">
                    <div class="flex items-center gap-3">
                        <span class="flex size-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon :name="$icon" class="size-4" /></span>
                        <div>
                            <h2 class="card-title">{{ $title }}</h2>
                            @if ($subtitle)<p class="card-subtitle">{{ $subtitle }}</p>@endif
                        </div>
                    </div>
                </div>
                <div class="card-body grid gap-5 md:grid-cols-2">
                    @foreach ($groupSettings as $setting)
                        <div @class(['md:col-span-2' => $setting->type === 'textarea'])>
                            <label for="{{ $setting->key }}" class="label">{{ $setting->label }}</label>
                            @if ($setting->type === 'textarea')
                                <textarea id="{{ $setting->key }}" name="{{ $setting->key }}" rows="3" class="textarea">{{ old($setting->key, $setting->value) }}</textarea>
                            @elseif ($setting->type === 'image')
                                <div class="flex items-center gap-4">
                                    @if ($setting->value)
                                        <img src="{{ asset('storage/'.$setting->value) }}" alt="" class="h-12 w-auto rounded-lg bg-slate-50 p-1 ring-1 ring-slate-200">
                                    @endif
                                    <input id="{{ $setting->key }}" type="file" name="{{ $setting->key }}" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                                </div>
                            @else
                                <input id="{{ $setting->key }}" type="{{ in_array($setting->type, ['email', 'url', 'number', 'tel']) ? $setting->type : 'text' }}" name="{{ $setting->key }}" value="{{ old($setting->key, $setting->value) }}" class="input">
                            @endif
                            @if ($setting->description)<p class="help">{{ $setting->description }}</p>@endif
                            @error($setting->key) <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary btn-lg"><x-icon name="check" class="size-4" /> Ayarları Kaydet</button>
        </div>
    </form>
</x-app-layout>
