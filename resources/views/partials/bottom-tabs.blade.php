{{-- Bottom tab bar, phones and tablets only. Pages keep pb-28 so it never covers content. --}}
@php
    $tabs = [
        ['key' => 'home', 'url' => url('/'), 'icon' => 'house', 'label' => 'Home'],
        ['key' => 'order', 'url' => url('/order'), 'icon' => 'shopping-bag', 'label' => 'Order'],
        ['key' => 'track', 'url' => url('/track'), 'icon' => 'package-search', 'label' => 'Track'],
        ['key' => 'blog', 'url' => url('/blog'), 'icon' => 'book-open', 'label' => 'Messy Look'],
        auth()->check()
            ? ['key' => 'account', 'url' => route('account'), 'icon' => 'user-round', 'label' => 'Account']
            : ['key' => 'account', 'url' => route('login'), 'icon' => 'user-round', 'label' => 'Sign in'],
    ];
@endphp
<nav aria-label="Quick links" class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-card/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden">
    <div class="mx-auto flex max-w-[560px] items-stretch px-1">
        @foreach ($tabs as $tab)
            @php $active = $here === $tab['key']; @endphp
            <a href="{{ $tab['url'] }}" @if ($active) aria-current="page" @endif
               class="flex flex-1 flex-col items-center gap-1 py-2 text-[11px] font-medium transition {{ $active ? 'text-accent' : 'text-muted-foreground hover:text-foreground' }}">
                <span class="relative flex flex-col items-center gap-1">
                    @if ($active)
                        <span class="absolute -top-2 h-0.5 w-6 rounded-full bg-accent"></span>
                    @endif
                    <x-icon :name="$tab['icon']" class="size-5" /> {{ $tab['label'] }}
                </span>
            </a>
        @endforeach
    </div>
</nav>
