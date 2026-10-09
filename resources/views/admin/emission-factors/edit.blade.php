<x-app-layout title="Emisyon Faktörü Düzenle">
    <x-page-header :title="$emissionFactor->getFullName()" description="Değişiklikler yeni emisyon kayıtlarına uygulanır; mevcut raporlar dondurulmuş faktörleri korur." :back="route('admin.emission-factors.index')" />

    <form action="{{ route('admin.emission-factors.update', $emissionFactor) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.emission-factors._form')
    </form>
</x-app-layout>
