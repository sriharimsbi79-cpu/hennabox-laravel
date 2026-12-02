<?php

namespace App\Http\Controllers;

use App\Enums\Who;
use App\Models\Order;
use App\Models\Shade;
use App\Services\OrderLookup;
use App\Support\Phone;
use App\Support\RecentOrders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** My account: details (name, phone, Ladies / Gents), current order and order history. */
class AccountController extends Controller
{
    public function __construct(private OrderLookup $lookup) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $profile = $user->profile;
        $recent = RecentOrders::get($request);

        // Account orders + this browser's orders (checked by phone), newest first, no duplicates.
        $orders = $this->lookup->forUser($user)
            ->merge($recent['phone'] ? $this->lookup->findMany($recent['refs'], $recent['phone']) : [])
            ->unique('id')
            ->sortByDesc('created_at')
            ->values()
            ->take(30);

        return view('account', [
            'user' => $user,
            'profile' => $profile,
            'orders' => $orders,
            'current' => $orders->first(fn (Order $o) => $o->isActive()),
            'hexes' => Shade::query()->pluck('hex', 'id'),
            'now' => now(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'gender' => ['required', Rule::enum(Who::class)],
        ], [
            'full_name.required' => 'Enter your name.',
            'phone.required' => 'Enter your 10-digit mobile number.',
            'gender.required' => 'Choose Ladies or Gents.',
        ]);

        $phone = Phone::clean($data['phone']);
        if ($phone === null) {
            return back()->withInput()->withErrors(['phone' => 'Enter a valid 10-digit mobile number.']);
        }

        $user = $request->user();
        $user->profile()->updateOrCreate([], [
            'full_name' => trim($data['full_name']),
            'phone' => $phone,
            'gender' => $data['gender'],
        ]);

        // Orders placed in this browser with this phone now belong to the account.
        $added = $this->lookup->claim($user, RecentOrders::get($request)['refs'], $phone);

        return redirect()->route('account')->with('status', $added
            ? "Details saved. {$added} ".($added === 1 ? 'order' : 'orders').' added to your account.'
            : 'Details saved.');
    }
}
