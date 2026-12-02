@php
    $describe = function ($m) use ($scope) {
        $n = abs($m->qty).' '.$m->size_id;
        $note = $m->note ? ' · '.$m->note : '';

        return match ($m->kind->value) {
            'add' => "Added {$n} boxes to main stock{$note}",
            'send' => "Sent {$n} boxes to ".$scope->placeName((string) $m->to_location).$note,
            'use' => "Used 1 {$m->size_id} box at ".$scope->placeName((string) $m->from_location).' (order started soaking)',
            'adjust' => 'Count corrected at '.$scope->placeName((string) $m->to_location).': '.($m->qty >= 0 ? '+' : '−').$n.$note,
        };
    };
@endphp
<x-layouts.admin title="Box stock" :scope="$scope">
    <x-admin.page-title title="Box stock" hint="New boxes arrive at main stock and are sent to the stores. Starting to soak an order uses one box from that store." />

    <x-admin.card>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[30rem] text-sm">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wider text-muted-foreground">
                        <th class="py-2 pr-3 font-medium">Box</th>
                        @foreach ($locations as $l)
                            <th class="py-2 pr-3 text-right font-medium">{{ $scope->placeName($l) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($sizes as $s)
                        <tr>
                            <td class="py-2.5 pr-3"><b class="font-medium">{{ $s->id }}</b> <span class="text-muted-foreground">· {{ $s->grams }} g</span></td>
                            @foreach ($locations as $l)
                                @php $c = $rows[$l.'|'.$s->id] ?? null; @endphp
                                @if (! $c)
                                    <td class="py-2.5 pr-3 text-right text-muted-foreground" title="Not counted yet">—</td>
                                @else
                                    <td class="py-2.5 pr-3 text-right">
                                        <span class="font-display text-xl {{ $c->isLow() ? 'text-destructive' : '' }}">{{ $c->qty }}</span>
                                        @if ($c->isLow())
                                            <span class="block text-[11px] text-destructive">{{ $c->qty < 0 ? 'count is off' : 'low' }}</span>
                                        @endif
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-muted-foreground">Red means at or below the warning level (10 boxes unless changed). — means not counted yet: add or correct a count to start.</p>
    </x-admin.card>

    @if ($scope->isOwner())
        <div class="mt-5 grid gap-5 lg:grid-cols-3">
            <x-admin.card title="Add new boxes">
                <form method="POST" action="{{ route('admin.stock.add') }}" class="space-y-3">
                    @csrf
                    <div>
                        <x-admin.label for="add-size">Box size</x-admin.label>
                        <x-admin.select id="add-size" name="size">
                            @foreach ($sizes as $s) <option value="{{ $s->id }}">{{ $s->id }} ({{ $s->grams }} g)</option> @endforeach
                        </x-admin.select>
                    </div>
                    <div>
                        <x-admin.label for="add-qty">How many</x-admin.label>
                        <x-admin.input id="add-qty" name="qty" type="number" inputmode="numeric" min="1" step="1" required />
                    </div>
                    <div>
                        <x-admin.label for="add-note">Note (optional)</x-admin.label>
                        <x-admin.input id="add-note" name="note" maxlength="200" placeholder="e.g. supplier bill no." />
                    </div>
                    <x-admin.btn class="w-full">Add to main stock</x-admin.btn>
                </form>
            </x-admin.card>

            <x-admin.card title="Send to a store">
                <form method="POST" action="{{ route('admin.stock.send') }}" class="space-y-3">
                    @csrf
                    <div>
                        <x-admin.label for="send-size">Box size</x-admin.label>
                        <x-admin.select id="send-size" name="size">
                            @foreach ($sizes as $s) <option value="{{ $s->id }}">{{ $s->id }} ({{ $s->grams }} g)</option> @endforeach
                        </x-admin.select>
                    </div>
                    <div>
                        <x-admin.label for="send-store">To store</x-admin.label>
                        <x-admin.select id="send-store" name="store">
                            @foreach ($activeStores as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                        </x-admin.select>
                    </div>
                    <div>
                        <x-admin.label for="send-qty">How many</x-admin.label>
                        <x-admin.input id="send-qty" name="qty" type="number" inputmode="numeric" min="1" step="1" required />
                    </div>
                    <x-admin.btn class="w-full">Send boxes</x-admin.btn>
                </form>
            </x-admin.card>

            <x-admin.card title="Correct a count">
                <form method="POST" action="{{ route('admin.stock.correct') }}" class="space-y-3">
                    @csrf
                    <div>
                        <x-admin.label for="fix-loc">Where</x-admin.label>
                        <x-admin.select id="fix-loc" name="location">
                            <option value="main">Main stock</option>
                            @foreach ($openStores as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                        </x-admin.select>
                    </div>
                    <div>
                        <x-admin.label for="fix-size">Box size</x-admin.label>
                        <x-admin.select id="fix-size" name="size">
                            @foreach ($sizes as $s) <option value="{{ $s->id }}">{{ $s->id }} ({{ $s->grams }} g)</option> @endforeach
                        </x-admin.select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-admin.label for="fix-qty">Real count</x-admin.label>
                            <x-admin.input id="fix-qty" name="qty" type="number" inputmode="numeric" min="0" step="1" />
                        </div>
                        <div>
                            <x-admin.label for="fix-low">Warn at</x-admin.label>
                            <x-admin.input id="fix-low" name="low_at" type="number" inputmode="numeric" min="0" step="1" />
                        </div>
                    </div>
                    <x-admin.btn class="w-full">Save</x-admin.btn>
                </form>
            </x-admin.card>
        </div>
    @else
        <p class="mt-5 text-sm text-muted-foreground">Ask the owner to send more boxes when your store runs low.</p>
    @endif

    <x-admin.card class="mt-5" title="Recent changes">
        @if ($moves->isEmpty())
            <x-admin.empty>No stock changes yet.</x-admin.empty>
        @else
            <ul class="divide-y divide-border text-sm">
                @foreach ($moves as $m)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span>{{ $describe($m) }}</span>
                        <span class="text-xs text-muted-foreground">{{ $m->created_at->format('j M, g:i A') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>
</x-layouts.admin>
