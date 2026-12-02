{{--
    Public site layout: header with menu drawer, footer, floating WhatsApp
    button and the phone bottom tab bar.

    <x-layouts.site title="..." description="...">...</x-layouts.site>
--}}
@props([
    'title' => 'Henna Box · Fresh henna hair colour takeaway',
    'description' => 'Order a fresh henna hair colour box, choose your soak time and pick it up from your nearest store, 6 AM to 9 PM.',
    'whatsappDesktopOnly' => false,
])
@php
    $here = match (true) {
        request()->is('/') => 'home',
        request()->is('order*') => 'order',
        request()->is('track*') => 'track',
        request()->is('blog*') => 'blog',
        request()->is('auth*', 'account*') => 'account',
        default => '',
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Rozha+One&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen overflow-x-clip bg-background font-sans text-foreground antialiased">
    <div class="px-4 pb-28 sm:px-6 lg:px-8 lg:pb-20">
        <div class="mx-auto max-w-[1240px]">
            @include('partials.site-header', ['here' => $here])

            <main>
                {{ $slot }}
            </main>

            @include('partials.site-footer')
        </div>
    </div>

    @include('partials.whatsapp-button', ['desktopOnly' => $whatsappDesktopOnly])
    @include('partials.bottom-tabs', ['here' => $here])
</body>
</html>
