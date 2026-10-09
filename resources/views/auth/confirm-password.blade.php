<x-guest-layout title="Şifre Onayı" heading="Şifrenizi onaylayın" subheading="Bu güvenli bir alandır. Devam etmeden önce lütfen şifrenizi onaylayın.">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <x-form.input name="password" type="password" label="Şifre" required autocomplete="current-password" autofocus />
        <button type="submit" class="btn btn-primary btn-lg w-full">Onayla</button>
    </form>
</x-guest-layout>
