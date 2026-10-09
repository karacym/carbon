<x-app-layout title="Yeni Kurum">
    <x-page-header title="Yeni kurum" description="Kurumu oluşturduktan sonra Kullanıcılar bölümünden kurum kullanıcısı ekleyebilirsiniz." :back="route('admin.companies.index')" />

    <form method="POST" action="{{ route('admin.companies.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.companies._form')
    </form>
</x-app-layout>
