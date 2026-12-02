<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\AdminReports;
use App\Support\AdminScope;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Money, counted by the day the order was placed. */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $scope = AdminScope::from($request);
        [$range, $from, $to] = $this->range($request);
        $orders = AdminReports::recent($scope->orders());

        $days = [];
        for ($d = $to->copy()->subDay(); $d->gte($from); $d->subDay()) {
            $days[] = ['day' => $d->copy(), 'm' => AdminReports::money($orders, $d, $d->copy()->addDay())];
        }

        return view('admin.payments', [
            'scope' => $scope,
            'range' => $range,
            'total' => AdminReports::money($orders, $from, $to),
            'days' => $days,
            'dueActive' => $orders
                ->filter(fn (Order $o) => $o->payment_status === PaymentStatus::Due && ! in_array($o->status, [OrderStatus::Cancelled, OrderStatus::Collected], true))
                ->sortBy(fn (Order $o) => $o->pickup_at->timestamp),
            'refunds' => $orders->where('payment_status', PaymentStatus::RefundDue),
            'inRangeCount' => $this->inRange($orders, $from, $to)->count(),
            'razorpay' => [
                'RAZORPAY_KEY_ID' => filled(config('services.razorpay.key_id')),
                'RAZORPAY_KEY_SECRET' => filled(config('services.razorpay.key_secret')),
                'RAZORPAY_WEBHOOK_SECRET' => filled(config('services.razorpay.webhook_secret')),
            ],
        ]);
    }

    /** CSV of the orders placed in the chosen range, for the chosen store(s). */
    public function export(Request $request): Response
    {
        $scope = AdminScope::from($request);
        [, $from, $to] = $this->range($request);
        $orders = $this->inRange(AdminReports::recent($scope->orders()), $from, $to)->sortBy(fn (Order $o) => $o->created_at->timestamp);

        $name = sprintf('hennabox-orders-%s-%s-to-%s.csv', $scope->store, $from->format('Y-m-d'), $to->copy()->subDay()->format('Y-m-d'));

        return response(AdminReports::csv($orders, fn ($id) => $scope->storeName($id)), 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    /** @return array{0: string, 1: CarbonInterface, 2: CarbonInterface} */
    private function range(Request $request): array
    {
        $range = in_array($request->query('range'), ['today', '7', '31'], true) ? $request->query('range') : '7';
        $to = now()->startOfDay()->addDay();
        $from = now()->startOfDay();
        if ($range !== 'today') {
            $from->subDays((int) $range - 1);
        }

        return [$range, $from, $to];
    }

    private function inRange(Collection $orders, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return $orders->filter(fn (Order $o) => $o->created_at->gte($from) && $o->created_at->lt($to));
    }
}
