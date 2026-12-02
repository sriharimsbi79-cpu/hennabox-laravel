{{-- Placeholder for pages built in later phases. --}}
<x-layouts.site :title="$page.' · Henna Box'">
    <section class="mx-auto max-w-[560px] py-16 text-center md:py-24">
        <p class="text-xs uppercase tracking-[0.22em] text-accent">Coming soon</p>
        <h1 class="mt-4 font-display text-4xl leading-tight md:text-5xl">{{ $page }}</h1>
        <p class="mt-4 text-muted-foreground">This page is being moved to the new Henna Box website. Meanwhile, message us on WhatsApp and we will help you.</p>
        <a href="{{ \App\Support\Catalog::whatsappUrl("Hi Henna Box! I need help with: {$page}") }}" target="_blank" rel="noopener noreferrer"
           class="mt-8 inline-flex items-center justify-center gap-2 rounded-full bg-primary px-7 py-4 text-sm font-semibold uppercase tracking-[0.12em] text-primary-foreground transition hover:brightness-105">
            <x-icon name="message-circle" class="size-4" /> Chat on WhatsApp
        </a>
    </section>
</x-layouts.site>
