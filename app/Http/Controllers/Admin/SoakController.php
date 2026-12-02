<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Shade;
use App\Services\OrderWorkflow;
use App\Support\AdminReports;
use App\Support\AdminScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Soak plan: what to mix and when, grouped by time and shade. */
class SoakController extends Controller
{
    public function index(Request $request): View
    {
        $scope = AdminScope::from($request);
        $orders = AdminReports::recent($scope->orders());

        return view('admin.soak', [
            'scope' => $scope,
            'now' => now(),
            'days' => AdminReports::soakGroups($orders)->groupBy(fn ($g) => $g['at']->format('Y-m-d')),
            'soaking' => $orders->where('status', OrderStatus::Soaking)->sortBy('pickup_at')->values(),
            'waitingPay' => $orders->filter(fn ($o) => $o->status === OrderStatus::New && $o->awaitingPayment())->count(),
            'hexes' => Shade::query()->pluck('hex', 'id'),
        ]);
    }

    /** "Start all": every order in one group (same time, same shade) starts soaking. */
    public function startGroup(Request $request, OrderWorkflow $workflow): RedirectResponse
    {
        $key = (string) $request->input('group');
        $scope = AdminScope::from($request);
        $group = AdminReports::soakGroups(AdminReports::recent($scope->orders()))->firstWhere('key', $key);

        if (! $group) {
            return back()->with('error', 'These boxes were already started or changed. The plan is up to date now.');
        }

        $n = $workflow->startAll($group['orders'], $request->user());

        return back()->with('status', "Soaking started for {$n} ".($n === 1 ? 'box' : 'boxes')." of {$group['shade']}.");
    }
}
