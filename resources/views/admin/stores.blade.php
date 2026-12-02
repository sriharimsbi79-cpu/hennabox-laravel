@php
    $editing = session('editing', old('_editing'));
@endphp
<x-layouts.admin title="Stores" :scope="\App\Support\AdminScope::from(request())">
    <div x-data="{ editing: @js($editing) }">
        <x-admin.page-title title="Stores" hint="Closed stores are hidden from the order page. Old orders keep their store.">
            <x-admin.btn type="button" x-show="editing !== 'new'" x-on:click="editing = 'new'"><x-icon name="plus" class="size-4" /> Add store</x-admin.btn>
        </x-admin.page-title>

        @include('admin.partials.form-errors')

        <div x-show="editing === 'new'" x-cloak class="mb-4">
            @include('admin.partials.store-form', ['s' => null])
        </div>

        <ul class="space-y-3">
            @foreach ($stores as $s)
                <li>
                    <div x-show="editing !== @js($s->id)" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-card p-4">
                        <div>
                            <p class="flex items-center gap-2 font-display text-lg">{{ $s->name }} @unless ($s->active) <x-admin.badge>Closed</x-admin.badge> @endunless</p>
                            <p class="text-sm text-muted-foreground">{{ $s->address }}, {{ $s->town }} – {{ $s->pincode }}</p>
                            @if ($s->maps_url)
                                <a href="{{ $s->maps_url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1 text-sm text-accent hover:underline"><x-icon name="external-link" class="size-3.5" /> Google Maps</a>
                            @endif
                        </div>
                        <div class="flex gap-2">
                            <x-admin.btn type="button" variant="outline" x-on:click="editing = {{ \Illuminate\Support\Js::from($s->id) }}">Edit</x-admin.btn>
                            <form method="POST" action="{{ route('admin.stores.destroy', $s) }}"
                                  onsubmit="return confirm(@js('Delete '.$s->name."?\n\nIt will be removed from the order page and admin. Old orders keep the store name. Staff of this store lose access."))">
                                @csrf @method('DELETE')
                                <x-admin.btn variant="danger" aria-label="Delete {{ $s->name }}"><x-icon name="trash-2" class="size-4" /> Delete</x-admin.btn>
                            </form>
                        </div>
                    </div>
                    <div x-show="editing === @js($s->id)" x-cloak>
                        @include('admin.partials.store-form', ['s' => $s])
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-layouts.admin>
