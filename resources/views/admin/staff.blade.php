<x-layouts.admin title="Staff" :scope="\App\Support\AdminScope::from(request())">
    <x-admin.page-title title="Staff" hint="Who can open this admin panel. Store staff see only their store's orders and stock." />

    @include('admin.partials.form-errors')

    <x-admin.card title="Admin logins">
        <ul class="divide-y divide-border text-sm">
            @foreach ($admins as $a)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <span>
                        <b class="font-medium">{{ $a->user->name }}</b> <span class="text-muted-foreground">· {{ $a->user->email }}</span>
                        <span class="block text-xs text-muted-foreground">{{ $a->isOwner() ? 'Owner · all stores' : 'Store staff · '.($a->store?->name ?? $a->store_id) }}</span>
                    </span>
                    @if ($a->user_id !== auth()->id())
                        <form method="POST" action="{{ route('admin.staff.destroy', $a) }}" onsubmit="return confirm(@js('Remove admin access for '.$a->user->email.'?'))">
                            @csrf @method('DELETE')
                            <x-admin.btn variant="danger">Remove</x-admin.btn>
                        </form>
                    @else
                        <x-admin.badge>You</x-admin.badge>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-admin.card>

    <x-admin.card class="mt-5" title="Add or change a login">
        <form method="POST" action="{{ route('admin.staff.store') }}" class="grid gap-3 sm:grid-cols-2">
            @csrf
            <div>
                <x-admin.label for="sf-name">Name</x-admin.label>
                <x-admin.input id="sf-name" name="name" maxlength="120" value="{{ old('name') }}" />
            </div>
            <div>
                <x-admin.label for="sf-email">Email</x-admin.label>
                <x-admin.input id="sf-email" name="email" type="email" autocomplete="off" value="{{ old('email') }}" />
            </div>
            <div>
                <x-admin.label for="sf-pass">Password</x-admin.label>
                <x-admin.input id="sf-pass" name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" />
                <p class="mt-1 text-xs text-muted-foreground">Leave empty to keep the password of an existing login.</p>
            </div>
            <div>
                <x-admin.label for="sf-store">Access</x-admin.label>
                <x-admin.select id="sf-store" name="store">
                    @foreach ($stores as $st)
                        <option value="{{ $st->id }}" @selected(old('store') === $st->id)>Store staff · {{ $st->name }}</option>
                    @endforeach
                    <option value="" @selected(old('store') === '')>Owner · all stores</option>
                </x-admin.select>
            </div>
            <div class="sm:col-span-2"><x-admin.btn>Save login</x-admin.btn></div>
        </form>
    </x-admin.card>
</x-layouts.admin>
