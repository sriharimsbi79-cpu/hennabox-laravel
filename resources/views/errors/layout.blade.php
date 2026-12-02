{{--
    Error pages. Standalone on purpose: no database, session or sign-in calls,
    so they still show when those are what broke.
--}}
@php
    $wa = 'https://wa.me/'.config('hennabox.whatsapp').'?text='.rawurlencode('Hi Henna Box! The website showed an error: '.$code);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · Henna Box</title>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Rozha+One&display=swap">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-background px-4 py-10 font-sans text-foreground antialiased">
    <main class="w-full max-w-md text-center">
        <a href="/" class="inline-flex items-center gap-2.5 font-display text-2xl"><x-leaf /> Henna Box</a>
        <p class="mt-10 font-display text-7xl text-accent">{{ $code }}</p>
        <h1 class="mt-3 font-display text-3xl leading-tight">{{ $title }}</h1>
        <p class="mt-3 text-muted-foreground">{{ $text }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @if ($retry ?? false)
                <a href="" onclick="location.reload(); return false;"
                   class="inline-flex items-center justify-center rounded-full bg-primary px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105">Try again</a>
            @endif
            <a href="/" class="inline-flex items-center justify-center rounded-full {{ ($retry ?? false) ? 'border border-border bg-card text-foreground hover:border-accent hover:text-accent' : 'bg-primary text-primary-foreground hover:brightness-105' }} px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] transition">Go home</a>
        </div>
        <p class="mt-8 text-sm text-muted-foreground">Need help? <a href="{{ $wa }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:underline">WhatsApp us</a></p>
    </main>
</body>
</html>
