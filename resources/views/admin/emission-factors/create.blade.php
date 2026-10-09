<x-app-layout title="Yeni Emisyon Faktörü">
    <x-page-header title="Yeni emisyon faktörü" :back="route('admin.emission-factors.index')" />

    <form action="{{ route('admin.emission-factors.store') }}" method="POST">
        @csrf
        @include('admin.emission-factors._form')
    </form>
</x-app-layout>
