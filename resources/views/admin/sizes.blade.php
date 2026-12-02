@use('App\Support\Catalog')
@php $editing = session('editing', old('_editing')); @endphp
<x-layouts.admin title="Box sizes" :scope="\App\Support\AdminScope::from(request())">
    <div x-data="{ editing: @js($editing) }">
        <x-admin.page-title title="Box sizes" hint="Prices are in rupees. The name cannot be changed later because orders use it.">
            <x-admin.btn type="button" x-show="editing !== 'new'" x-on:click="editing = 'new'"><x-icon name="plus" class="size-4" /> Add size</x-admin.btn>
        </x-admin.page-title>

        @include('admin.partials.form-errors')

        <div x-show="editing === 'new'" x-cloak class="mb-4">
            @include('admin.partials.size-form', ['s' => null])
        </div>

        <ul class="space-y-3">
            @foreach ($sizes as $s)
                <li>
                    <div x-show="editing !== {{ \Illuminate\Support\Js::from($s->id) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-card p-4">
                        <div>
                            <p class="flex items-center gap-2 font-display text-lg">{{ $s->id }} · {{ $s->grams }} g @unless ($s->active) <x-admin.badge>Hidden</x-admin.badge> @endunless</p>
                            <p class="text-sm text-muted-foreground">{{ Catalog::rupees($s->price) }}@if ($s->description) · {{ $s->description }}@endif</p>
                        </div>
                        <x-admin.btn type="button" variant="outline" x-on:click="editing = {{ \Illuminate\Support\Js::from($s->id) }}">Edit</x-admin.btn>
                    </div>
                    <div x-show="editing === {{ \Illuminate\Support\Js::from($s->id) }}" x-cloak>
                        @include('admin.partials.size-form', ['s' => $s])
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-layouts.admin>
