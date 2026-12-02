{{-- Small centred card for admin sign-in, password reset and "no access". --}}
@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Henna Box admin</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Rozha+One&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-background px-4 py-10 font-sans text-foreground antialiased">
    <div class="relative w-full max-w-md rounded-3xl border border-border bg-card p-7 md:p-9">
        <div class="pointer-events-none absolute inset-[7px] rounded-[18px] border border-primary/30"></div>
        <div class="relative">
            <p class="font-display text-2xl">Henna Box</p>
            {{ $slot }}
        </div>
    </div>
</body>
</html>
