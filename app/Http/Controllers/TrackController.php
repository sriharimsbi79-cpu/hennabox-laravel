<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderLookup;
use App\Support\OrderRef;
use App\Support\Phone;
use App\Support\RecentOrders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Track an order: reference + the phone number used for the order.
 *
 * The phone never goes in the URL. After a successful lookup the phone and
 * reference are remembered in this browser (RecentOrders), and the page
 * reloads as /track?ref=HB-XXXXXX, which then shows the order.
 */
class TrackController extends Controller
{
    public function __construct(private OrderLookup $lookup) {}

    public function show(Request $request): View
    {
        $recent = RecentOrders::get($request);
        $user = $request->user();
        $profilePhone = $user?->profile?->phone;

        $ref = OrderRef::clean($request->query('ref')) ?? ($recent['refs'][0] ?? null);
        $order = $ref ? $this->resolve($ref, $user, array_filter([$recent['phone'], $profilePhone])) : null;

        return view('track', [
            'ref' => $ref ?? '',
            'phone' => $recent['phone'] ?? $profilePhone ?? '',
            'order' => $order,
            'recentRefs' => $recent['refs'],
            'now' => now(),
        ]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $request->validate([
            'ref' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
        ], [
            'ref.required' => 'Enter your order reference, e.g. HB-1A2B3C.',
            'phone.required' => 'Enter the 10-digit mobile number used for the order.',
        ]);

        $ref = OrderRef::clean($request->input('ref'));
        $phone = Phone::clean($request->input('phone'));

        if ($ref === null) {
            return back()->withInput()->withErrors(['ref' => 'Enter your order reference, e.g. HB-1A2B3C.']);
        }
        if ($phone === null) {
            return back()->withInput()->withErrors(['phone' => 'Enter the 10-digit mobile number used for the order.']);
        }

        if ($this->lookup->find($ref, $phone) === null) {
            return back()->withInput()->withErrors(['ref' => 'No order found. Check the reference and phone number.']);
        }

        RecentOrders::remember($request, $ref, $phone);

        return redirect()->route('track', ['ref' => $ref]);
    }

    /** The order, if the customer owns it on their account or one of their phone numbers matches. */
    private function resolve(string $ref, $user, array $phones): ?Order
    {
        if ($user && ($order = $this->lookup->findForUser($ref, $user))) {
            return $order;
        }
        foreach (array_unique($phones) as $phone) {
            if ($order = $this->lookup->find($ref, $phone)) {
                return $order;
            }
        }

        return null;
    }
}
