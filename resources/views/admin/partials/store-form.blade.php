{{-- Add (when $s is null) or edit a store. --}}
@php
    $new = $s === null;
    $key = $new ? 'new' : $s->id;
    $mine = old('_editing') === $key; // show the values typed before a validation error
    $v = fn ($field, $default) => $mine ? old($field, $default) : $default;
@endphp
<x-admin.card :title="$new ? 'New store' : 'Edit '.$s->name">
    <form method="POST" action="{{ $new ? route('admin.stores.store') : route('admin.stores.update', $s) }}" class="grid gap-3 sm:grid-cols-2">
        @csrf
        @unless ($new) @method('PUT') @endunless
        <input type="hidden" name="_editing" value="{{ $key }}">
        <div>
            <x-admin.label for="st-name-{{ $key }}">Store name</x-admin.label>
            <x-admin.input id="st-name-{{ $key }}" name="name" maxlength="60" value="{{ $v('name', $s?->name) }}" />
        </div>
        <div>
            <x-admin.label for="st-address-{{ $key }}">Short address</x-admin.label>
            <x-admin.input id="st-address-{{ $key }}" name="address" maxlength="80" value="{{ $v('address', $s?->address) }}" placeholder="e.g. Near Rural Police Station" />
        </div>
        <div>
            <x-admin.label for="st-town-{{ $key }}">Town</x-admin.label>
            <x-admin.input id="st-town-{{ $key }}" name="town" maxlength="40" value="{{ $v('town', $s?->town ?? config('hennabox.town')) }}" />
        </div>
        <div>
            <x-admin.label for="st-pin-{{ $key }}">Pincode</x-admin.label>
            <x-admin.input id="st-pin-{{ $key }}" name="pincode" inputmode="numeric" maxlength="6" value="{{ $v('pincode', $s?->pincode ?? '522616') }}" />
        </div>
        <div class="sm:col-span-2">
            <x-admin.label for="st-maps-{{ $key }}">Google Maps link (optional)</x-admin.label>
            <x-admin.input id="st-maps-{{ $key }}" name="maps_url" value="{{ $v('maps_url', $s?->maps_url) }}" placeholder="https://maps.app.goo.gl/…" />
        </div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2">
            <input type="checkbox" name="active" value="1" class="size-4 accent-accent" @checked($mine ? old('active') : ($s?->active ?? true))>
            Open (show on the order page)
        </label>
        <div class="flex gap-2 sm:col-span-2">
            <x-admin.btn>Save</x-admin.btn>
            <x-admin.btn type="button" variant="outline" x-on:click="editing = null">Cancel</x-admin.btn>
        </div>
    </form>
</x-admin.card>
