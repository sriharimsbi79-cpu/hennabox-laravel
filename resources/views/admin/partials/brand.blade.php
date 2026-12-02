<div>
    <a href="{{ route('admin.dashboard') }}" class="font-display text-2xl leading-none">Henna Box</a>
    <p class="mt-1 text-[11px] uppercase tracking-[0.2em] text-accent">{{ $scope->isOwner() ? 'Owner' : 'Store staff' }}</p>
</div>
