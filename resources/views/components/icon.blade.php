{{-- Lucide icon from resources/svg/<name>.svg. Usage: <x-icon name="house" class="size-5" /> --}}
@props(['name'])
@php
    $svg = file_get_contents(resource_path("svg/{$name}.svg"));
    $svg = preg_replace('/<!--.*?-->\s*/s', '', $svg);
    $svg = preg_replace(
        '/<svg\b[^>]*>/',
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" '
            .$attributes->merge(['aria-hidden' => 'true'])->toHtml().'>',
        $svg,
        1,
    );
@endphp
{!! $svg !!}
