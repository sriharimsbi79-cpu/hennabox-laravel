@php
    $new = $s === null;
    $key = $new ? 'new' : $s->id;
    $mine = old('_editing') === $key;
    $v = fn ($field, $default) => $mine ? old($field, $default) : $default;
    $fid = 'sh-'.md5($key);
@endphp
<x-admin.card :title="$new ? 'New shade' : 'Edit '.$s->id">
    <form method="POST" action="{{ $new ? route('admin.shades.store') : route('admin.shades.update', $s) }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
        @csrf
        @unless ($new) @method('PUT') @endunless
        <input type="hidden" name="_editing" value="{{ $key }}">
        <div>
            <x-admin.label for="{{ $fid }}-name">Name</x-admin.label>
            @if ($new)
                <x-admin.input id="{{ $fid }}-name" name="id" maxlength="40" value="{{ $v('id', '') }}" />
            @else
                <x-admin.input id="{{ $fid }}-name" value="{{ $s->id }}" disabled />
            @endif
        </div>
        <div>
            <x-admin.label for="{{ $fid }}-note">Short note</x-admin.label>
            <x-admin.input id="{{ $fid }}-note" name="note" maxlength="40" value="{{ $v('note', $s?->note) }}" placeholder="e.g. Deep purple-red" />
        </div>
        <div>
            <x-admin.label for="{{ $fid }}-hex">Colour</x-admin.label>
            <input id="{{ $fid }}-hex" name="hex" type="color" value="{{ $v('hex', $s?->hex ?? '#8b4a28') }}" class="h-[42px] w-20 cursor-pointer rounded-xl border border-border bg-secondary p-1">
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
