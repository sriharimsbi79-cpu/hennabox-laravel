@php
    $new = $s === null;
    $key = $new ? 'new' : $s->id;
    $mine = old('_editing') === $key;
    $v = fn ($field, $default) => $mine ? old($field, $default) : $default;
    $fid = 'sz-'.md5($key);
@endphp
<x-admin.card :title="$new ? 'New box size' : 'Edit '.$s->id">
    <form method="POST" action="{{ $new ? route('admin.sizes.store') : route('admin.sizes.update', $s) }}" class="grid gap-3 sm:grid-cols-3">
        @csrf
        @unless ($new) @method('PUT') @endunless
        <input type="hidden" name="_editing" value="{{ $key }}">
        <div>
            <x-admin.label for="{{ $fid }}-name">Name</x-admin.label>
            @if ($new)
                <x-admin.input id="{{ $fid }}-name" name="id" maxlength="30" value="{{ $v('id', '') }}" />
            @else
                <x-admin.input id="{{ $fid }}-name" value="{{ $s->id }}" disabled />
            @endif
        </div>
        <div>
            <x-admin.label for="{{ $fid }}-grams">Grams</x-admin.label>
            <x-admin.input id="{{ $fid }}-grams" name="grams" type="number" inputmode="numeric" min="1" value="{{ $v('grams', $s?->grams) }}" />
        </div>
        <div>
            <x-admin.label for="{{ $fid }}-price">Price (₹)</x-admin.label>
            <x-admin.input id="{{ $fid }}-price" name="price" type="number" inputmode="numeric" min="1" value="{{ $v('price', $s?->price) }}" />
        </div>
        <div class="sm:col-span-3">
            <x-admin.label for="{{ $fid }}-desc">Short description (shown on the website)</x-admin.label>
            <x-admin.input id="{{ $fid }}-desc" name="description" maxlength="160" value="{{ $v('description', $s?->description) }}" placeholder="e.g. Full application · shoulder-length hair" />
        </div>
        <label class="flex items-center gap-2 text-sm sm:col-span-3">
            <input type="checkbox" name="active" value="1" class="size-4 accent-accent" @checked($mine ? old('active') : ($s?->active ?? true))>
            Show on the order page
        </label>
        <div class="flex gap-2 sm:col-span-3">
            <x-admin.btn>Save</x-admin.btn>
            <x-admin.btn type="button" variant="outline" x-on:click="editing = null">Cancel</x-admin.btn>
        </div>
    </form>
</x-admin.card>
