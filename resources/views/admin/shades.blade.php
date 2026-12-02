@php $editing = session('editing', old('_editing')); @endphp
<x-layouts.admin title="Shades" :scope="\App\Support\AdminScope::from(request())">
    <div x-data="{ editing: @js($editing) }">
        <x-admin.page-title title="Shades" hint="Hide a shade when it is out of stock. The name cannot be changed later because orders use it.">
            <x-admin.btn type="button" x-show="editing !== 'new'" x-on:click="editing = 'new'"><x-icon name="plus" class="size-4" /> Add shade</x-admin.btn>
        </x-admin.page-title>

        @include('admin.partials.form-errors')

        <div x-show="editing === 'new'" x-cloak class="mb-4">
            @include('admin.partials.shade-form', ['s' => null])
        </div>

        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($shades as $s)
                <li x-show="editing !== {{ \Illuminate\Support\Js::from($s->id) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-border bg-card p-4">
                    <span class="flex items-center gap-3">
                        <x-admin.swatch :hex="$s->hex" class="size-9 shadow" />
                        <span>
                            <b class="flex items-center gap-2 font-medium">{{ $s->id }} @unless ($s->active) <x-admin.badge>Hidden</x-admin.badge> @endunless</b>
                            <span class="text-xs text-muted-foreground">{{ $s->note }}</span>
                        </span>
                    </span>
                    <x-admin.btn type="button" variant="outline" x-on:click="editing = {{ \Illuminate\Support\Js::from($s->id) }}">Edit</x-admin.btn>
                </li>
                <li x-show="editing === {{ \Illuminate\Support\Js::from($s->id) }}" x-cloak class="sm:col-span-2">
                    @include('admin.partials.shade-form', ['s' => $s])
                </li>
            @endforeach
        </ul>
    </div>
</x-layouts.admin>
