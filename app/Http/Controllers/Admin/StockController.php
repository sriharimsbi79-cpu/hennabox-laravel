<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BoxSize;
use App\Models\Stock;
use App\Models\StockMove;
use App\Services\StockService;
use App\Support\AdminScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Box stock: counts per place, the owner's add / send / correct forms, and history. */
class StockController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request): View
    {
        $scope = AdminScope::from($request);
        $rows = Stock::query()->get()->keyBy(fn (Stock $r) => $r->location.'|'.$r->size_id);
        $stores = $scope->stores()->filter(fn ($s) => ! $s->archived && ($s->active || $rows->contains('location', $s->id)));
        $locations = collect([Stock::MAIN, ...$stores->pluck('id')])
            ->filter(fn ($l) => $scope->all() || $l === Stock::MAIN || $l === $scope->store)
            ->values();

        return view('admin.stock', [
            'scope' => $scope,
            'sizes' => BoxSize::query()->orderBy('sort')->get(),
            'locations' => $locations,
            'rows' => $rows,
            'activeStores' => $stores->where('active', true),
            'openStores' => $stores,
            'moves' => StockMove::query()
                ->when(! $scope->all(), fn ($q) => $q->where(fn ($q) => $q->whereIn('from_location', [$scope->store])->orWhereIn('to_location', [$scope->store])))
                ->latest('created_at')->latest('id')->limit(40)->get(),
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate(['size' => 'required|string', 'qty' => 'required|integer', 'note' => 'nullable|string|max:200']);
        $this->stock->add($data['size'], (int) $data['qty'], $data['note'] ?? null, $request->user());

        return back()->with('status', "Added {$data['qty']} {$data['size']} boxes to main stock.");
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['size' => 'required|string', 'store' => 'required|string', 'qty' => 'required|integer', 'note' => 'nullable|string|max:200']);
        $this->stock->send($data['size'], $data['store'], (int) $data['qty'], $data['note'] ?? null, $request->user());
        $name = AdminScope::from($request)->storeName($data['store']);

        return back()->with('status', "Sent {$data['qty']} {$data['size']} boxes to {$name}.");
    }

    /** "Correct a count": the real count and / or the warning level. */
    public function correct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location' => 'required|string', 'size' => 'required|string',
            'qty' => 'nullable|integer', 'low_at' => 'nullable|integer',
        ]);
        $data += ['qty' => null, 'low_at' => null];
        if ($data['qty'] === null && $data['low_at'] === null) {
            return back()->with('error', 'Enter the real count or the warning level.');
        }
        if ($data['qty'] !== null) {
            $this->stock->adjust($data['location'], $data['size'], (int) $data['qty'], 'counted', $request->user());
        }
        if ($data['low_at'] !== null) {
            $this->stock->setLow($data['location'], $data['size'], (int) $data['low_at']);
        }

        return back()->with('status', 'Stock updated.');
    }
}
