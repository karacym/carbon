@props(['name', 'stroke' => null])
{!! \App\Support\Icon::svg($name, $attributes->get('class', 'size-5'), $stroke) !!}
