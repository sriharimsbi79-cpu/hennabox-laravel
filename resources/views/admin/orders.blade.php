<x-layouts.admin title="Orders" :scope="$scope" autorefresh>
    <x-admin.page-title title="Orders" hint="Move each order along: start soaking, mark ready, mark collected." />

    <form method="GET" action="{{ route('admin.orders') }}" class="flex flex-wrap items-center gap-3">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <div class="relative w-full sm:w-72">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
            <x-admin.input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search name, phone or ref" aria-label="Search orders" class="pl-10" />
        </div>
        <select name="range" aria-label="Date range" onchange="this.form.submit()" class="rounded-full border border-border bg-secondary px-3.5 py-2 text-sm outline-none focus:ring-2 focus:ring-accent">
            @foreach (\App\Http\Controllers\Admin\OrderController::RANGES as $v => $t)
                <option value="{{ $v }}" @selected($filters['range'] === (string) $v)>{{ $t }}</option>
            @endforeach
        </select>
        <select name="pay" aria-label="Payment" onchange="this.form.submit()" class="rounded-full border border-border bg-secondary px-3.5 py-2 text-sm outline-none focus:ring-2 focus:ring-accent">
            @foreach (['all' => 'All payments', 'paid' => 'Paid', 'due' => 'Not paid yet', 'refund' => 'Refund due'] as $v => $t)
                <option value="{{ $v }}" @selected($filters['pay'] === $v)>{{ $t }}</option>
            @endforeach
        </select>
        <x-admin.btn variant="outline">Search</x-admin.btn>
    </form>

    <div class="mt-3">
        <x-admin.chips label="Order status" param="status" :current="$filters['status']" :counts="$counts"
                       :options="['active' => 'Active', 'new' => 'New', 'soaking' => 'Soaking', 'ready' => 'Ready', 'collected' => 'Collected', 'cancelled' => 'Cancelled', 'all' => 'All']" />
    </div>

    <div class="mt-4">
        @if ($orders->isEmpty())
            <x-admin.empty>No orders here.</x-admin.empty>
        @else
            <ul class="space-y-3">
                @foreach ($orders as $o)
                    @include('admin.partials.order-card', ['o' => $o])
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.admin>
