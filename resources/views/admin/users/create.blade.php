<x-app-layout title="Yeni Kullanıcı">
    <x-page-header title="Yeni kullanıcı" :back="route('admin.users.index')" />

    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        @include('admin.users._form')
    </form>
</x-app-layout>
