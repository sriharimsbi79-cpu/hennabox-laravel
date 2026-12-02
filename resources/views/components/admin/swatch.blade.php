{{-- Shade colour dot. The colour is the shade's own data (the one allowed inline colour). --}}
@props(['hex' => null])
<span {{ $attributes->merge(['class' => 'inline-block size-3 flex-none rounded-full']) }} style="background: {{ $hex ?: '#8b4a28' }}" aria-hidden="true"></span>
