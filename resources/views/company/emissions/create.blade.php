<x-app-layout title="Yeni Emisyon Kaynağı">
    <x-page-header title="Yeni emisyon kaynağı" description="Tüketim verisini girin; emisyon, resmî faktörlerle otomatik hesaplanır." :back="route('company.emissions.index')" />

    <form method="POST" action="{{ route('company.emissions.store') }}">
        @csrf
        @include('company.emissions._form')
    </form>
</x-app-layout>
