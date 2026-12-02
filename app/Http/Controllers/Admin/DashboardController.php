<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Shade;
use App\Models\Stock;
use App\Support\AdminReports;
use App\Support\AdminScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $scope = AdminScope::from($request);
        $now = now();
        $today = $now->copy()->startOfDay();
        $orders = AdminReports::recent($scope->orders());

        $ready = $orders->where('status', OrderStatus::Ready);

        return view('admin.dashboard', [
            'scope' => $scope,
            'now' => $now,
            'stats' => [
                'placedToday' => $orders->filter(fn ($o) => $o->created_at->gte($today))->count(),
                'soakNow' => $orders->filter(fn ($o) => $o->status === OrderStatus::New && $o->soak_start->lte($now))->count(),
                'soaking' => $orders->where('status', OrderStatus::Soaking)->count(),
                'ready' => $ready->count(),
                'overdue' => $ready->filter(fn ($o) => $o->use_by->lt($now))->count(),
                'money' => AdminReports::money($orders, $today, $today->copy()->addDay()),
            ],
            'nextSoak' => AdminReports::soakGroups($orders)->take(4),
            'readyList' => $ready->sortBy('use_by')->take(5),
            'lowStock' => Stock::query()
                ->when(! $scope->all(), fn ($q) => $q->whereIn('location', [Stock::MAIN, $scope->store]))
                ->whereColumn('qty', '<=', 'low_at')
                ->orderBy('location')->orderBy('size_id')->get(),
            'latest' => $orders->take(3),
            'hexes' => Shade::query()->pluck('hex', 'id'),
        ]);
    }
}
