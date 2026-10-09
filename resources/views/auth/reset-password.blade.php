<x-guest-layout title="Yeni Şifre" heading="Yeni şifre belirleyin" subheading="Hesabınız için güçlü bir şifre seçin.">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.input name="email" type="email" label="E-posta" :value="$request->email" required autocomplete="username" />
        <x-form.input name="password" type="password" label="Yeni şifre" required autocomplete="new-password" autofocus />
        <x-form.input name="password_confirmation" type="password" label="Yeni şifre (tekrar)" required autocomplete="new-password" />
        <button type="submit" class="btn btn-primary btn-lg w-full">Şifreyi Güncelle</button>
    </form>
</x-guest-layout>
