<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shade;
use App\Services\OrderWorkflow;
use App\Support\AdminReports;
use App\Support\AdminScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Orders list with search and filters, and the buttons that move an order along. */
class OrderController extends Controller
{
    public const STATUS_FILTERS = ['active', 'new', 'soaking', 'ready', 'collected', 'cancelled', 'all'];

    public const RANGES = ['today' => 'Today', '7' => 'Last 7 days', '31' => 'Last 31 days'];

    public function __construct(private OrderWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $scope = AdminScope::from($request);
        $now = now();
        $status = in_array($request->query('status'), self::STATUS_FILTERS, true) ? $request->query('status') : 'active';
        $pay = in_array($request->query('pay'), ['all', 'paid', 'due', 'refund'], true) ? $request->query('pay') : 'all';
        $range = array_key_exists((string) $request->query('range'), self::RANGES) ? (string) $request->query('range') : '7';
        $q = trim((string) $request->query('q'));

        $from = $now->copy()->startOfDay();
        if ($range !== 'today') {
            $from->subDays((int) $range - 1);
        }
        // Orders still in progress always show, however old.
        $inRange = AdminReports::recent($scope->orders())->filter(fn (Order $o) => $o->isActive() || $o->created_at->gte($from));

        $counts = array_fill_keys(['new', 'soaking', 'ready', 'collected', 'cancelled'], 0);
        foreach ($inRange as $o) {
            $counts[$o->status->value]++;
        }

        $term = mb_strtolower($q);
        $digits = preg_replace('/\D/', '', $q);
        $visible = $inRange
            ->filter(fn (Order $o) => match ($status) {
                'all' => true,
                'active' => $o->isActive(),
                default => $o->status->value === $status,
            })
            ->filter(fn (Order $o) => match ($pay) {
                'all' => true,
                'refund' => $o->payment_status === PaymentStatus::RefundDue,
                default => $o->payment_status->value === $pay,
            })
            ->filter(fn (Order $o) => $term === ''
                || str_contains(mb_strtolower($o->customer_name), $term)
                || str_contains(mb_strtolower($o->ref), $term)
                || (strlen($digits) >= 3 && str_contains($o->phone, $digits)));

        $visible = in_array($status, ['active', 'new', 'soaking', 'ready'], true)
            ? $visible->sortBy(fn (Order $o) => $o->soak_start->timestamp)
            : $visible->sortByDesc(fn (Order $o) => $o->created_at->timestamp);

        return view('admin.orders', [
            'scope' => $scope,
            'now' => $now,
            'orders' => $visible->values(),
            'counts' => $counts + ['active' => $counts['new'] + $counts['soaking'] + $counts['ready'], 'all' => $inRange->count()],
            'filters' => compact('status', 'pay', 'range', 'q'),
            'hexes' => Shade::query()->pluck('hex', 'id'),
        ]);
    }

    public function advance(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        return back()->with('status', $this->workflow->advance($order, $request->user()));
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        return back()->with('status', $this->workflow->cancel($order));
    }

    public function markPaid(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        return back()->with('status', $this->workflow->markPaid($order));
    }

    public function markRefunded(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        return back()->with('status', $this->workflow->markRefunded($order));
    }

    /** A store admin may only touch their own store's orders. */
    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($request->user()->admin->canSee($order->store_id), 403, 'This order belongs to another store.');
    }
}
